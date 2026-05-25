from __future__ import annotations

import os
from dataclasses import dataclass


@dataclass(frozen=True)
class Settings:
    database_url: str
    rabbitmq_url: str

    s3_endpoint: str
    s3_access_key: str
    s3_secret_key: str
    s3_bucket: str
    s3_use_path_style: bool

    queue_name: str = "ingest_document"
    tmp_dir: str = "/tmp/ai-ingestion"

    # Embeddings
    embedding_provider: str = "openai"   # openai | local | deepseek
    openai_api_key: str = ""
    embedding_model: str = "text-embedding-3-small"
    embedding_dims: int = 1536

    # Rendering
    render_pages: bool = True
    render_visuals: bool = True
    render_dpi: int = 144

    # Structured extraction
    extract_elements: bool = True
    extract_tables: bool = True
    extract_table_cells: bool = True

    # Future OCR / vision hooks
    enable_visual_ocr: bool = False
    enable_equation_ocr: bool = False
    enable_table_image_ocr: bool = False

    # Chunking
    chunk_max_chars: int = 3500
    chunk_overlap_chars: int = 250
    chunk_size_measure: str = "chars"  # chars | tokens
    chunk_min_chars: int = 100
    chunk_min_tokens: int = 30
    chunk_max_tokens: int = 900
    include_page_summaries: bool = True
    include_visual_summaries: bool = True
    include_table_summaries: bool = True

    # DOC / DOCX conversion + preview
    docx_preview_enabled: bool = True
    docx_converter: str = "libreoffice"   # libreoffice | unoconv | custom
    docx_preview_format: str = "pdf"      # pdf for rendered preview
    docx_timeout_seconds: int = 180

    # Processing version labels
    extraction_version: str = "extract_v3_structured_multimodal"
    layout_version: str = "layout_v1_elementized"
    table_extraction_version: str = "table_v1_text_heuristic"
    vision_version: str = "vision_v1_visual_regions"
    chunking_version: str = "chunk_v3_element_aware"

    # MQ behavior
    requeue_on_error: bool = False


def _env_bool(name: str, default: str = "false") -> bool:
    return os.environ.get(name, default).lower() in ("1", "true", "yes", "on")


def get_settings() -> Settings:
    return Settings(
        database_url=os.environ["DATABASE_URL"],
        rabbitmq_url=os.environ["RABBITMQ_URL"],

        s3_endpoint=os.environ["S3_ENDPOINT"],
        s3_access_key=os.environ["S3_ACCESS_KEY"],
        s3_secret_key=os.environ["S3_SECRET_KEY"],
        s3_bucket=os.environ.get("S3_BUCKET", "lms-content"),
        s3_use_path_style=_env_bool("S3_USE_PATH_STYLE", "true"),

        queue_name=os.environ.get("QUEUE_NAME", "ingest_document"),
        tmp_dir=os.environ.get("TMP_DIR", "/tmp/ai-ingestion"),

        embedding_provider=os.environ.get("EMBEDDING_PROVIDER", "openai"),
        openai_api_key=os.environ.get("OPENAI_API_KEY", ""),
        embedding_model=os.environ.get("EMBEDDING_MODEL", "text-embedding-3-small"),
        embedding_dims=int(os.environ.get("EMBEDDING_DIMS", "1536")),

        render_pages=_env_bool("RENDER_PAGES", "true"),
        render_visuals=_env_bool("RENDER_VISUALS", "true"),
        render_dpi=int(os.environ.get("RENDER_DPI", "144")),

        extract_elements=_env_bool("EXTRACT_ELEMENTS", "true"),
        extract_tables=_env_bool("EXTRACT_TABLES", "true"),
        extract_table_cells=_env_bool("EXTRACT_TABLE_CELLS", "true"),

        enable_visual_ocr=_env_bool("ENABLE_VISUAL_OCR", "false"),
        enable_equation_ocr=_env_bool("ENABLE_EQUATION_OCR", "false"),
        enable_table_image_ocr=_env_bool("ENABLE_TABLE_IMAGE_OCR", "false"),

        chunk_max_chars=int(os.environ.get("CHUNK_MAX_CHARS", "3500")),
        chunk_overlap_chars=int(os.environ.get("CHUNK_OVERLAP_CHARS", "250")),
        chunk_size_measure=os.environ.get("CHUNK_SIZE_MEASURE", "chars").strip().lower(),
        chunk_min_chars=int(os.environ.get("CHUNK_MIN_CHARS", "100")),
        chunk_min_tokens=int(os.environ.get("CHUNK_MIN_TOKENS", "30")),
        chunk_max_tokens=int(os.environ.get("CHUNK_MAX_TOKENS", "900")),
        include_page_summaries=_env_bool("INCLUDE_PAGE_SUMMARIES", "true"),
        include_visual_summaries=_env_bool("INCLUDE_VISUAL_SUMMARIES", "true"),
        include_table_summaries=_env_bool("INCLUDE_TABLE_SUMMARIES", "true"),

        docx_preview_enabled=_env_bool("DOCX_PREVIEW_ENABLED", "true"),
        docx_converter=os.environ.get("DOCX_CONVERTER", "libreoffice"),
        docx_preview_format=os.environ.get("DOCX_PREVIEW_FORMAT", "pdf"),
        docx_timeout_seconds=int(os.environ.get("DOCX_TIMEOUT_SECONDS", "180")),

        extraction_version=os.environ.get("EXTRACTION_VERSION", "extract_v3_structured_multimodal"),
        layout_version=os.environ.get("LAYOUT_VERSION", "layout_v1_elementized"),
        table_extraction_version=os.environ.get("TABLE_EXTRACTION_VERSION", "table_v1_text_heuristic"),
        vision_version=os.environ.get("VISION_VERSION", "vision_v1_visual_regions"),
        chunking_version=os.environ.get("CHUNKING_VERSION", "chunk_v4_size_validated"),

        requeue_on_error=_env_bool("REQUEUE_ON_ERROR", "false"),
    )