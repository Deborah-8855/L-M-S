from __future__ import annotations

from worker.config import get_settings
from worker.mq import consume
from worker.ingest_pdf import ingest_one as ingest_pdf_one


def _resolve_input_format(payload: dict) -> str:
    explicit = str(payload.get("input_format") or "").strip().lower()
    if explicit in {"pdf", "doc", "docx"}:
        return explicit

    storage_path = str(payload.get("storage_path") or "").strip().lower()

    if storage_path.endswith(".docx"):
        return "docx"
    if storage_path.endswith(".doc"):
        return "doc"
    return "pdf"


def main() -> None:
    settings = get_settings()

    print("[ai_ingestion_worker] Starting worker...")
    print(
        "[ai_ingestion_worker] Config "
        f"queue={settings.queue_name} "
        f"embedding_provider={settings.embedding_provider} "
        f"embedding_model={settings.embedding_model} "
        f"extraction_version={settings.extraction_version} "
        f"layout_version={settings.layout_version} "
        f"table_extraction_version={settings.table_extraction_version} "
        f"vision_version={settings.vision_version} "
        f"chunking_version={settings.chunking_version} "
        f"docx_preview_enabled={settings.docx_preview_enabled} "
        f"docx_converter={settings.docx_converter}"
    )

    def handler(payload: dict) -> None:
        if not isinstance(payload, dict):
            raise ValueError("Job payload must be a dictionary")

        if "doc_id" not in payload:
            raise ValueError("Job payload is missing required field: doc_id")

        if "storage_path" not in payload:
            raise ValueError("Job payload is missing required field: storage_path")

        input_format = _resolve_input_format(payload)

        print(
            "[ai_ingestion_worker] Job received "
            f"doc_id={payload.get('doc_id')} "
            f"doc_type={payload.get('doc_type')} "
            f"input_format={input_format} "
            f"storage_path={payload.get('storage_path')}"
        )

        if input_format == "pdf":
            ingest_pdf_one(settings, payload)
            return

        if input_format in {"doc", "docx"}:
            # Lazy import so the worker can still boot before the DOC/DOCX
            # ingestion module is added in the next step.
            from worker.ingest_docx import ingest_one as ingest_docx_one

            ingest_docx_one(settings, payload)
            return

        raise ValueError(f"Unsupported input_format: {input_format}")

    consume(
        rabbitmq_url=settings.rabbitmq_url,
        queue=settings.queue_name,
        handler=handler,
        requeue_on_error=settings.requeue_on_error,
    )


if __name__ == "__main__":
    main()