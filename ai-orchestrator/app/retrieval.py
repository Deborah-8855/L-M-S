from typing import Any, Dict, List, Optional, Tuple
from app.db import get_conn


# -------------------------
# Documents + Content Sets
# -------------------------

def get_document(database_url: str, document_id: int) -> Optional[Dict[str, Any]]:
    with get_conn(database_url) as conn:
        row = conn.execute(
            """
            SELECT id, doc_type, title, status, status_message, bucket, storage_path, metadata
            FROM ai.source_documents
            WHERE id = %s
            """,
            (document_id,),
        ).fetchone()
        return dict(row) if row else None


def get_documents(database_url: str, document_ids: List[int]) -> List[Dict[str, Any]]:
    if not document_ids:
        return []

    with get_conn(database_url) as conn:
        rows = conn.execute(
            """
            SELECT id, doc_type, title, status, status_message, bucket, storage_path, metadata
            FROM ai.source_documents
            WHERE id = ANY(%s)
            ORDER BY id ASC
            """,
            (document_ids,),
        ).fetchall()
        return [dict(r) for r in rows]


def get_content_set(database_url: str, content_set_id: int) -> Optional[Dict[str, Any]]:
    with get_conn(database_url) as conn:
        row = conn.execute(
            """
            SELECT id, title, status, metadata
            FROM ai.content_sets
            WHERE id = %s
            """,
            (content_set_id,),
        ).fetchone()
        return dict(row) if row else None


def get_content_set_document_ids(database_url: str, content_set_id: int) -> List[int]:
    with get_conn(database_url) as conn:
        rows = conn.execute(
            """
            SELECT source_document_id
            FROM ai.content_set_documents
            WHERE content_set_id = %s
            ORDER BY sort_order ASC, id ASC
            """,
            (content_set_id,),
        ).fetchall()
        return [int(r["source_document_id"]) for r in rows]


# -------------------------
# Scope resolver
# -------------------------

def resolve_scope_to_doc_ids(
    *,
    database_url: str,
    document_id: Optional[int],
    content_set_id: Optional[int],
    document_ids: Optional[List[int]],
) -> Tuple[List[int], Dict[str, Any]]:
    """
    Resolve inputs into doc_ids + scope descriptor.

    Priority:
      1) document_ids[] (ad-hoc)
      2) content_set_id
      3) document_id (legacy)

    Returns: (doc_ids, scope)
    scope includes hydrated documents when possible.
    """
    doc_ids: List[int] = []
    scope: Dict[str, Any] = {
        "type": None,          # "document" | "content_set" | "documents"
        "document_id": None,
        "content_set_id": None,
        "document_ids": [],
        "content_set": None,
        "documents": [],
    }

    if document_ids:
        doc_ids = sorted({int(x) for x in document_ids if int(x) > 0})
        scope["type"] = "documents"
        scope["document_ids"] = doc_ids

    elif content_set_id:
        cs = get_content_set(database_url, int(content_set_id))
        if not cs:
            return [], {"error": "Content set not found", **scope, "type": "content_set", "content_set_id": content_set_id}

        doc_ids = get_content_set_document_ids(database_url, int(content_set_id))
        scope["type"] = "content_set"
        scope["content_set_id"] = int(content_set_id)
        scope["content_set"] = cs
        scope["document_ids"] = doc_ids

    elif document_id:
        doc_ids = [int(document_id)]
        scope["type"] = "document"
        scope["document_id"] = int(document_id)
        scope["document_ids"] = doc_ids

    if doc_ids:
        scope["documents"] = get_documents(database_url, doc_ids)

    return doc_ids, scope


# -------------------------
# Helpers: filters
# -------------------------

def _build_doc_filters_sql(
    *,
    doc_type_allow: Optional[List[str]],
    meta_filters: Optional[Dict[str, Any]],
) -> Tuple[str, List[Any]]:
    """
    Returns: (sql_fragment, params)
    Applies filters on ai.source_chunks join ai.source_documents.
    """
    where = []
    params: List[Any] = []

    if doc_type_allow:
        where.append("d.doc_type = ANY(%s)")
        params.append(doc_type_allow)

    if meta_filters:
        # metadata JSONB keys expected: country_code, grade_level, subject
        if meta_filters.get("country_code"):
            where.append("(d.metadata->>'country_code') = %s")
            params.append(str(meta_filters["country_code"]))
        if meta_filters.get("grade_level") is not None and str(meta_filters.get("grade_level")).strip() != "":
            where.append("(d.metadata->>'grade_level') = %s")
            params.append(str(meta_filters["grade_level"]))
        if meta_filters.get("subject"):
            where.append("(d.metadata->>'subject') ILIKE %s")
            params.append(str(meta_filters["subject"]))

    if not where:
        return "", []

    return " AND " + " AND ".join(where), params


# -------------------------
# Chunk retrieval (multi-doc)
# -------------------------

def fetch_chunks_by_documents(
    database_url: str,
    document_ids: List[int],
    limit: int = 10,
    *,
    doc_type_allow: Optional[List[str]] = None,
    meta_filters: Optional[Dict[str, Any]] = None,
) -> List[Dict[str, Any]]:
    if not document_ids:
        return []

    extra_sql, extra_params = _build_doc_filters_sql(doc_type_allow=doc_type_allow, meta_filters=meta_filters)

    with get_conn(database_url) as conn:
        rows = conn.execute(
            f"""
            SELECT c.id, c.source_document_id, c.chunk_index, c.heading, c.page_start, c.page_end, c.text, c.metadata
            FROM ai.source_chunks c
            JOIN ai.source_documents d ON d.id = c.source_document_id
            WHERE c.source_document_id = ANY(%s)
            {extra_sql}
            ORDER BY c.source_document_id ASC, c.page_start ASC, c.page_end ASC, c.chunk_index ASC
            LIMIT %s
            """,
            ([int(x) for x in document_ids], *extra_params, int(limit)),
        ).fetchall()
        return [dict(r) for r in rows]


def search_chunks_by_documents_keyword(
    database_url: str,
    document_ids: List[int],
    query: str,
    limit: int = 10,
    *,
    doc_type_allow: Optional[List[str]] = None,
    meta_filters: Optional[Dict[str, Any]] = None,
) -> List[Dict[str, Any]]:
    if not document_ids:
        return []

    q = f"%{query}%"
    extra_sql, extra_params = _build_doc_filters_sql(doc_type_allow=doc_type_allow, meta_filters=meta_filters)

    with get_conn(database_url) as conn:
        rows = conn.execute(
            f"""
            SELECT c.id, c.source_document_id, c.chunk_index, c.heading, c.page_start, c.page_end, c.text, c.metadata
            FROM ai.source_chunks c
            JOIN ai.source_documents d ON d.id = c.source_document_id
            WHERE c.source_document_id = ANY(%s)
              AND (c.text ILIKE %s OR c.heading ILIKE %s)
            {extra_sql}
            ORDER BY c.source_document_id ASC, c.page_start ASC, c.page_end ASC, c.chunk_index ASC
            LIMIT %s
            """,
            ([int(x) for x in document_ids], q, q, *extra_params, int(limit)),
        ).fetchall()
        return [dict(r) for r in rows]


def search_chunks_by_documents_semantic(
    database_url: str,
    document_ids: List[int],
    query_vector_literal: str,
    model: str,
    limit: int = 10,
    *,
    doc_type_allow: Optional[List[str]] = None,
    meta_filters: Optional[Dict[str, Any]] = None,
) -> List[Dict[str, Any]]:
    if not document_ids:
        return []

    extra_sql, extra_params = _build_doc_filters_sql(doc_type_allow=doc_type_allow, meta_filters=meta_filters)

    with get_conn(database_url) as conn:
        rows = conn.execute(
            f"""
            SELECT
              c.id, c.source_document_id, c.chunk_index, c.heading, c.page_start, c.page_end, c.text, c.metadata
            FROM ai.source_chunks c
            JOIN ai.chunk_embeddings e ON e.chunk_id = c.id
            JOIN ai.source_documents d ON d.id = c.source_document_id
            WHERE c.source_document_id = ANY(%s)
              AND e.is_active = true
              AND e.model = %s
            {extra_sql}
            ORDER BY e.embedding <-> %s::vector
            LIMIT %s
            """,
            ([int(x) for x in document_ids], str(model), *extra_params, query_vector_literal, int(limit)),
        ).fetchall()
        return [dict(r) for r in rows]


# -------------------------
# Legacy single-doc wrappers
# -------------------------

def fetch_chunks_by_document(database_url: str, document_id: int, limit: int = 10, **kw) -> List[Dict[str, Any]]:
    return fetch_chunks_by_documents(database_url, [document_id], limit, **kw)


def search_chunks_by_document_keyword(database_url: str, document_id: int, query: str, limit: int = 10, **kw) -> List[Dict[str, Any]]:
    return search_chunks_by_documents_keyword(database_url, [document_id], query, limit, **kw)


def search_chunks_by_document_semantic(database_url: str, document_id: int, query_vector_literal: str, model: str, limit: int = 10, **kw) -> List[Dict[str, Any]]:
    return search_chunks_by_documents_semantic(database_url, [document_id], query_vector_literal, model, limit, **kw)