import json
from typing import List, Dict, Any, Optional, Tuple
import requests

from app.schemas import LessonPlanOutput, QuizOutput, ExamOutput


def call_openai_responses(api_key: str, model: str, input_text: str, max_output_tokens: int = 1200) -> str:
    if not api_key:
        raise RuntimeError("OPENAI_API_KEY is missing (required for generation)")

    url = "https://api.openai.com/v1/responses"
    headers = {"Authorization": f"Bearer {api_key}", "Content-Type": "application/json"}

    payload = {
        "model": model,
        "input": input_text,
        "max_output_tokens": max_output_tokens,
        "truncation": "auto",
    }

    r = requests.post(url, headers=headers, json=payload, timeout=180)
    if r.status_code >= 300:
        raise RuntimeError(f"OpenAI generation failed ({r.status_code}): {r.text}")

    data = r.json()

    out_text_parts: List[str] = []
    for item in data.get("output", []) or []:
        if item.get("type") == "message":
            for c in item.get("content", []) or []:
                if c.get("type") == "output_text":
                    out_text_parts.append(c.get("text", ""))

    text = "\n".join([t for t in out_text_parts if t.strip()]).strip()
    if not text and isinstance(data.get("output_text"), str):
        text = data["output_text"].strip()

    if not text:
        raise RuntimeError("OpenAI generation returned empty output.")

    return text


def _extract_json_object(text: str) -> Dict[str, Any]:
    """
    Tries hard to extract a JSON object from model output.
    """
    text = text.strip()

    if text.startswith("```"):
        # strip fenced blocks
        text = text.replace("```json", "").replace("```", "").strip()

    # find first { ... last }
    start = text.find("{")
    end = text.rfind("}")
    if start == -1 or end == -1 or end <= start:
        raise RuntimeError("Could not find JSON object in model output.")

    candidate = text[start:end + 1]
    try:
        return json.loads(candidate)
    except json.JSONDecodeError as e:
        raise RuntimeError(f"Failed to parse JSON output: {e}")


def _format_sources(chunks: List[Dict[str, Any]]) -> str:
    MAX_CHUNK_CHARS = 2200
    parts = []
    for i, ch in enumerate(chunks, start=1):
        txt = (ch.get("text") or "").strip()
        if len(txt) > MAX_CHUNK_CHARS:
            txt = txt[:MAX_CHUNK_CHARS] + "…"
        heading = ch.get("heading") or "—"
        parts.append(
            f"[C{i}] chunk_id={ch.get('id')} doc_id={ch.get('source_document_id')} "
            f"pages={ch.get('page_start')}-{ch.get('page_end')} heading={heading}\n{txt}"
        )
    return "\n\n".join(parts)


def _format_docs(documents: List[Dict[str, Any]]) -> str:
    lines = []
    for d in documents or []:
        meta = d.get("metadata") or {}
        lines.append(
            f"- doc_id={d.get('id')} type={d.get('doc_type')} title={d.get('title')} "
            f"(grade={meta.get('grade_level','—')}, subject={meta.get('subject','—')}, country={meta.get('country_code','—')})"
        )
    return "\n".join(lines) if lines else "- (none)"


def _map_citations_to_chunk_ids(
    chunks: List[Dict[str, Any]],
    citation_numbers: List[int],
) -> List[int]:
    """
    citation_numbers are like [1,3] referencing [C1],[C3]
    Returns actual chunk_id list.
    """
    out: List[int] = []
    for n in citation_numbers or []:
        idx = int(n) - 1
        if 0 <= idx < len(chunks):
            out.append(int(chunks[idx]["id"]))
    return out


def generate_notes_markdown(
    provider: str,
    openai_api_key: str,
    model: str,
    *,
    documents: List[Dict[str, Any]],
    grade: Optional[str],
    subject: Optional[str],
    topic_query: str,
    chunks: List[Dict[str, Any]],
    max_output_tokens: int = 1200,
) -> str:
    provider = (provider or "openai").lower()
    if provider != "openai":
        raise RuntimeError(f"Generation provider not implemented: {provider}")

    instructions = f"""
You are an assistant that writes teacher-ready lecture notes grounded ONLY in the provided sources.

Teacher topic/query: {topic_query}
Grade: {grade or "—"}
Subject: {subject or "—"}

Allowed documents:
{_format_docs(documents)}

Rules:
- Use ONLY the provided source chunks below. If information is missing, say: "Not found in provided sources."
- Write clear, structured notes in Markdown suitable for a teacher.
- Add a "Citations" section at the end listing which chunk(s) you used per section, using [C1], [C2], etc.
- Do not invent facts not present in the sources.

Sources:
{_format_sources(chunks)}
""".strip()

    return call_openai_responses(openai_api_key, model, instructions, max_output_tokens=max_output_tokens)


def generate_lesson_plan_json(
    provider: str,
    openai_api_key: str,
    model: str,
    *,
    documents: List[Dict[str, Any]],
    grade: Optional[str],
    subject: Optional[str],
    topic_query: str,
    chunks: List[Dict[str, Any]],
    max_output_tokens: int = 1400,
) -> LessonPlanOutput:
    provider = (provider or "openai").lower()
    if provider != "openai":
        raise RuntimeError(f"Generation provider not implemented: {provider}")

    instructions = f"""
You will create a structured LESSON PLAN in strict JSON format, grounded ONLY in the provided chunks.

Topic: {topic_query}
Grade: {grade or "—"}
Subject: {subject or "—"}

Allowed documents:
{_format_docs(documents)}

Output rules:
- Output ONLY a single JSON object. No markdown, no explanations.
- Every section MUST include "citations": a list of integers referencing chunk labels [C1],[C2],...
- Do not invent facts not present in sources. If missing, be generic and say "Not found in provided sources."

JSON shape:
{{
  "artifact_type":"lesson_plan",
  "topic":"...",
  "grade_level":"...",
  "subject":"...",
  "learning_objectives":[...],
  "key_terms":[...],
  "prerequisites":[...],
  "sections":[
    {{
      "title":"Starter / Introduction",
      "minutes":5,
      "teacher_actions":[...],
      "student_actions":[...],
      "materials":[...],
      "citations":[1,2]
    }}
  ],
  "differentiation":[...],
  "assessment":[...],
  "homework":[...]
}}

Sources:
{_format_sources(chunks)}
""".strip()

    raw = call_openai_responses(openai_api_key, model, instructions, max_output_tokens=max_output_tokens)
    obj = _extract_json_object(raw)
    return LessonPlanOutput.model_validate(obj)


def generate_quiz_json(
    provider: str,
    openai_api_key: str,
    model: str,
    *,
    documents: List[Dict[str, Any]],
    grade: Optional[str],
    subject: Optional[str],
    topic_query: str,
    chunks: List[Dict[str, Any]],
    num_questions: int = 10,
    question_types: Optional[List[str]] = None,
    difficulty: Optional[str] = None,
    max_output_tokens: int = 1600,
) -> QuizOutput:
    provider = (provider or "openai").lower()
    if provider != "openai":
        raise RuntimeError(f"Generation provider not implemented: {provider}")

    qt = question_types or ["mcq", "short_answer", "true_false"]
    instructions = f"""
You will create a QUIZ in strict JSON format, grounded ONLY in the provided chunks.

Topic: {topic_query}
Grade: {grade or "—"}
Subject: {subject or "—"}
Number of questions: {num_questions}
Allowed types: {qt}
Difficulty preference: {difficulty or "mixed"}

Allowed documents:
{_format_docs(documents)}

Output rules:
- Output ONLY a single JSON object. No markdown.
- Each question MUST have:
  - q_id like "q_1"
  - type in {qt}
  - prompt
  - answer (and options if mcq)
  - explanation (short)
  - marks (int)
  - citations: list of integers referencing [C1],[C2]...
- Do not invent facts not present in sources. If uncertain, ask a simpler question and cite the closest chunk.

JSON shape:
{{
  "artifact_type":"quiz",
  "topic":"...",
  "grade_level":"...",
  "subject":"...",
  "total_marks": 20,
  "questions":[
    {{
      "q_id":"q_1",
      "type":"mcq",
      "difficulty":"easy",
      "prompt":"...",
      "options":["A","B","C","D"],
      "answer":"B",
      "explanation":"...",
      "marks":1,
      "citations":[1,3]
    }}
  ]
}}

Sources:
{_format_sources(chunks)}
""".strip()

    raw = call_openai_responses(openai_api_key, model, instructions, max_output_tokens=max_output_tokens)
    obj = _extract_json_object(raw)
    return QuizOutput.model_validate(obj)


def generate_exam_json(
    provider: str,
    openai_api_key: str,
    model: str,
    *,
    documents: List[Dict[str, Any]],
    grade: Optional[str],
    subject: Optional[str],
    topic_query: str,
    chunks: List[Dict[str, Any]],
    duration_minutes: Optional[int] = 60,
    total_marks: Optional[int] = 50,
    max_output_tokens: int = 2000,
) -> ExamOutput:
    provider = (provider or "openai").lower()
    if provider != "openai":
        raise RuntimeError(f"Generation provider not implemented: {provider}")

    instructions = f"""
You will create an EXAM in strict JSON format, grounded ONLY in the provided chunks.

Topic: {topic_query}
Grade: {grade or "—"}
Subject: {subject or "—"}
Duration minutes: {duration_minutes}
Target total marks: {total_marks}

Allowed documents:
{_format_docs(documents)}

Output rules:
- Output ONLY a single JSON object. No markdown.
- Must include sections with instructions and questions.
- Each question MUST include:
  - q_id (like "A1" or "q_1")
  - type: mcq/short_answer/long_answer/true_false/problem
  - prompt
  - marks (int)
  - answer_guide (marking guide / rubric text)
  - citations: list of integers referencing [C1],[C2]...
- Marks should approximately sum to total_marks (best effort).
- Do not invent facts not present in sources. Keep questions grounded.

JSON shape:
{{
  "artifact_type":"exam",
  "topic":"...",
  "grade_level":"...",
  "subject":"...",
  "duration_minutes":60,
  "total_marks":50,
  "sections":[
    {{
      "section_id":"A",
      "title":"Section A",
      "instructions":"...",
      "questions":[
        {{
          "q_id":"A1",
          "type":"short_answer",
          "prompt":"...",
          "marks":2,
          "answer_guide":"...",
          "citations":[2,4]
        }}
      ]
    }}
  ]
}}

Sources:
{_format_sources(chunks)}
""".strip()

    raw = call_openai_responses(openai_api_key, model, instructions, max_output_tokens=max_output_tokens)
    obj = _extract_json_object(raw)
    return ExamOutput.model_validate(obj)