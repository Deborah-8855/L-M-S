from __future__ import annotations

from typing import Dict, List, Optional, Tuple, Any
import json
import psycopg
from psycopg.rows import dict_row

from worker.chunk import Chunk
from worker.extract import PageRecord, Visual


def get_conn(database_url: str):
    return psycopg.connect(database_url, row_factory=dict_row)


# -----------------------------------
# Small helpers
# -----------------------------------

def _to_json(value: Any) -> str:
    return json.dumps(value if value is not None else {}, ensure_ascii=False)


def _safe_get(obj: Any, key: str, default: Any = None) -> Any:
    if obj is None:
        return default
    if isinstance(obj, dict):
        return obj.get(key, default)
    return getattr(obj, key, default)


# -----------------------------------
# Document status / lifecycle helpers
# -----------------------------------

def update_doc_status(conn, doc_id: int, status: str, message: Optional[str] = None):
    conn.execute(
        """
        UPDATE ai.source_documents
        SET status = %s,
            status_message = %s,
            updated_at = now()
        WHERE id = %s
        """,
        (status, message, doc_id),
    )


def update_document_conversion_fields(
    conn,
    doc_id: int,
    conversion_status: Optional[str] = None,
    conversion_message: Optional[str] = None,
    derived_preview_storage_disk: Optional[str] = None,
    derived_preview_bucket: Optional[str] = None,
    derived_preview_storage_path: Optional[str] = None,
    converted: bool = False,
):
    sets = ["updated_at = now()"]
    params: List[object] = []

    if conversion_status is not None:
        sets.append("conversion_status = %s")
        params.append(conversion_status)

    if conversion_message is not None:
        sets.append("conversion_message = %s")
        params.append(conversion_message)

    if derived_preview_storage_disk is not None:
        sets.append("derived_preview_storage_disk = %s")
        params.append(derived_preview_storage_disk)

    if derived_preview_bucket is not None:
        sets.append("derived_preview_bucket = %s")
        params.append(derived_preview_bucket)

    if derived_preview_storage_path is not None:
        sets.append("derived_preview_storage_path = %s")
        params.append(derived_preview_storage_path)

    if converted:
        sets.append("converted_at = now()")

    params.append(doc_id)

    conn.execute(
        f"""
        UPDATE ai.source_documents
        SET {", ".join(sets)}
        WHERE id = %s
        """,
        params,
    )


def update_document_processing_fields(
    conn,
    doc_id: int,
    page_count: Optional[int] = None,
    has_multimodal_content: Optional[bool] = None,
    extraction_version: Optional[str] = None,
    chunking_version: Optional[str] = None,
    review_status: Optional[str] = None,
    extracted: bool = False,
    chunked: bool = False,
    embedded: bool = False,

    # New upgraded fields
    layout_version: Optional[str] = None,
    table_extraction_version: Optional[str] = None,
    vision_version: Optional[str] = None,
    has_tables_structured: Optional[bool] = None,
    has_equations: Optional[bool] = None,
    retrieval_readiness: Optional[str] = None,
    layout_processed: bool = False,
    tables_processed: bool = False,
    vision_processed: bool = False,
    last_reviewed_pass: bool = False,
):
    sets = ["updated_at = now()"]
    params: List[object] = []

    if page_count is not None:
        sets.append("page_count = %s")
        params.append(page_count)

    if has_multimodal_content is not None:
        sets.append("has_multimodal_content = %s")
        params.append(has_multimodal_content)

    if extraction_version is not None:
        sets.append("extraction_version = %s")
        params.append(extraction_version)

    if chunking_version is not None:
        sets.append("chunking_version = %s")
        params.append(chunking_version)

    if review_status is not None:
        sets.append("review_status = %s")
        params.append(review_status)

    if layout_version is not None:
        sets.append("layout_version = %s")
        params.append(layout_version)

    if table_extraction_version is not None:
        sets.append("table_extraction_version = %s")
        params.append(table_extraction_version)

    if vision_version is not None:
        sets.append("vision_version = %s")
        params.append(vision_version)

    if has_tables_structured is not None:
        sets.append("has_tables_structured = %s")
        params.append(has_tables_structured)

    if has_equations is not None:
        sets.append("has_equations = %s")
        params.append(has_equations)

    if retrieval_readiness is not None:
        sets.append("retrieval_readiness = %s")
        params.append(retrieval_readiness)

    if extracted:
        sets.append("extracted_at = now()")

    if chunked:
        sets.append("chunked_at = now()")

    if embedded:
        sets.append("embedded_at = now()")

    if layout_processed:
        sets.append("layout_processed_at = now()")

    if tables_processed:
        sets.append("tables_processed_at = now()")

    if vision_processed:
        sets.append("vision_processed_at = now()")

    if last_reviewed_pass:
        sets.append("last_reviewed_pass_at = now()")

    params.append(doc_id)

    conn.execute(
        f"""
        UPDATE ai.source_documents
        SET {", ".join(sets)}
        WHERE id = %s
        """,
        params,
    )


# -----------------------------------
# Cleanup helpers
# -----------------------------------

def delete_existing_visual_links(conn, doc_id: int):
    conn.execute(
        """
        DELETE FROM ai.source_chunk_visuals scv
        USING ai.source_chunks sc
        WHERE scv.chunk_id = sc.id
          AND sc.source_document_id = %s
        """,
        (doc_id,),
    )


def delete_existing_table_links(conn, doc_id: int):
    conn.execute(
        """
        DELETE FROM ai.source_chunk_tables sct
        USING ai.source_chunks sc
        WHERE sct.chunk_id = sc.id
          AND sc.source_document_id = %s
        """,
        (doc_id,),
    )


def delete_existing_table_cells(conn, doc_id: int):
    conn.execute(
        """
        DELETE FROM ai.source_table_cells stc
        USING ai.source_tables st
        WHERE stc.source_table_id = st.id
          AND st.source_document_id = %s
        """,
        (doc_id,),
    )


def delete_existing_tables(conn, doc_id: int):
    conn.execute(
        "DELETE FROM ai.source_tables WHERE source_document_id = %s",
        (doc_id,),
    )


def delete_existing_elements(conn, doc_id: int):
    conn.execute(
        "DELETE FROM ai.source_elements WHERE source_document_id = %s",
        (doc_id,),
    )


def delete_existing_visuals(conn, doc_id: int):
    conn.execute(
        "DELETE FROM ai.source_visuals WHERE source_document_id = %s",
        (doc_id,),
    )


def delete_existing_chunks(conn, doc_id: int):
    conn.execute(
        "DELETE FROM ai.source_chunks WHERE source_document_id = %s",
        (doc_id,),
    )


def delete_existing_pages(conn, doc_id: int):
    conn.execute(
        "DELETE FROM ai.source_pages WHERE source_document_id = %s",
        (doc_id,),
    )


# -----------------------------------
# Insert pages
# -----------------------------------

def insert_pages(conn, doc_id: int, pages: List[PageRecord]) -> Dict[int, int]:
    """
    Insert source pages.
    Returns:
        page_id_map: {page_number -> source_pages.id}
    """
    page_id_map: Dict[int, int] = {}

    for page in pages:
        row = conn.execute(
            """
            INSERT INTO ai.source_pages
              (
                source_document_id,
                page_number,
                width,
                height,
                rotation,
                text_content,
                has_images,
                has_tables,
                has_diagrams,
                render_storage_disk,
                render_bucket,
                render_path,
                metadata,
                created_at,
                updated_at
              )
            VALUES
              (%s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s::jsonb, now(), now())
            RETURNING id
            """,
            (
                doc_id,
                page.page_num,
                page.width,
                page.height,
                page.rotation,
                page.text_content,
                page.has_images,
                page.has_tables,
                page.has_diagrams,
                None,
                None,
                page.render_path,
                _to_json(page.metadata),
            ),
        ).fetchone()

        page_id_map[page.page_num] = int(row["id"])

    return page_id_map


# -----------------------------------
# Insert elements
# -----------------------------------

def insert_elements(
    conn,
    doc_id: int,
    elements: List[Any],
    page_id_map: Dict[int, int],
) -> Dict[int, int]:
    """
    Insert structured source elements.
    Returns:
        element_id_map: {element_index -> source_elements.id}
    """
    element_id_map: Dict[int, int] = {}
    pending_parent_links: List[Tuple[int, int]] = []

    for element in elements or []:
        element_index = int(_safe_get(element, "element_index", 0))
        page_number = _safe_get(element, "page_number")
        page_id = page_id_map.get(page_number) if page_number is not None else None

        bbox = _safe_get(element, "bbox", None)
        metadata = _safe_get(element, "metadata", {}) or {}

        row = conn.execute(
            """
            INSERT INTO ai.source_elements
              (
                source_document_id,
                source_page_id,
                parent_element_id,
                element_index,
                page_number,
                element_type,
                hierarchy_path,
                heading_level,
                title,
                text,
                normalized_text,
                bbox,
                reading_order,
                is_structural,
                is_instructional,
                is_assessment_content,
                status,
                reviewed_by,
                reviewed_at,
                metadata,
                created_at,
                updated_at
              )
            VALUES
              (
                %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s::jsonb, %s,
                %s, %s, %s, %s, %s, %s, %s::jsonb, now(), now()
              )
            RETURNING id
            """,
            (
                doc_id,
                page_id,
                None,
                element_index,
                page_number,
                _safe_get(element, "element_type", "paragraph"),
                _safe_get(element, "hierarchy_path"),
                _safe_get(element, "heading_level"),
                _safe_get(element, "title"),
                _safe_get(element, "text"),
                _safe_get(element, "normalized_text"),
                _to_json(bbox) if bbox is not None else _to_json(None),
                int(_safe_get(element, "reading_order", 0) or 0),
                bool(_safe_get(element, "is_structural", False)),
                bool(_safe_get(element, "is_instructional", True)),
                bool(_safe_get(element, "is_assessment_content", False)),
                _safe_get(element, "status", "detected"),
                _safe_get(element, "reviewed_by"),
                _safe_get(element, "reviewed_at"),
                _to_json(metadata),
            ),
        ).fetchone()

        new_id = int(row["id"])
        element_id_map[element_index] = new_id

        parent_element_index = _safe_get(element, "parent_element_index")
        if parent_element_index is not None:
            pending_parent_links.append((new_id, int(parent_element_index)))

    for child_id, parent_index in pending_parent_links:
        parent_id = element_id_map.get(parent_index)
        if parent_id:
            conn.execute(
                """
                UPDATE ai.source_elements
                SET parent_element_id = %s,
                    updated_at = now()
                WHERE id = %s
                """,
                (parent_id, child_id),
            )

    return element_id_map


# -----------------------------------
# Insert visuals
# -----------------------------------

def insert_visuals(
    conn,
    doc_id: int,
    visuals: List[Visual],
    page_id_map: Dict[int, int],
) -> Dict[Tuple[int, int], int]:
    """
    Insert source visuals.
    Returns:
        visual_id_map: {(page_num, visual_index) -> source_visuals.id}
    """
    visual_id_map: Dict[Tuple[int, int], int] = {}

    for visual in visuals:
        page_id = page_id_map.get(visual.page_num)

        bbox_json = {
            "x0": visual.x0,
            "y0": visual.y0,
            "x1": visual.x1,
            "y1": visual.y1,
        }

        metadata = visual.metadata or {}

        reviewed_summary = metadata.get("reviewed_summary")
        embedding_text = metadata.get("embedding_text")
        pedagogical_role = metadata.get("pedagogical_role")
        importance_level = metadata.get("importance_level", "medium")
        ocr_text = metadata.get("ocr_text")
        contains_labels = bool(metadata.get("contains_labels", False))
        contains_text_in_image = bool(metadata.get("contains_text_in_image", False))
        is_decorative = bool(metadata.get("is_decorative", False))
        needs_reembedding = bool(metadata.get("needs_reembedding", False))

        if not embedding_text:
            embedding_text = (
                reviewed_summary
                or visual.caption_text
                or visual.alt_text
                or visual.surrounding_text
            )

        row = conn.execute(
            """
            INSERT INTO ai.source_visuals
              (
                source_document_id,
                source_page_id,
                visual_index,
                is_manual,
                source_origin,
                visual_type,
                pedagogical_role,
                importance_level,
                title,
                caption_text,
                alt_text,
                ocr_text,
                reviewed_summary,
                embedding_text,
                surrounding_text,
                page_start,
                page_end,
                bbox,
                storage_disk,
                bucket,
                storage_path,
                contains_labels,
                contains_text_in_image,
                is_decorative,
                needs_reembedding,
                is_active,
                status,
                reviewed_by,
                reviewed_at,
                metadata,
                created_at,
                updated_at
              )
            VALUES
              (
                %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s,
                %s::jsonb, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s::jsonb,
                now(), now()
              )
            RETURNING id
            """,
            (
                doc_id,
                page_id,
                visual.visual_index,
                bool(metadata.get("is_manual", False)),
                metadata.get("source_origin", "detected"),
                visual.visual_type,
                pedagogical_role,
                importance_level,
                visual.title,
                visual.caption_text,
                visual.alt_text,
                ocr_text,
                reviewed_summary,
                embedding_text,
                visual.surrounding_text,
                visual.page_num,
                visual.page_num,
                _to_json(bbox_json),
                None,
                None,
                visual.storage_path,
                contains_labels,
                contains_text_in_image,
                is_decorative,
                needs_reembedding,
                True,
                metadata.get("status", "detected"),
                metadata.get("reviewed_by"),
                metadata.get("reviewed_at"),
                _to_json(metadata),
            ),
        ).fetchone()

        visual_id_map[(visual.page_num, visual.visual_index)] = int(row["id"])

    return visual_id_map


# -----------------------------------
# Insert tables
# -----------------------------------

def insert_tables(
    conn,
    doc_id: int,
    tables: List[Any],
    page_id_map: Dict[int, int],
    element_id_map: Optional[Dict[int, int]] = None,
) -> Dict[Tuple[int, int], int]:
    """
    Insert structured tables.
    Returns:
        table_id_map: {(page_start, table_index) -> source_tables.id}
    """
    table_id_map: Dict[Tuple[int, int], int] = {}
    element_id_map = element_id_map or {}

    for table in tables or []:
        table_index = int(_safe_get(table, "table_index", 0))
        page_start = _safe_get(table, "page_start")
        page_end = _safe_get(table, "page_end", page_start)
        page_id = page_id_map.get(page_start) if page_start is not None else None

        source_element_index = _safe_get(table, "source_element_index")
        source_element_id = element_id_map.get(int(source_element_index)) if source_element_index is not None else None

        headers_json = _safe_get(table, "headers_json")
        rows_json = _safe_get(table, "rows_json")
        normalized_text = _safe_get(table, "normalized_text")
        reviewed_summary = _safe_get(table, "reviewed_summary")
        embedding_text = _safe_get(table, "embedding_text")
        caption_text = _safe_get(table, "caption_text")
        bbox = _safe_get(table, "bbox")
        metadata = _safe_get(table, "metadata", {}) or {}

        if not embedding_text:
            embedding_text = reviewed_summary or normalized_text or caption_text

        row = conn.execute(
            """
            INSERT INTO ai.source_tables
              (
                source_document_id,
                source_page_id,
                source_element_id,
                table_index,
                is_manual,
                source_origin,
                page_start,
                page_end,
                title,
                caption_text,
                bbox,
                headers_json,
                rows_json,
                normalized_text,
                reviewed_summary,
                embedding_text,
                table_type,
                pedagogical_role,
                importance_level,
                structure_confidence,
                is_active,
                needs_reembedding,
                status,
                reviewed_by,
                reviewed_at,
                metadata,
                created_at,
                updated_at
              )
            VALUES
              (
                %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s::jsonb, %s::jsonb, %s::jsonb,
                %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s::jsonb, now(), now()
              )
            RETURNING id
            """,
            (
                doc_id,
                page_id,
                source_element_id,
                table_index,
                bool(_safe_get(table, "is_manual", False)),
                _safe_get(table, "source_origin", "detected"),
                page_start,
                page_end,
                _safe_get(table, "title"),
                caption_text,
                _to_json(bbox) if bbox is not None else _to_json(None),
                _to_json(headers_json) if headers_json is not None else _to_json(None),
                _to_json(rows_json) if rows_json is not None else _to_json(None),
                normalized_text,
                reviewed_summary,
                embedding_text,
                _safe_get(table, "table_type", "data_table"),
                _safe_get(table, "pedagogical_role"),
                _safe_get(table, "importance_level", "medium"),
                _safe_get(table, "structure_confidence"),
                bool(_safe_get(table, "is_active", True)),
                bool(_safe_get(table, "needs_reembedding", False)),
                _safe_get(table, "status", "detected"),
                _safe_get(table, "reviewed_by"),
                _safe_get(table, "reviewed_at"),
                _to_json(metadata),
            ),
        ).fetchone()

        table_id = int(row["id"])
        if page_start is not None:
            table_id_map[(int(page_start), table_index)] = table_id

    return table_id_map


# -----------------------------------
# Insert table cells
# -----------------------------------

def insert_table_cells(
    conn,
    tables: List[Any],
    table_id_map: Dict[Tuple[int, int], int],
) -> int:
    inserted = 0

    for table in tables or []:
        page_start = _safe_get(table, "page_start")
        table_index = int(_safe_get(table, "table_index", 0))
        if page_start is None:
            continue

        source_table_id = table_id_map.get((int(page_start), table_index))
        if not source_table_id:
            continue

        cells = _safe_get(table, "cells", []) or []
        for cell in cells:
            conn.execute(
                """
                INSERT INTO ai.source_table_cells
                  (
                    source_table_id,
                    row_index,
                    col_index,
                    row_span,
                    col_span,
                    is_header,
                    text,
                    normalized_text,
                    bbox,
                    metadata,
                    created_at,
                    updated_at
                  )
                VALUES
                  (%s, %s, %s, %s, %s, %s, %s, %s, %s::jsonb, %s::jsonb, now(), now())
                ON CONFLICT (source_table_id, row_index, col_index)
                DO UPDATE SET
                    row_span = EXCLUDED.row_span,
                    col_span = EXCLUDED.col_span,
                    is_header = EXCLUDED.is_header,
                    text = EXCLUDED.text,
                    normalized_text = EXCLUDED.normalized_text,
                    bbox = EXCLUDED.bbox,
                    metadata = EXCLUDED.metadata,
                    updated_at = now()
                """,
                (
                    source_table_id,
                    int(_safe_get(cell, "row_index", 0)),
                    int(_safe_get(cell, "col_index", 0)),
                    int(_safe_get(cell, "row_span", 1)),
                    int(_safe_get(cell, "col_span", 1)),
                    bool(_safe_get(cell, "is_header", False)),
                    _safe_get(cell, "text"),
                    _safe_get(cell, "normalized_text"),
                    _to_json(_safe_get(cell, "bbox")) if _safe_get(cell, "bbox") is not None else _to_json(None),
                    _to_json(_safe_get(cell, "metadata", {})),
                ),
            )
            inserted += 1

    return inserted


# -----------------------------------
# Insert chunks
# -----------------------------------

def insert_chunks(
    conn,
    doc_id: int,
    chunks: List[Chunk],
    page_id_map: Dict[int, int],
    element_id_map: Optional[Dict[int, int]] = None,
) -> int:
    inserted = 0
    element_id_map = element_id_map or {}

    for idx, ch in enumerate(chunks):
        metadata = dict(ch.metadata or {})

        chunk_type = metadata.get("chunk_type", "section_body")
        token_count = metadata.get("token_count_estimate")
        sort_key = metadata.get("sort_key", (idx + 1) * 10)

        source_page_start_id = page_id_map.get(ch.page_start)
        source_page_end_id = page_id_map.get(ch.page_end)

        source_element_start_id = None
        source_element_end_id = None

        element_start_index = metadata.get("source_element_start_index")
        element_end_index = metadata.get("source_element_end_index")

        if element_start_index is not None:
            source_element_start_id = element_id_map.get(int(element_start_index))
        if element_end_index is not None:
            source_element_end_id = element_id_map.get(int(element_end_index))

        status = metadata.get("status", "draft")
        is_manual = bool(metadata.get("is_manual", False))
        is_active = bool(metadata.get("is_active", True))
        review_notes = metadata.get("review_notes")

        embedding_text = metadata.get("embedding_text") or ch.text
        needs_reembedding = bool(metadata.get("needs_reembedding", False))
        section_path = metadata.get("section_path")
        pedagogical_role = metadata.get("pedagogical_role")
        is_instructional = bool(metadata.get("is_instructional", True))
        is_assessment_content = bool(metadata.get("is_assessment_content", chunk_type == "exercise"))
        review_priority = int(metadata.get("review_priority", 0) or 0)

        conn.execute(
            """
            INSERT INTO ai.source_chunks
              (
                source_document_id,
                chunk_index,
                heading,
                section_path,
                page_start,
                page_end,
                text,
                embedding_text,
                needs_reembedding,
                metadata,
                chunk_type,
                pedagogical_role,
                is_instructional,
                is_assessment_content,
                status,
                is_manual,
                is_active,
                review_notes,
                reviewed_by,
                reviewed_at,
                parent_chunk_id,
                source_page_start_id,
                source_page_end_id,
                source_element_start_id,
                source_element_end_id,
                token_count,
                sort_key,
                review_priority,
                created_at,
                updated_at
              )
            VALUES
              (
                %s, %s, %s, %s, %s, %s, %s, %s, %s, %s::jsonb,
                %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s,
                %s, %s, %s, %s, %s, %s, %s, now(), now()
              )
            """,
            (
                doc_id,
                idx,
                ch.heading,
                section_path,
                ch.page_start,
                ch.page_end,
                ch.text,
                embedding_text,
                needs_reembedding,
                _to_json(metadata),
                chunk_type,
                pedagogical_role,
                is_instructional,
                is_assessment_content,
                status,
                is_manual,
                is_active,
                review_notes,
                None,
                None,
                None,
                source_page_start_id,
                source_page_end_id,
                source_element_start_id,
                source_element_end_id,
                token_count,
                sort_key,
                review_priority,
            ),
        )
        inserted += 1

    return inserted


# -----------------------------------
# Link chunks to visuals
# -----------------------------------

def link_chunks_to_visuals(
    conn,
    doc_id: int,
    visual_id_map: Dict[Tuple[int, int], int],
) -> int:
    """
    Transitional behavior:
    - first try linked_visual_ids as real ai.source_visuals.id values
    - if not found, fall back to legacy visual_index scoped by page_start
    """
    rows = conn.execute(
        """
        SELECT id, page_start, metadata
        FROM ai.source_chunks
        WHERE source_document_id = %s
        """,
        (doc_id,),
    ).fetchall()

    inserted = 0

    for row in rows:
        chunk_id = int(row["id"])
        page_start = int(row["page_start"])
        metadata = row["metadata"] or {}

        linked_visual_ids = metadata.get("linked_visual_ids", []) or []
        if not isinstance(linked_visual_ids, list):
            continue

        sort_order = 0
        for ref in linked_visual_ids:
            try:
                ref_int = int(ref)
            except Exception:
                continue

            visual_id = None

            existing = conn.execute(
                """
                SELECT id
                FROM ai.source_visuals
                WHERE id = %s
                  AND source_document_id = %s
                """,
                (ref_int, doc_id),
            ).fetchone()

            if existing:
                visual_id = int(existing["id"])
            else:
                visual_id = visual_id_map.get((page_start, ref_int))

            if not visual_id:
                continue

            conn.execute(
                """
                INSERT INTO ai.source_chunk_visuals
                  (chunk_id, visual_id, relation_type, sort_order, metadata, created_at, updated_at)
                VALUES
                  (%s, %s, %s, %s, %s::jsonb, now(), now())
                ON CONFLICT DO NOTHING
                """,
                (
                    chunk_id,
                    visual_id,
                    "supporting_figure",
                    sort_order,
                    _to_json({}),
                ),
            )
            inserted += 1
            sort_order += 10

    return inserted


# -----------------------------------
# Link chunks to tables
# -----------------------------------

def link_chunks_to_tables(
    conn,
    doc_id: int,
    table_id_map: Dict[Tuple[int, int], int],
) -> int:
    """
    Transitional behavior:
    - first try linked_table_ids as real ai.source_tables.id values
    - if not found, fall back to legacy table_index scoped by page_start
    """
    rows = conn.execute(
        """
        SELECT id, page_start, metadata
        FROM ai.source_chunks
        WHERE source_document_id = %s
        """,
        (doc_id,),
    ).fetchall()

    inserted = 0

    for row in rows:
        chunk_id = int(row["id"])
        page_start = int(row["page_start"])
        metadata = row["metadata"] or {}

        linked_table_ids = metadata.get("linked_table_ids", []) or []
        if not isinstance(linked_table_ids, list):
            continue

        sort_order = 0
        for ref in linked_table_ids:
            try:
                ref_int = int(ref)
            except Exception:
                continue

            table_id = None

            existing = conn.execute(
                """
                SELECT id
                FROM ai.source_tables
                WHERE id = %s
                  AND source_document_id = %s
                """,
                (ref_int, doc_id),
            ).fetchone()

            if existing:
                table_id = int(existing["id"])
            else:
                table_id = table_id_map.get((page_start, ref_int))

            if not table_id:
                continue

            conn.execute(
                """
                INSERT INTO ai.source_chunk_tables
                  (chunk_id, table_id, relation_type, sort_order, metadata, created_at, updated_at)
                VALUES
                  (%s, %s, %s, %s, %s::jsonb, now(), now())
                ON CONFLICT DO NOTHING
                """,
                (
                    chunk_id,
                    table_id,
                    "supporting_table",
                    sort_order,
                    _to_json({}),
                ),
            )
            inserted += 1
            sort_order += 10

    return inserted


# -----------------------------------
# Embeddings helpers
# -----------------------------------

def fetch_chunk_texts_for_embedding(conn, doc_id: int) -> List[Tuple[int, str]]:
    rows = conn.execute(
        """
        SELECT id, COALESCE(NULLIF(embedding_text, ''), text) AS embed_text
        FROM ai.source_chunks
        WHERE source_document_id = %s
          AND is_active = true
          AND status = 'approved'
        ORDER BY sort_key ASC, chunk_index ASC, id ASC
        """,
        (doc_id,),
    ).fetchall()

    return [(int(r["id"]), (r["embed_text"] or "")) for r in rows]


def fetch_chunk_texts_needing_reembedding(conn, doc_id: int) -> List[Tuple[int, str]]:
    rows = conn.execute(
        """
        SELECT id, COALESCE(NULLIF(embedding_text, ''), text) AS embed_text
        FROM ai.source_chunks
        WHERE source_document_id = %s
          AND is_active = true
          AND status = 'approved'
          AND needs_reembedding = true
        ORDER BY sort_key ASC, chunk_index ASC, id ASC
        """,
        (doc_id,),
    ).fetchall()

    return [(int(r["id"]), (r["embed_text"] or "")) for r in rows]


def mark_chunks_reembedded(conn, chunk_ids: List[int]):
    if not chunk_ids:
        return

    conn.execute(
        """
        UPDATE ai.source_chunks
        SET needs_reembedding = false,
            updated_at = now()
        WHERE id = ANY(%s)
        """,
        (chunk_ids,),
    )


def deactivate_existing_embeddings(conn, chunk_ids: List[int], model: str):
    if not chunk_ids:
        return

    conn.execute(
        """
        UPDATE ai.chunk_embeddings
        SET is_active = false,
            updated_at = now()
        WHERE chunk_id = ANY(%s)
          AND model = %s
          AND is_active = true
        """,
        (chunk_ids, model),
    )


def insert_embeddings(conn, rows: List[Tuple[int, str, int, str]]):
    for chunk_id, model, dims, vec_literal in rows:
        conn.execute(
            """
            INSERT INTO ai.chunk_embeddings
              (chunk_id, model, dims, embedding, is_active, metadata, created_at, updated_at)
            VALUES
              (%s, %s, %s, %s::vector, true, %s::jsonb, now(), now())
            """,
            (
                chunk_id,
                model,
                dims,
                vec_literal,
                _to_json({}),
            ),
        )


# -----------------------------------
# Optional backwards-compatible alias
# -----------------------------------

def fetch_chunk_texts(conn, doc_id: int) -> List[Tuple[int, str]]:
    return fetch_chunk_texts_for_embedding(conn, doc_id)