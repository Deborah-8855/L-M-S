from fastapi import FastAPI, HTTPException
from pydantic import BaseModel, Field, model_validator
from typing import Any, Dict, List, Optional, Literal

from app.config import get_settings
from app.embed import embed_query, to_vector_literal
from app.retrieval import (
    resolve_scope_to_doc_ids,
    fetch_chunks_by_documents,
    search_chunks_by_documents_keyword,
    search_chunks_by_documents_semantic,
)
from app.generation import (
    generate_notes_markdown,
    generate_lesson_plan_json,
    generate_quiz_json,
    generate_exam_json,
    _map_citations_to_chunk_ids,  # internal helper; okay in same package
)
from app.schemas import LessonPlanOutput, QuizOutput, ExamOutput

app = FastAPI(title="AI Orchestrator", version="0.8.0")
settings = get_settings()


# -------------------------
# Response DTOs
# -------------------------

class Citation(BaseModel):
    chunk_id: int
    page_start: int
    page_end: int
    heading: Optional[str] = None
    source_document_id: Optional[int] = None
    ref_key: Optional[str] = None  # for quiz/exam per-question mapping


class ChunkPreview(BaseModel):
    chunk_id: int
    source_document_id: int
    chunk_index: int
    heading: Optional[str]
    page_start: int
    page_end: int
    chunk_type: str
    text_preview: str


# -------------------------
# Scope input
# -------------------------

class ScopeInput(BaseModel):
    document_id: Optional[int] = Field(None, description="ai.source_documents.id (legacy)")
    content_set_id: Optional[int] = Field(None, description="ai.content_sets.id (multi-doc)")
    document_ids: Optional[List[int]] = Field(None, description="Ad-hoc document ids (multi-doc)")

    @model_validator(mode="after")
    def validate_scope(self):
        if self.document_ids and any(int(x) > 0 for x in self.document_ids):
            return self
        if self.content_set_id and int(self.content_set_id) > 0:
            return self
        if self.document_id and int(self.document_id) > 0:
            return self
        raise ValueError("Scope is required: document_id OR content_set_id OR document_ids[]")


class RetrievalFilters(BaseModel):
    doc_type_allow: Optional[List[str]] = None
    country_code: Optional[str] = None
    grade_level: Optional[str] = None
    subject: Optional[str] = None

    def to_meta_filters(self) -> Dict[str, Any]:
        return {
            "country_code": self.country_code,
            "grade_level": self.grade_level,
            "subject": self.subject,
        }


@app.get("/health")
def health():
    return {"ok": True}


# -------------------------
# Shared retrieval function
# -------------------------

def run_retrieval(
    *,
    doc_ids: List[int],
    query: str,
    limit: int,
    mode: str,
    filters: Optional[RetrievalFilters],
) -> (List[Dict[str, Any]], str):
    doc_type_allow = filters.doc_type_allow if filters else None
    meta_filters = filters.to_meta_filters() if filters else None

    if not query:
        rows = fetch_chunks_by_documents(
            settings.database_url, doc_ids, limit,
            doc_type_allow=doc_type_allow, meta_filters=meta_filters
        )
        return rows, "by_documents"

    if mode == "keyword":
        rows = search_chunks_by_documents_keyword(
            settings.database_url, doc_ids, query, limit,
            doc_type_allow=doc_type_allow, meta_filters=meta_filters
        )
        return rows, "keyword"

    if mode == "semantic":
        qvec = embed_query(settings.embedding_provider, settings.openai_api_key, settings.embedding_model, query)
        rows = search_chunks_by_documents_semantic(
            settings.database_url, doc_ids, to_vector_literal(qvec), settings.embedding_model, limit,
            doc_type_allow=doc_type_allow, meta_filters=meta_filters
        )
        return rows, "semantic"

    # auto
    try:
        qvec = embed_query(settings.embedding_provider, settings.openai_api_key, settings.embedding_model, query)
        rows = search_chunks_by_documents_semantic(
            settings.database_url, doc_ids, to_vector_literal(qvec), settings.embedding_model, limit,
            doc_type_allow=doc_type_allow, meta_filters=meta_filters
        )
        if rows:
            return rows, "semantic"
    except Exception:
        pass

    rows = search_chunks_by_documents_keyword(
        settings.database_url, doc_ids, query, limit,
        doc_type_allow=doc_type_allow, meta_filters=meta_filters
    )
    return rows, "keyword_fallback"


def build_preview_and_citations(rows: List[Dict[str, Any]]) -> (List[ChunkPreview], List[Citation]):
    chunks_out: List[ChunkPreview] = []
    citations_out: List[Citation] = []

    for r in rows:
        meta = r.get("metadata") or {}
        chunk_type = meta.get("chunk_type", "section_body")

        full_text = r.get("text") or ""
        preview = full_text[:600] + ("…" if len(full_text) > 600 else "")

        chunks_out.append(ChunkPreview(
            chunk_id=int(r["id"]),
            source_document_id=int(r["source_document_id"]),
            chunk_index=int(r["chunk_index"]),
            heading=r.get("heading"),
            page_start=int(r["page_start"]),
            page_end=int(r["page_end"]),
            chunk_type=str(chunk_type),
            text_preview=str(preview),
        ))

        citations_out.append(Citation(
            chunk_id=int(r["id"]),
            page_start=int(r["page_start"]),
            page_end=int(r["page_end"]),
            heading=r.get("heading"),
            source_document_id=int(r["source_document_id"]),
            ref_key=None,
        ))

    return chunks_out, citations_out


def legacy_document_object(scope: Dict[str, Any]) -> Dict[str, Any]:
    docs = (scope or {}).get("documents") or []
    if len(docs) == 1:
        d = docs[0]
        return {
            "id": d["id"],
            "title": d["title"],
            "doc_type": d["doc_type"],
            "status": d.get("status"),
            "status_message": d.get("status_message"),
            "bucket": d.get("bucket"),
            "storage_path": d.get("storage_path"),
            "metadata": d.get("metadata") or {},
        }
    return {
        "id": None,
        "title": f"Multiple documents ({len(docs)})",
        "doc_type": "mixed",
        "status": "n/a",
        "metadata": {},
        "document_ids": [d["id"] for d in docs],
    }


# -------------------------
# /generate (retrieval tester)
# -------------------------

class GenerateRequest(ScopeInput):
    query: Optional[str] = None
    limit: int = Field(8, ge=1, le=50)
    search_mode: Literal["auto", "keyword", "semantic"] = "auto"
    filters: Optional[RetrievalFilters] = None


class GenerateResponse(BaseModel):
    document: Dict[str, Any]             # legacy
    scope: Dict[str, Any]               # full scope
    chunks: List[ChunkPreview]
    citations: List[Citation]
    mode_used: str


@app.post("/generate", response_model=GenerateResponse)
def generate(req: GenerateRequest):
    doc_ids, scope = resolve_scope_to_doc_ids(
        database_url=settings.database_url,
        document_id=req.document_id,
        content_set_id=req.content_set_id,
        document_ids=req.document_ids,
    )

    if not doc_ids:
        raise HTTPException(status_code=404, detail=scope.get("error") if isinstance(scope, dict) else "No documents found")

    rows, mode_used = run_retrieval(
        doc_ids=doc_ids,
        query=(req.query or "").strip(),
        limit=req.limit,
        mode=req.search_mode,
        filters=req.filters,
    )

    chunks_out, citations_out = build_preview_and_citations(rows)

    return GenerateResponse(
        document=legacy_document_object(scope),
        scope=scope,
        chunks=chunks_out,
        citations=citations_out,
        mode_used=mode_used,
    )


# -------------------------
# /generate-notes
# -------------------------

class GenerateNotesRequest(ScopeInput):
    topic: str = Field(..., min_length=2, max_length=300)
    limit: int = Field(10, ge=1, le=40)
    search_mode: Literal["auto", "keyword", "semantic"] = "auto"
    filters: Optional[RetrievalFilters] = None

    grade_level: Optional[str] = None
    subject: Optional[str] = None


class GenerateNotesResponse(BaseModel):
    document: Dict[str, Any]
    scope: Dict[str, Any]
    mode_used: str
    citations: List[Citation]
    notes_markdown: str


@app.post("/generate-notes", response_model=GenerateNotesResponse)
def generate_notes(req: GenerateNotesRequest):
    doc_ids, scope = resolve_scope_to_doc_ids(
        database_url=settings.database_url,
        document_id=req.document_id,
        content_set_id=req.content_set_id,
        document_ids=req.document_ids,
    )
    if not doc_ids:
        raise HTTPException(status_code=404, detail=scope.get("error") if isinstance(scope, dict) else "No documents found")

    topic = req.topic.strip()

    rows, mode_used = run_retrieval(
        doc_ids=doc_ids,
        query=topic,
        limit=req.limit,
        mode=req.search_mode,
        filters=req.filters,
    )
    if not rows:
        raise HTTPException(status_code=422, detail="No chunks found for this topic. Try a different query.")

    _chunks_out, citations_out = build_preview_and_citations(rows)

    docs = (scope or {}).get("documents") or []
    grade = req.grade_level
    subject = req.subject
    if (not grade or not subject) and len(docs) == 1:
        meta = docs[0].get("metadata") or {}
        grade = grade or (str(meta.get("grade_level")) if meta.get("grade_level") is not None else None)
        subject = subject or (str(meta.get("subject")) if meta.get("subject") is not None else None)

    text = generate_notes_markdown(
        settings.gen_provider,
        settings.openai_api_key,
        settings.gen_model,
        documents=docs,
        grade=grade,
        subject=subject,
        topic_query=topic,
        chunks=rows,
        max_output_tokens=settings.gen_max_output_tokens,
    )

    return GenerateNotesResponse(
        document=legacy_document_object(scope),
        scope=scope,
        mode_used=mode_used,
        citations=citations_out,
        notes_markdown=text,
    )


# -------------------------
# /generate-lesson-plan
# -------------------------

class GenerateLessonPlanRequest(ScopeInput):
    topic: str = Field(..., min_length=2, max_length=300)
    limit: int = Field(14, ge=1, le=40)
    search_mode: Literal["auto", "keyword", "semantic"] = "auto"
    filters: Optional[RetrievalFilters] = None

    grade_level: Optional[str] = None
    subject: Optional[str] = None


class GenerateLessonPlanResponse(BaseModel):
    document: Dict[str, Any]
    scope: Dict[str, Any]
    mode_used: str
    citations: List[Citation]
    lesson_plan: LessonPlanOutput


@app.post("/generate-lesson-plan", response_model=GenerateLessonPlanResponse)
def generate_lesson_plan(req: GenerateLessonPlanRequest):
    doc_ids, scope = resolve_scope_to_doc_ids(
        database_url=settings.database_url,
        document_id=req.document_id,
        content_set_id=req.content_set_id,
        document_ids=req.document_ids,
    )
    if not doc_ids:
        raise HTTPException(status_code=404, detail=scope.get("error") if isinstance(scope, dict) else "No documents found")

    topic = req.topic.strip()

    # recommend default filters for lesson plan (if none)
    # (You can remove if you want fully free retrieval)
    if req.filters is None:
        req.filters = RetrievalFilters(doc_type_allow=["syllabus", "textbook"])

    rows, mode_used = run_retrieval(
        doc_ids=doc_ids,
        query=topic,
        limit=req.limit,
        mode=req.search_mode,
        filters=req.filters,
    )
    if not rows:
        raise HTTPException(status_code=422, detail="No chunks found. Try different topic or relax filters.")

    docs = (scope or {}).get("documents") or []
    grade = req.grade_level
    subject = req.subject

    out = generate_lesson_plan_json(
        settings.gen_provider,
        settings.openai_api_key,
        settings.gen_model,
        documents=docs,
        grade=grade,
        subject=subject,
        topic_query=topic,
        chunks=rows,
        max_output_tokens=max(settings.gen_max_output_tokens, 1400),
    )

    # citations: keep as chunk list; no ref_key for lesson plan MVP
    _chunks_out, citations_out = build_preview_and_citations(rows)

    return GenerateLessonPlanResponse(
        document=legacy_document_object(scope),
        scope=scope,
        mode_used=mode_used,
        citations=citations_out,
        lesson_plan=out,
    )


# -------------------------
# /generate-quiz
# -------------------------

class GenerateQuizRequest(ScopeInput):
    topic: str = Field(..., min_length=2, max_length=300)
    limit: int = Field(18, ge=1, le=40)
    search_mode: Literal["auto", "keyword", "semantic"] = "auto"
    filters: Optional[RetrievalFilters] = None

    grade_level: Optional[str] = None
    subject: Optional[str] = None

    num_questions: int = Field(10, ge=1, le=50)
    question_types: Optional[List[Literal["mcq", "short_answer", "true_false"]]] = None
    difficulty: Optional[Literal["easy", "medium", "hard", "mixed"]] = "mixed"


class GenerateQuizResponse(BaseModel):
    document: Dict[str, Any]
    scope: Dict[str, Any]
    mode_used: str
    citations: List[Citation]          # includes ref_key per question
    quiz: QuizOutput


@app.post("/generate-quiz", response_model=GenerateQuizResponse)
def generate_quiz(req: GenerateQuizRequest):
    doc_ids, scope = resolve_scope_to_doc_ids(
        database_url=settings.database_url,
        document_id=req.document_id,
        content_set_id=req.content_set_id,
        document_ids=req.document_ids,
    )
    if not doc_ids:
        raise HTTPException(status_code=404, detail=scope.get("error") if isinstance(scope, dict) else "No documents found")

    topic = req.topic.strip()

    # default: avoid past_paper unless explicitly allowed
    if req.filters is None:
        req.filters = RetrievalFilters(doc_type_allow=["syllabus", "textbook"])

    rows, mode_used = run_retrieval(
        doc_ids=doc_ids,
        query=topic,
        limit=req.limit,
        mode=req.search_mode,
        filters=req.filters,
    )
    if not rows:
        raise HTTPException(status_code=422, detail="No chunks found. Try different topic or relax filters.")

    docs = (scope or {}).get("documents") or []
    out = generate_quiz_json(
        settings.gen_provider,
        settings.openai_api_key,
        settings.gen_model,
        documents=docs,
        grade=req.grade_level,
        subject=req.subject,
        topic_query=topic,
        chunks=rows,
        num_questions=req.num_questions,
        question_types=list(req.question_types) if req.question_types else None,
        difficulty=req.difficulty if req.difficulty != "mixed" else None,
        max_output_tokens=max(settings.gen_max_output_tokens, 1600),
    )

    # Build citations list with ref_key per question
    citations_out: List[Citation] = []
    for q in out.questions:
        chunk_ids = _map_citations_to_chunk_ids(rows, q.citations)
        for cid in chunk_ids:
            # locate row for page ranges
            r = next((x for x in rows if int(x["id"]) == int(cid)), None)
            if not r:
                continue
            citations_out.append(Citation(
                chunk_id=int(r["id"]),
                page_start=int(r["page_start"]),
                page_end=int(r["page_end"]),
                heading=r.get("heading"),
                source_document_id=int(r["source_document_id"]),
                ref_key=q.q_id,
            ))

    return GenerateQuizResponse(
        document=legacy_document_object(scope),
        scope=scope,
        mode_used=mode_used,
        citations=citations_out,
        quiz=out,
    )


# -------------------------
# /generate-exam
# -------------------------

class GenerateExamRequest(ScopeInput):
    topic: str = Field(..., min_length=2, max_length=300)
    limit: int = Field(22, ge=1, le=40)
    search_mode: Literal["auto", "keyword", "semantic"] = "auto"
    filters: Optional[RetrievalFilters] = None

    grade_level: Optional[str] = None
    subject: Optional[str] = None

    duration_minutes: Optional[int] = 60
    total_marks: Optional[int] = 50


class GenerateExamResponse(BaseModel):
    document: Dict[str, Any]
    scope: Dict[str, Any]
    mode_used: str
    citations: List[Citation]          # includes ref_key per question
    exam: ExamOutput


@app.post("/generate-exam", response_model=GenerateExamResponse)
def generate_exam(req: GenerateExamRequest):
    doc_ids, scope = resolve_scope_to_doc_ids(
        database_url=settings.database_url,
        document_id=req.document_id,
        content_set_id=req.content_set_id,
        document_ids=req.document_ids,
    )
    if not doc_ids:
        raise HTTPException(status_code=404, detail=scope.get("error") if isinstance(scope, dict) else "No documents found")

    topic = req.topic.strip()

    # default: textbook + syllabus. If you want "past_paper" allowed, pass it in filters explicitly.
    if req.filters is None:
        req.filters = RetrievalFilters(doc_type_allow=["syllabus", "textbook"])

    rows, mode_used = run_retrieval(
        doc_ids=doc_ids,
        query=topic,
        limit=req.limit,
        mode=req.search_mode,
        filters=req.filters,
    )
    if not rows:
        raise HTTPException(status_code=422, detail="No chunks found. Try different topic or relax filters.")

    docs = (scope or {}).get("documents") or []
    out = generate_exam_json(
        settings.gen_provider,
        settings.openai_api_key,
        settings.gen_model,
        documents=docs,
        grade=req.grade_level,
        subject=req.subject,
        topic_query=topic,
        chunks=rows,
        duration_minutes=req.duration_minutes,
        total_marks=req.total_marks,
        max_output_tokens=max(settings.gen_max_output_tokens, 2000),
    )

    citations_out: List[Citation] = []
    for sec in out.sections:
        for q in sec.questions:
            ref_key = f"{sec.section_id}:{q.q_id}"
            chunk_ids = _map_citations_to_chunk_ids(rows, q.citations)
            for cid in chunk_ids:
                r = next((x for x in rows if int(x["id"]) == int(cid)), None)
                if not r:
                    continue
                citations_out.append(Citation(
                    chunk_id=int(r["id"]),
                    page_start=int(r["page_start"]),
                    page_end=int(r["page_end"]),
                    heading=r.get("heading"),
                    source_document_id=int(r["source_document_id"]),
                    ref_key=ref_key,
                ))

    return GenerateExamResponse(
        document=legacy_document_object(scope),
        scope=scope,
        mode_used=mode_used,
        citations=citations_out,
        exam=out,
    )