from __future__ import annotations

import os
import shutil
import subprocess
import traceback
from pathlib import Path
from typing import Dict, Any

from worker.config import Settings
from worker.db import get_conn, update_doc_status
from worker.ingest_pdf import ensure_dir, ingest_local_pdf, safe_remove, safe_rmtree
from worker.storage import download_source_file, upload_file


def _converted_preview_object_key(doc_id: int, ext: str = ".pdf") -> str:
    return f"ai-previews/doc_{doc_id}/source_preview/preview{ext}"


def _update_doc_conversion_fields(
    settings: Settings,
    *,
    doc_id: int,
    conversion_status: str,
    conversion_message: str | None = None,
    preview_storage_disk: str | None = None,
    preview_bucket: str | None = None,
    preview_storage_path: str | None = None,
    converted: bool = False,
) -> None:
    with get_conn(settings.database_url) as conn:
        conn.execute("BEGIN")
        conn.execute(
            """
            UPDATE ai.source_documents
            SET
                conversion_status = %s,
                conversion_message = %s,
                derived_preview_storage_disk = COALESCE(%s, derived_preview_storage_disk),
                derived_preview_bucket = COALESCE(%s, derived_preview_bucket),
                derived_preview_storage_path = COALESCE(%s, derived_preview_storage_path),
                converted_at = CASE WHEN %s THEN NOW() ELSE converted_at END,
                updated_at = NOW()
            WHERE id = %s
            """,
            (
                conversion_status,
                conversion_message,
                preview_storage_disk,
                preview_bucket,
                preview_storage_path,
                converted,
                doc_id,
            ),
        )
        conn.commit()


def _convert_with_libreoffice(
    *,
    input_path: str,
    output_dir: str,
    timeout_seconds: int,
) -> str:
    ensure_dir(output_dir)

    cmd = [
        "libreoffice",
        "--headless",
        "--convert-to",
        "pdf",
        "--outdir",
        output_dir,
        input_path,
    ]

    proc = subprocess.run(
        cmd,
        check=False,
        capture_output=True,
        text=True,
        timeout=timeout_seconds,
    )

    if proc.returncode != 0:
        raise RuntimeError(
            "LibreOffice conversion failed: "
            f"returncode={proc.returncode} stdout={proc.stdout} stderr={proc.stderr}"
        )

    stem = Path(input_path).stem
    output_pdf = os.path.join(output_dir, f"{stem}.pdf")

    if not os.path.exists(output_pdf):
        raise FileNotFoundError(f"Converted preview not found: {output_pdf}")

    return output_pdf


def _convert_to_pdf(settings: Settings, *, input_path: str, output_dir: str) -> str:
    converter = (settings.docx_converter or "libreoffice").strip().lower()

    if converter == "libreoffice":
        return _convert_with_libreoffice(
            input_path=input_path,
            output_dir=output_dir,
            timeout_seconds=settings.docx_timeout_seconds,
        )

    raise ValueError(f"Unsupported DOCX converter: {settings.docx_converter}")


def ingest_one(settings: Settings, job: Dict[str, Any]) -> None:
    doc_id = int(job["doc_id"])
    bucket = job.get("bucket") or settings.s3_bucket
    key = job["storage_path"]
    doc_type = job.get("doc_type", "other")
    meta = job.get("metadata", {}) or {}

    input_format = str(job.get("input_format") or "docx").strip().lower()
    if input_format not in {"doc", "docx"}:
        raise ValueError(f"ingest_docx.py received unsupported input_format={input_format}")

    ensure_dir(settings.tmp_dir)

    ext = ".docx" if input_format == "docx" else ".doc"
    local_doc = os.path.join(settings.tmp_dir, f"doc_{doc_id}{ext}")
    conversion_dir = os.path.join(settings.tmp_dir, f"doc_{doc_id}_converted")

    with get_conn(settings.database_url) as conn:
        conn.execute("BEGIN")
        update_doc_status(conn, doc_id, "processing", f"Downloading {input_format.upper()} from storage")
        conn.commit()

    try:
        download_source_file(settings, bucket=bucket, key=key, out_path=local_doc)

        if not settings.docx_preview_enabled:
            raise RuntimeError("DOCX preview conversion is disabled in worker settings")

        _update_doc_conversion_fields(
            settings,
            doc_id=doc_id,
            conversion_status="processing",
            conversion_message=f"Converting {input_format.upper()} to PDF preview",
        )

        with get_conn(settings.database_url) as conn:
            conn.execute("BEGIN")
            update_doc_status(conn, doc_id, "processing", f"Converting {input_format.upper()} to PDF preview")
            conn.commit()

        local_pdf = _convert_to_pdf(
            settings,
            input_path=local_doc,
            output_dir=conversion_dir,
        )

        preview_key = _converted_preview_object_key(doc_id, ".pdf")
        upload_file(
            settings,
            bucket=bucket,
            key=preview_key,
            local_path=local_pdf,
            content_type="application/pdf",
        )

        _update_doc_conversion_fields(
            settings,
            doc_id=doc_id,
            conversion_status="done",
            conversion_message=f"{input_format.upper()} converted successfully",
            preview_storage_disk="s3",
            preview_bucket=bucket,
            preview_storage_path=preview_key,
            converted=True,
        )

        with get_conn(settings.database_url) as conn:
            conn.execute("BEGIN")
            update_doc_status(
                conn,
                doc_id,
                "processing",
                f"{input_format.upper()} converted successfully. Starting PDF extraction pipeline",
            )
            conn.commit()

        ingest_local_pdf(
            settings,
            doc_id=doc_id,
            bucket=bucket,
            pdf_path=local_pdf,
            doc_type=doc_type,
            meta={
                **meta,
                "source_input_format": input_format,
                "derived_preview_storage_path": preview_key,
            },
        )

    except Exception as e:
        err = f"{type(e).__name__}: {e}"
        tb = traceback.format_exc()

        try:
            _update_doc_conversion_fields(
                settings,
                doc_id=doc_id,
                conversion_status="failed",
                conversion_message=err,
            )
        except Exception:
            pass

        with get_conn(settings.database_url) as conn:
            conn.execute("BEGIN")
            update_doc_status(conn, doc_id, "failed", err)
            conn.commit()

        print("[ai_ingestion_worker] FAILED:", err)
        print(tb)

    finally:
        safe_remove(local_doc)
        safe_rmtree(conversion_dir)