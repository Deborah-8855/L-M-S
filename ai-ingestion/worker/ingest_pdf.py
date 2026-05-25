from __future__ import annotations

import os
import shutil
import traceback
from typing import Dict, Any, List, Tuple

from worker.config import Settings
from worker.storage import download_source_file, upload_file
from worker.extract import extract_document
from worker.chunk import build_chunk_sizing_config, chunk_blocks
from worker.db import (
    get_conn,
    update_doc_status,
    update_document_processing_fields,
    delete_existing_visual_links,
    delete_existing_table_links,
    delete_existing_table_cells,
    delete_existing_tables,
    delete_existing_elements,
    delete_existing_visuals,
    delete_existing_chunks,
    delete_existing_pages,
    insert_pages,
    insert_elements,
    insert_visuals,
    insert_tables,
    insert_table_cells,
    insert_chunks,
    link_chunks_to_visuals,
    link_chunks_to_tables,
    fetch_chunk_texts_for_embedding,
    deactivate_existing_embeddings,
    insert_embeddings,
    mark_chunks_reembedded,
)
from worker.embed import embed_texts


def to_vector_literal(vec: List[float]) -> str:
    return "[" + ",".join(str(float(x)) for x in vec) + "]"


def ensure_dir(path: str) -> None:
    os.makedirs(path, exist_ok=True)


def safe_rmtree(path: str) -> None:
    if os.path.exists(path):
        try:
            shutil.rmtree(path)
        except Exception:
            pass


def safe_remove(path: str) -> None:
    if os.path.exists(path):
        try:
            os.remove(path)
        except Exception:
            pass


def chunk_rows_to_embedding_payload(
    chunk_rows: List[Tuple[int, str]],
    model: str,
    dims: int,
    vectors: List[List[float]],
) -> List[Tuple[int, str, int, str]]:
    rows_to_insert: List[Tuple[int, str, int, str]] = []
    for (chunk_id, _txt), vec in zip(chunk_rows, vectors):
        rows_to_insert.append((chunk_id, model, dims, to_vector_literal(vec)))
    return rows_to_insert


def _has_structured_tables(extraction) -> bool:
    return bool(getattr(extraction, "tables", None))


def _has_equations(extraction) -> bool:
    for page in getattr(extraction, "pages", []) or []:
        metadata = getattr(page, "metadata", {}) or {}
        if metadata.get("has_equations"):
            return True
    for visual in getattr(extraction, "visuals", []) or []:
        if getattr(visual, "visual_type", None) == "equation_image":
            return True
    for element in getattr(extraction, "elements", []) or []:
        if getattr(element, "element_type", None) == "equation":
            return True
    return False


def _page_preview_object_key(doc_id: int, page_num: int, local_path: str) -> str:
    ext = os.path.splitext(local_path)[1].lower() or ".png"
    return f"ai-previews/doc_{doc_id}/pages/page_{page_num:04d}{ext}"


def _visual_preview_object_key(doc_id: int, page_num: int, visual_index: int, local_path: str) -> str:
    ext = os.path.splitext(local_path)[1].lower() or ".png"
    return f"ai-previews/doc_{doc_id}/visuals/page_{page_num:04d}_visual_{visual_index:03d}{ext}"


def _upload_rendered_previews(
    settings: Settings,
    *,
    doc_id: int,
    bucket: str,
    extraction,
) -> Tuple[int, int]:
    """
    Upload rendered page and visual preview images to S3/MinIO, then replace local temp
    paths on extraction objects with object keys that the Laravel app can later resolve.
    """
    uploaded_pages = 0
    uploaded_visuals = 0

    for page in getattr(extraction, "pages", []) or []:
        render_path = getattr(page, "render_path", None)
        if not render_path or not os.path.exists(render_path):
            continue

        object_key = _page_preview_object_key(doc_id, page.page_num, render_path)
        upload_file(
            settings,
            bucket=bucket,
            key=object_key,
            local_path=render_path,
            content_type="image/png",
        )
        page.render_path = object_key
        uploaded_pages += 1

    for visual in getattr(extraction, "visuals", []) or []:
        storage_path = getattr(visual, "storage_path", None)
        if not storage_path or not os.path.exists(storage_path):
            continue

        object_key = _visual_preview_object_key(
            doc_id=doc_id,
            page_num=visual.page_num,
            visual_index=visual.visual_index,
            local_path=storage_path,
        )
        upload_file(
            settings,
            bucket=bucket,
            key=object_key,
            local_path=storage_path,
            content_type="image/png",
        )
        visual.storage_path = object_key
        uploaded_visuals += 1

    return uploaded_pages, uploaded_visuals


def ingest_local_pdf(
    settings: Settings,
    *,
    doc_id: int,
    bucket: str,
    pdf_path: str,
    doc_type: str = "other",
    meta: Dict[str, Any] | None = None,
) -> None:
    meta = meta or {}

    ensure_dir(settings.tmp_dir)

    render_page_dir = os.path.join(settings.tmp_dir, f"doc_{doc_id}_pages")
    render_visual_dir = os.path.join(settings.tmp_dir, f"doc_{doc_id}_visuals")

    ensure_dir(render_page_dir)
    ensure_dir(render_visual_dir)

    try:
        with get_conn(settings.database_url) as conn:
            conn.execute("BEGIN")
            update_doc_status(
                conn,
                doc_id,
                "processing",
                "Extracting pages, blocks, visuals, elements, and tables",
            )
            conn.commit()

        extraction = extract_document(
            pdf_path=pdf_path,
            render_page_dir=render_page_dir,
            render_visual_dir=render_visual_dir,
            render_pages=settings.render_pages,
            render_visuals=settings.render_visuals,
            dpi=settings.render_dpi,
        )

        with get_conn(settings.database_url) as conn:
            conn.execute("BEGIN")
            update_doc_status(
                conn,
                doc_id,
                "processing",
                "Uploading rendered page and visual previews",
            )
            conn.commit()

        uploaded_page_previews, uploaded_visual_previews = _upload_rendered_previews(
            settings=settings,
            doc_id=doc_id,
            bucket=bucket,
            extraction=extraction,
        )

        has_multimodal_content = any(
            p.has_images or p.has_tables or p.has_diagrams
            for p in extraction.pages
        )
        has_tables_structured = _has_structured_tables(extraction)
        has_equations = _has_equations(extraction)

        base_chunk_meta = {
            "doc_type": doc_type,
            "chunking_version": settings.chunking_version,
            **meta,
        }

        chunk_sizing = build_chunk_sizing_config(
            measure=settings.chunk_size_measure,
            min_chars=settings.chunk_min_chars,
            min_tokens=settings.chunk_min_tokens,
            max_chars=settings.chunk_max_chars,
            max_tokens=settings.chunk_max_tokens,
            overlap_chars=settings.chunk_overlap_chars,
        )

        chunks = chunk_blocks(
            blocks=extraction.blocks,
            pages=extraction.pages,
            visuals=extraction.visuals,
            elements=getattr(extraction, "elements", []),
            tables=getattr(extraction, "tables", []),
            base_meta=base_chunk_meta,
            max_chars=settings.chunk_max_chars,
            overlap_chars=settings.chunk_overlap_chars,
            include_page_summaries=settings.include_page_summaries,
            include_visual_summaries=settings.include_visual_summaries,
            include_table_summaries=settings.include_table_summaries,
            chunk_sizing=chunk_sizing,
        )

        with get_conn(settings.database_url) as conn:
            conn.execute("BEGIN")

            update_doc_status(
                conn,
                doc_id,
                "processing",
                (
                    "Saving extraction results: "
                    f"pages={len(extraction.pages)}, "
                    f"page_previews={uploaded_page_previews}, "
                    f"elements={len(getattr(extraction, 'elements', []) or [])}, "
                    f"visuals={len(extraction.visuals)}, "
                    f"visual_previews={uploaded_visual_previews}, "
                    f"tables={len(getattr(extraction, 'tables', []) or [])}, "
                    f"chunks={len(chunks)}"
                ),
            )

            delete_existing_visual_links(conn, doc_id)
            delete_existing_table_links(conn, doc_id)
            delete_existing_table_cells(conn, doc_id)
            delete_existing_tables(conn, doc_id)
            delete_existing_elements(conn, doc_id)
            delete_existing_visuals(conn, doc_id)
            delete_existing_chunks(conn, doc_id)
            delete_existing_pages(conn, doc_id)

            page_id_map = insert_pages(
                conn=conn,
                doc_id=doc_id,
                pages=extraction.pages,
            )

            element_id_map = insert_elements(
                conn=conn,
                doc_id=doc_id,
                elements=getattr(extraction, "elements", []) or [],
                page_id_map=page_id_map,
            )

            visual_id_map = insert_visuals(
                conn=conn,
                doc_id=doc_id,
                visuals=extraction.visuals,
                page_id_map=page_id_map,
            )

            table_id_map = insert_tables(
                conn=conn,
                doc_id=doc_id,
                tables=getattr(extraction, "tables", []) or [],
                page_id_map=page_id_map,
                element_id_map=element_id_map,
            )

            inserted_cells = insert_table_cells(
                conn=conn,
                tables=getattr(extraction, "tables", []) or [],
                table_id_map=table_id_map,
            )

            inserted_chunks = insert_chunks(
                conn=conn,
                doc_id=doc_id,
                chunks=chunks,
                page_id_map=page_id_map,
                element_id_map=element_id_map,
            )

            link_visual_count = link_chunks_to_visuals(
                conn=conn,
                doc_id=doc_id,
                visual_id_map=visual_id_map,
            )

            link_table_count = link_chunks_to_tables(
                conn=conn,
                doc_id=doc_id,
                table_id_map=table_id_map,
            )

            update_document_processing_fields(
                conn=conn,
                doc_id=doc_id,
                page_count=len(extraction.pages),
                has_multimodal_content=has_multimodal_content,
                extraction_version=settings.extraction_version,
                chunking_version=settings.chunking_version,
                review_status="unreviewed",
                layout_version=settings.layout_version,
                table_extraction_version=settings.table_extraction_version,
                vision_version=settings.vision_version,
                has_tables_structured=has_tables_structured,
                has_equations=has_equations,
                retrieval_readiness="draft",
                extracted=True,
                chunked=True,
                layout_processed=True,
                tables_processed=True,
                vision_processed=True,
            )

            conn.commit()

        with get_conn(settings.database_url) as conn:
            conn.execute("BEGIN")
            update_doc_status(
                conn,
                doc_id,
                "processing",
                f"Embedding approved chunks ({settings.embedding_model})",
            )
            conn.commit()

        with get_conn(settings.database_url) as conn:
            chunk_rows = fetch_chunk_texts_for_embedding(conn, doc_id)
            texts = [txt for _, txt in chunk_rows]

        vectors: List[List[float]] = []
        if texts:
            batch_size = 32
            for i in range(0, len(texts), batch_size):
                batch = texts[i:i + batch_size]
                vectors.extend(
                    embed_texts(
                        settings.embedding_provider,
                        settings.openai_api_key,
                        settings.embedding_model,
                        batch,
                    )
                )

        rows_to_insert = chunk_rows_to_embedding_payload(
            chunk_rows=chunk_rows,
            model=settings.embedding_model,
            dims=settings.embedding_dims,
            vectors=vectors,
        )

        with get_conn(settings.database_url) as conn:
            conn.execute("BEGIN")

            if rows_to_insert:
                chunk_ids = [r[0] for r in rows_to_insert]
                deactivate_existing_embeddings(
                    conn,
                    chunk_ids,
                    settings.embedding_model,
                )
                insert_embeddings(conn, rows_to_insert)
                mark_chunks_reembedded(conn, chunk_ids)

            update_document_processing_fields(
                conn=conn,
                doc_id=doc_id,
                embedded=True,
            )

            update_doc_status(
                conn,
                doc_id,
                "done",
                (
                    f"Extraction complete. "
                    f"pages={len(extraction.pages)}, "
                    f"page_previews={uploaded_page_previews}, "
                    f"elements={len(getattr(extraction, 'elements', []) or [])}, "
                    f"visuals={len(extraction.visuals)}, "
                    f"visual_previews={uploaded_visual_previews}, "
                    f"tables={len(getattr(extraction, 'tables', []) or [])}, "
                    f"table_cells={inserted_cells}, "
                    f"chunks={inserted_chunks}, "
                    f"chunk_visual_links={link_visual_count}, "
                    f"chunk_table_links={link_table_count}, "
                    f"embedded={len(rows_to_insert)}"
                ),
            )
            conn.commit()

        print(
            "[ai_ingestion_worker] DONE "
            f"doc_id={doc_id} "
            f"pages={len(extraction.pages)} "
            f"page_previews={uploaded_page_previews} "
            f"elements={len(getattr(extraction, 'elements', []) or [])} "
            f"visuals={len(extraction.visuals)} "
            f"visual_previews={uploaded_visual_previews} "
            f"tables={len(getattr(extraction, 'tables', []) or [])} "
            f"chunks={inserted_chunks} "
            f"chunk_visual_links={link_visual_count} "
            f"chunk_table_links={link_table_count} "
            f"embeddings={len(rows_to_insert)}"
        )

    except Exception:
        raise

    finally:
        safe_rmtree(render_page_dir)
        safe_rmtree(render_visual_dir)


def ingest_one(settings: Settings, job: Dict[str, Any]) -> None:
    doc_id = int(job["doc_id"])
    bucket = job.get("bucket") or settings.s3_bucket
    key = job["storage_path"]
    doc_type = job.get("doc_type", "other")
    meta = job.get("metadata", {}) or {}

    ensure_dir(settings.tmp_dir)
    local_pdf = os.path.join(settings.tmp_dir, f"doc_{doc_id}.pdf")

    with get_conn(settings.database_url) as conn:
        conn.execute("BEGIN")
        update_doc_status(conn, doc_id, "processing", "Downloading PDF from storage")
        conn.commit()

    try:
        download_source_file(settings, bucket=bucket, key=key, out_path=local_pdf)

        ingest_local_pdf(
            settings,
            doc_id=doc_id,
            bucket=bucket,
            pdf_path=local_pdf,
            doc_type=doc_type,
            meta=meta,
        )

    except Exception as e:
        err = f"{type(e).__name__}: {e}"
        tb = traceback.format_exc()

        with get_conn(settings.database_url) as conn:
            conn.execute("BEGIN")
            update_doc_status(conn, doc_id, "failed", err)
            conn.commit()

        print("[ai_ingestion_worker] FAILED:", err)
        print(tb)

    finally:
        safe_remove(local_pdf)