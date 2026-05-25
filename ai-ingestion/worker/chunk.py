from __future__ import annotations

import re
from dataclasses import dataclass
from typing import List, Optional, Dict, Any, Iterable, Tuple

from worker.extract import (
    Block,
    PageRecord,
    Visual,
    ElementRecord,
    TableRecord,
)


HEADING_RE = re.compile(r"^\s*\d+(\.\d+)*\s+.+$")
EXERCISE_RE = re.compile(r"^\s*(Exercise|Activity|Practice)\s+\d+(\.\d+)?", re.IGNORECASE)
EXAMPLE_RE = re.compile(r"^\s*(Example|Worked Example)\s+\d+(\.\d+)?", re.IGNORECASE)
OBJECTIVE_RE = re.compile(r"^\s*(Objective|Objectives|Learning Outcome|Learning Outcomes)\b", re.IGNORECASE)
SUMMARY_RE = re.compile(r"^\s*(Summary|Key Points|Recap)\b", re.IGNORECASE)
CAPTION_RE = re.compile(
    r"^\s*(figure|fig\.?|diagram|chart|map|image|photo|plate|table)\s*[\dA-Za-z\.\-:]*\s+.+$",
    re.IGNORECASE,
)
QUESTION_RE = re.compile(r"^\s*(\(?[a-zA-Z0-9]+\)|\d+[\.\)])\s+.+$")
TABLE_LINE_RE = re.compile(r"\s{2,}|\t|\|")
NOTE_RE = re.compile(r"^\s*(note|remember|important|key idea)\b", re.IGNORECASE)


@dataclass
class Chunk:
    heading: Optional[str]
    page_start: int
    page_end: int
    text: str
    metadata: Dict[str, Any]


# Chunk sizing review (stored in chunk metadata JSON; distinct from workflow `status` on ai.source_chunks)
CHUNK_SIZE_STATUS_GOOD = "good"
CHUNK_SIZE_STATUS_NEEDS_SPLIT = "needs_split"
CHUNK_SIZE_STATUS_NEEDS_MERGE = "needs_merge"

_CHUNK_TYPES_EXEMPT_NEEDS_MERGE = frozenset({"page_summary", "visual_summary"})

SENTENCE_SPLIT_RE = re.compile(r"(?<=[.!?])\s+(?=[A-Z0-9\"'`(])")
MARKDOWN_HEADING_LINE_RE = re.compile(r"^\s{0,3}#{1,6}\s+\S")


@dataclass(frozen=True)
class ChunkSizingConfig:
    """Thresholds and splitter settings for the document chunking pipeline."""

    measure: str  # "chars" | "tokens"
    min_size: int
    max_size: int
    overlap_chars: int


def build_chunk_sizing_config(
    *,
    measure: str,
    min_chars: int,
    min_tokens: int,
    max_chars: int,
    max_tokens: int,
    overlap_chars: int,
) -> ChunkSizingConfig:
    m = (measure or "chars").strip().lower()
    if m not in {"chars", "tokens"}:
        m = "chars"
    if m == "tokens":
        return ChunkSizingConfig(
            measure="tokens",
            min_size=max(1, int(min_tokens)),
            max_size=max(1, int(max_tokens)),
            overlap_chars=max(0, int(overlap_chars)),
        )
    return ChunkSizingConfig(
        measure="chars",
        min_size=max(0, int(min_chars)),
        max_size=max(1, int(max_chars)),
        overlap_chars=max(0, int(overlap_chars)),
    )


def estimate_token_count(text: str) -> int:
    return max(1, len((text or "").strip()) // 4)


def chunk_measure_size(text: str, measure: str) -> int:
    """Return size in characters or estimated tokens depending on `measure`."""
    t = (text or "").strip()
    if not t:
        return 0
    if measure == "tokens":
        return estimate_token_count(t)
    return len(t)


def _is_equation_block(s: str) -> bool:
    t = (s or "").strip()
    if not t:
        return False
    if "$$" in t or r"\begin{" in t or r"\end{" in t or r"\[" in t or r"\]" in t:
        return True
    if re.search(r"\([ \t]*\\[a-zA-Z]", t):  # inline \( \)
        return True
    lines = [ln for ln in t.splitlines() if ln.strip()]
    if len(lines) == 1 and re.search(r"[=∑∫√^_]{2,}", lines[0]) and len(lines[0]) < 800:
        return True
    return False


def _is_table_like_block(s: str) -> bool:
    lines = [ln for ln in (s or "").splitlines() if ln.strip()]
    if len(lines) < 2:
        return False
    pipe_lines = sum(1 for ln in lines if ln.count("|") >= 2)
    tab_lines = sum(1 for ln in lines if "\t" in ln)
    multi_space = sum(1 for ln in lines if re.search(r"\s{2,}", ln))
    return pipe_lines >= 2 or tab_lines >= 2 or multi_space >= max(2, len(lines) // 2)


def _is_bullet_list_block(s: str) -> bool:
    lines = [ln for ln in (s or "").splitlines() if ln.strip()]
    if len(lines) < 2:
        return False
    bullet_re = re.compile(r"^\s*(?:[-*•]|[a-zA-Z][\.\)]|\d+[\.)])\s+")
    hits = sum(1 for ln in lines if bullet_re.match(ln))
    return hits >= 2 and hits >= len(lines) * 0.5


def is_atomic_no_split_segment(s: str) -> bool:
    """Do not split inside tables, equations, or bullet/numbered lists."""
    return _is_equation_block(s) or _is_table_like_block(s) or _is_bullet_list_block(s)


def _hard_split_with_overlap(
    s: str,
    *,
    max_size: int,
    overlap: int,
    measure: str,
) -> List[str]:
    s = (s or "").strip()
    if not s:
        return []
    if chunk_measure_size(s, measure) <= max_size:
        return [s]

    out: List[str] = []
    start = 0
    n = len(s)
    char_budget = max_size if measure == "chars" else max(800, max_size * 4)

    while start < n:
        end = min(n, start + char_budget)
        piece = s[start:end].strip()
        if piece:
            out.append(piece)
        if end >= n:
            break
        start = max(0, end - max(0, overlap))

    return out or [s]


def _split_segment_by_sentences(
    seg: str,
    *,
    max_size: int,
    overlap: int,
    measure: str,
) -> List[str]:
    seg = seg.strip()
    if not seg:
        return []
    if chunk_measure_size(seg, measure) <= max_size:
        return [seg]

    pieces = [p.strip() for p in SENTENCE_SPLIT_RE.split(seg) if p.strip()]
    if len(pieces) <= 1:
        return _hard_split_with_overlap(seg, max_size=max_size, overlap=overlap, measure=measure)

    out: List[str] = []
    cur = ""
    for p in pieces:
        trial = f"{cur} {p}".strip() if cur else p
        if chunk_measure_size(trial, measure) <= max_size:
            cur = trial
            continue
        if cur:
            out.append(cur)
        if chunk_measure_size(p, measure) <= max_size:
            cur = p
        else:
            out.extend(_hard_split_with_overlap(p, max_size=max_size, overlap=overlap, measure=measure))
            cur = ""
    if cur:
        out.append(cur)
    return out


def _split_nonatomic_oversized_paragraph(
    para: str,
    *,
    max_size: int,
    overlap: int,
    measure: str,
) -> List[str]:
    """Split a non-atomic paragraph using line/heading boundaries, then sentences, then hard split."""
    para = para.strip()
    if not para:
        return []
    if chunk_measure_size(para, measure) <= max_size:
        return [para]

    lines = para.split("\n")
    segments: List[str] = []
    buf: List[str] = []

    for i, line in enumerate(lines):
        stripped = line.strip()
        if (
            i > 0
            and stripped
            and buf
            and (
                HEADING_RE.match(stripped)
                or MARKDOWN_HEADING_LINE_RE.match(stripped)
                or EXAMPLE_RE.match(stripped)
                or EXERCISE_RE.match(stripped)
            )
        ):
            segments.append("\n".join(buf).strip())
            buf = [line]
        else:
            buf.append(line)
    if buf:
        segments.append("\n".join(buf).strip())

    final: List[str] = []
    for seg in segments:
        seg = seg.strip()
        if not seg:
            continue
        if chunk_measure_size(seg, measure) <= max_size:
            final.append(seg)
        else:
            final.extend(_split_segment_by_sentences(seg, max_size=max_size, overlap=overlap, measure=measure))
    return final if final else [para]


def split_oversized_text_semantic(
    text: str,
    *,
    max_size: int,
    overlap_chars: int,
    measure: str,
) -> List[str]:
    """
    Split oversized text at paragraph boundaries, then headings/lines, then sentences.
    Does not split inside table-like blocks, equations, or list blocks (keeps them whole).
    """
    text = normalize_text(text)
    if not text:
        return []

    if chunk_measure_size(text, measure) <= max_size:
        return [text]

    paragraphs = [p.strip() for p in re.split(r"\n\s*\n+", text) if p.strip()]
    if not paragraphs:
        return [text]

    out: List[str] = []
    bucket: List[str] = []

    def bucket_text() -> str:
        return "\n\n".join(bucket).strip()

    def flush_bucket() -> None:
        nonlocal bucket
        if not bucket:
            return
        merged = bucket_text()
        if merged:
            out.append(merged)
        bucket = []

    for para in paragraphs:
        if is_atomic_no_split_segment(para):
            if chunk_measure_size(para, measure) > max_size:
                flush_bucket()
                out.append(para)
                continue
            trial = "\n\n".join(bucket + [para]).strip() if bucket else para
            if not bucket:
                bucket = [para]
            elif chunk_measure_size(trial, measure) <= max_size:
                bucket.append(para)
            else:
                flush_bucket()
                bucket = [para]
            continue

        if chunk_measure_size(para, measure) > max_size:
            flush_bucket()
            out.extend(
                _split_nonatomic_oversized_paragraph(
                    para, max_size=max_size, overlap=overlap_chars, measure=measure
                )
            )
            continue

        trial = "\n\n".join(bucket + [para]).strip() if bucket else para
        if not bucket:
            bucket = [para]
        elif chunk_measure_size(trial, measure) <= max_size:
            bucket.append(para)
        else:
            flush_bucket()
            bucket = [para]

    flush_bucket()
    return out if out else [text]


def split_large_text(text: str, max_chars: int = 3500, overlap_chars: int = 250) -> List[str]:
    """Backward-compatible wrapper: semantic split using character measure."""
    return split_oversized_text_semantic(
        text,
        max_size=max_chars,
        overlap_chars=overlap_chars,
        measure="chars",
    )


def apply_chunk_size_review_status(chunks: List[Chunk], sizing: ChunkSizingConfig) -> None:
    """
    Set metadata flags on each chunk: chunk_size_review_status in {good, needs_split, needs_merge}.
    Uses embedding_text when present (matches retrieval), else chunk text.
    """
    for ch in chunks:
        raw = (ch.metadata.get("embedding_text") or ch.text or "").strip()
        char_n = len(raw)
        tok_n = estimate_token_count(raw)
        ch.metadata["chunk_char_count"] = char_n
        ch.metadata["chunk_token_count_estimate"] = tok_n

        if sizing.measure == "tokens":
            metric = tok_n
        else:
            metric = char_n

        ch.metadata["chunk_size_measure"] = sizing.measure
        ch.metadata["chunk_size_min_threshold"] = sizing.min_size
        ch.metadata["chunk_size_max_threshold"] = sizing.max_size

        ctype = ch.metadata.get("chunk_type") or "section_body"

        if metric > sizing.max_size:
            ch.metadata["chunk_size_review_status"] = CHUNK_SIZE_STATUS_NEEDS_SPLIT
            ch.metadata["review_priority"] = max(int(ch.metadata.get("review_priority", 0) or 0), 45)
        elif metric < sizing.min_size and ctype not in _CHUNK_TYPES_EXEMPT_NEEDS_MERGE:
            ch.metadata["chunk_size_review_status"] = CHUNK_SIZE_STATUS_NEEDS_MERGE
            ch.metadata["review_priority"] = max(int(ch.metadata.get("review_priority", 0) or 0), 25)
        else:
            ch.metadata["chunk_size_review_status"] = CHUNK_SIZE_STATUS_GOOD

        ch.metadata["token_count_estimate"] = tok_n


def normalize_text(text: str) -> str:
    lines = [line.strip() for line in (text or "").splitlines()]
    lines = [line for line in lines if line]
    return "\n".join(lines).strip()


def normalize_inline(text: str) -> str:
    return re.sub(r"\s+", " ", (text or "")).strip()


def first_line(text: str) -> str:
    lines = normalize_text(text).splitlines()
    return lines[0].strip() if lines else ""


def classify_text_kind(text: str) -> Optional[str]:
    fl = first_line(text)
    if not fl:
        return None

    if CAPTION_RE.match(fl):
        if fl.lower().startswith("table"):
            return "table_caption"
        return "figure_caption"

    if EXERCISE_RE.match(fl):
        return "exercise"

    if EXAMPLE_RE.match(fl):
        return "worked_example"

    if OBJECTIVE_RE.match(fl):
        return "learning_objectives"

    if SUMMARY_RE.match(fl):
        return "summary"

    if HEADING_RE.match(fl):
        return "heading"

    if QUESTION_RE.match(fl):
        return "question"

    if NOTE_RE.match(fl):
        return "note"

    if TABLE_LINE_RE.search(fl) and len(fl.split()) >= 3:
        return "table_like"

    return None


def block_sort_key(block: Block) -> Tuple[int, int, float, float]:
    return (
        block.page_num,
        getattr(block, "reading_order", 0),
        getattr(block, "y0", 0.0),
        getattr(block, "x0", 0.0),
    )


def sort_blocks(blocks: Iterable[Block]) -> List[Block]:
    return sorted(blocks, key=block_sort_key)


def sort_elements(elements: Iterable[ElementRecord]) -> List[ElementRecord]:
    return sorted(
        elements,
        key=lambda e: (
            e.page_number,
            getattr(e, "reading_order", 0),
            getattr(e, "element_index", 0),
            getattr(e, "y0", 0.0),
            getattr(e, "x0", 0.0),
        ),
    )


def visuals_by_page(visuals: Optional[List[Visual]]) -> Dict[int, List[Visual]]:
    out: Dict[int, List[Visual]] = {}
    for v in visuals or []:
        out.setdefault(v.page_num, []).append(v)
    for page_num in out:
        out[page_num].sort(key=lambda x: (x.y0, x.x0, x.visual_index))
    return out


def tables_by_page(tables: Optional[List[TableRecord]]) -> Dict[int, List[TableRecord]]:
    out: Dict[int, List[TableRecord]] = {}
    for t in tables or []:
        out.setdefault(t.page_start, []).append(t)
    for page_num in out:
        out[page_num].sort(key=lambda x: (x.y0, x.x0, x.table_index))
    return out


def page_summary_text(
    page: PageRecord,
    page_elements: List[ElementRecord],
    page_visuals: List[Visual],
    page_tables: List[TableRecord],
) -> Optional[str]:
    signals: List[str] = []

    if page.has_images:
        signals.append("contains images")
    if page.has_tables:
        signals.append("contains tables")
    if page.has_diagrams:
        signals.append("contains diagrams")
    if page.metadata.get("has_equations"):
        signals.append("contains equations")

    heading_candidates: List[str] = []
    for e in page_elements[:8]:
        if e.element_type in {"heading", "subheading"}:
            txt = normalize_inline(e.title or e.text or "")
            if txt:
                heading_candidates.append(txt)

    visual_labels: List[str] = []
    for v in page_visuals[:3]:
        label = v.caption_text or v.title or v.visual_type
        if label:
            visual_labels.append(normalize_inline(label))

    table_labels: List[str] = []
    for t in page_tables[:3]:
        label = t.caption_text or t.title or f"Table {t.table_index}"
        if label:
            table_labels.append(normalize_inline(label))

    preview_parts: List[str] = []
    for e in page_elements[:6]:
        txt = normalize_inline(e.text or "")
        if txt:
            preview_parts.append(txt)
    preview = " ".join(preview_parts)[:600].strip()

    if not signals and not heading_candidates and not preview and not page_visuals and not page_tables:
        return None

    out = [f"Page {page.page_num} summary:"]
    if signals:
        out.append("This page " + "; ".join(signals) + ".")
    if heading_candidates:
        out.append("Possible section headings: " + "; ".join(heading_candidates[:4]) + ".")
    if visual_labels:
        out.append("Visual elements: " + "; ".join(visual_labels[:3]) + ".")
    if table_labels:
        out.append("Tables: " + "; ".join(table_labels[:3]) + ".")
    if preview:
        out.append("Text preview: " + preview)

    return "\n".join(out).strip()


def visual_summary_chunks(
    page_visuals: List[Visual],
    base_meta: Dict[str, Any],
    page_num: int,
    sort_seed: int,
    sizing: ChunkSizingConfig,
) -> List[Chunk]:
    chunks: List[Chunk] = []

    for i, visual in enumerate(page_visuals):
        title = visual.title or visual.caption_text or f"{visual.visual_type.title()} on page {page_num}"

        reviewed_summary = (visual.metadata or {}).get("reviewed_summary")
        custom_embedding = (visual.metadata or {}).get("embedding_text")

        desc_parts = [f"Visual type: {visual.visual_type}."]

        if visual.caption_text:
            desc_parts.append(f"Caption: {visual.caption_text}")

        if reviewed_summary:
            desc_parts.append(f"Reviewed summary: {reviewed_summary}")
        elif visual.alt_text:
            desc_parts.append(f"Visual summary: {visual.alt_text}")

        if visual.surrounding_text:
            desc_parts.append(f"Nearby text: {visual.surrounding_text[:900]}")

        text = "\n".join(desc_parts).strip()
        primary = (custom_embedding or text).strip()

        split_parts = split_oversized_text_semantic(
            primary,
            max_size=sizing.max_size,
            overlap_chars=sizing.overlap_chars,
            measure=sizing.measure,
        )
        n_parts = len(split_parts)

        for spi, part in enumerate(split_parts):
            part = part.strip()
            if not part:
                continue
            metadata = {
                **base_meta,
                "chunk_type": "visual_summary",
                "pedagogical_role": (visual.metadata or {}).get("pedagogical_role", "reference"),
                "page_number": page_num,
                "source_visual_index": visual.visual_index,
                "visual_type": visual.visual_type,
                "is_generated_summary": True,
                "is_instructional": True,
                "is_assessment_content": False,
                "linked_visual_ids": [visual.visual_index],
                "linked_table_ids": [],
                "embedding_text": part,
                "token_count_estimate": estimate_token_count(part),
                "sort_key": sort_seed + i * 1000 + spi,
                "review_priority": 30,
                "split_part_index": spi,
                "split_part_count": n_parts,
                "semantic_split": n_parts > 1,
            }

            chunks.append(
                Chunk(
                    heading=title,
                    page_start=page_num,
                    page_end=page_num,
                    text=part,
                    metadata=metadata,
                )
            )

    return chunks


def table_summary_chunks(
    page_tables: List[TableRecord],
    base_meta: Dict[str, Any],
    page_num: int,
    sort_seed: int,
    sizing: ChunkSizingConfig,
) -> List[Chunk]:
    chunks: List[Chunk] = []

    for i, table in enumerate(page_tables):
        title = table.title or table.caption_text or f"Table {table.table_index} on page {page_num}"

        text_parts: List[str] = []
        if table.caption_text:
            text_parts.append(f"Caption: {table.caption_text}")
        if table.normalized_text:
            text_parts.append(table.normalized_text)
        if table.reviewed_summary:
            text_parts.append(f"Reviewed summary: {table.reviewed_summary}")

        text = "\n\n".join([p.strip() for p in text_parts if p and p.strip()]).strip()
        if not text:
            text = f"Table on page {page_num}."

        primary = (table.embedding_text or text).strip()

        split_parts = split_oversized_text_semantic(
            primary,
            max_size=sizing.max_size,
            overlap_chars=sizing.overlap_chars,
            measure=sizing.measure,
        )
        n_parts = len(split_parts)

        for spi, part in enumerate(split_parts):
            part = part.strip()
            if not part:
                continue
            metadata = {
                **base_meta,
                "chunk_type": "table",
                "pedagogical_role": table.pedagogical_role or "reference",
                "page_number": page_num,
                "source_table_index": table.table_index,
                "table_type": table.table_type,
                "is_generated_summary": True,
                "is_instructional": True,
                "is_assessment_content": False,
                "linked_visual_ids": [],
                "linked_table_ids": [table.table_index],
                "embedding_text": part,
                "token_count_estimate": estimate_token_count(part),
                "sort_key": sort_seed + i * 1000 + spi,
                "review_priority": 40,
                "split_part_index": spi,
                "split_part_count": n_parts,
                "semantic_split": n_parts > 1,
            }

            chunks.append(
                Chunk(
                    heading=title,
                    page_start=page_num,
                    page_end=page_num,
                    text=part,
                    metadata=metadata,
                )
            )

    return chunks


def _element_links_for_page(
    element: ElementRecord,
    page_visuals: List[Visual],
    page_tables: List[TableRecord],
) -> Tuple[List[int], List[int]]:
    linked_visual_ids: List[int] = []
    linked_table_ids: List[int] = []

    ex0, ey0, ex1, ey1 = element.x0, element.y0, element.x1, element.y1

    # visuals
    for v in page_visuals:
        vx = (v.x0 + v.x1) / 2
        vy = (v.y0 + v.y1) / 2
        ex = (ex0 + ex1) / 2
        ey = (ey0 + ey1) / 2
        dist = ((vx - ex) ** 2 + (vy - ey) ** 2) ** 0.5
        if dist <= 220:
            linked_visual_ids.append(v.visual_index)

    # tables
    for t in page_tables:
        tx = (t.x0 + t.x1) / 2
        ty = (t.y0 + t.y1) / 2
        ex = (ex0 + ex1) / 2
        ey = (ey0 + ey1) / 2
        dist = ((tx - ex) ** 2 + (ty - ey) ** 2) ** 0.5
        if dist <= 240:
            linked_table_ids.append(t.table_index)

    return list(dict.fromkeys(linked_visual_ids))[:8], list(dict.fromkeys(linked_table_ids))[:8]


def _chunk_type_from_element(element: ElementRecord) -> str:
    et = element.element_type

    if et in {"heading", "subheading", "paragraph", "list", "list_item", "note", "callout"}:
        return "section_body"
    if et == "activity":
        return "exercise"
    if et == "example":
        return "worked_example"
    if et == "question":
        return "exercise"
    if et == "caption":
        txt = first_line(element.text or "")
        return "table_caption" if txt.lower().startswith("table") else "figure_caption"
    if et == "table":
        return "table"
    if et in {"figure", "equation"}:
        return "visual_summary"

    kind = classify_text_kind(element.text or "")
    if kind in {"exercise", "worked_example", "learning_objectives", "summary", "figure_caption", "table_caption", "table"}:
        return kind
    return "section_body"


def _pedagogical_role_from_element(element: ElementRecord, chunk_type: str) -> str:
    if chunk_type == "worked_example":
        return "worked_example"
    if chunk_type == "exercise":
        return "assessment" if element.is_assessment_content else "activity"
    if chunk_type == "summary":
        return "summary"
    if chunk_type in {"figure_caption", "table_caption", "visual_summary", "table"}:
        return "reference"
    if element.element_type == "note":
        return "teacher_note"
    return "concept_explanation"


def _embedding_text_for_element_chunk(
    heading: Optional[str],
    section_path: Optional[str],
    text: str,
    linked_visual_ids: List[int],
    linked_table_ids: List[int],
) -> str:
    parts: List[str] = []
    if section_path:
        parts.append(f"Section path: {section_path}.")
    elif heading:
        parts.append(f"Heading: {heading}.")

    body = normalize_text(text)
    if body:
        parts.append(body)

    if linked_visual_ids:
        parts.append("Linked visuals present.")
    if linked_table_ids:
        parts.append("Linked tables present.")

    return "\n\n".join(parts).strip()


def _flush_accumulator(
    chunks: List[Chunk],
    base_meta: Dict[str, Any],
    cur_heading: Optional[str],
    cur_section_path: Optional[str],
    cur_type: str,
    cur_role: str,
    cur_text: List[str],
    cur_visual_ids: List[int],
    cur_table_ids: List[int],
    page_start: Optional[int],
    page_end: Optional[int],
    source_element_start_index: Optional[int],
    source_element_end_index: Optional[int],
    sort_counter: int,
    sizing: ChunkSizingConfig,
    is_instructional: bool,
    is_assessment_content: bool,
    review_priority: int,
) -> int:
    if not cur_text or page_start is None or page_end is None:
        return sort_counter

    merged_text = "\n\n".join(t for t in cur_text if t and t.strip()).strip()
    if not merged_text:
        return sort_counter

    parts = split_oversized_text_semantic(
        merged_text,
        max_size=sizing.max_size,
        overlap_chars=sizing.overlap_chars,
        measure=sizing.measure,
    )
    if not parts:
        return sort_counter

    n_parts = len(parts)

    for spi, part in enumerate(parts):
        part_embedding_text = _embedding_text_for_element_chunk(
            heading=cur_heading,
            section_path=cur_section_path,
            text=part,
            linked_visual_ids=list(dict.fromkeys(cur_visual_ids)),
            linked_table_ids=list(dict.fromkeys(cur_table_ids)),
        )

        metadata = {
            **base_meta,
            "chunk_type": cur_type,
            "pedagogical_role": cur_role,
            "page_start": page_start,
            "page_end": page_end,
            "section_path": cur_section_path,
            "source_element_start_index": source_element_start_index,
            "source_element_end_index": source_element_end_index,
            "token_count_estimate": estimate_token_count(part_embedding_text),
            "linked_visual_ids": list(dict.fromkeys(cur_visual_ids))[:10],
            "linked_table_ids": list(dict.fromkeys(cur_table_ids))[:10],
            "embedding_text": part_embedding_text,
            "needs_reembedding": False,
            "is_instructional": is_instructional,
            "is_assessment_content": is_assessment_content,
            "review_priority": review_priority,
            "sort_key": sort_counter,
            "split_part_index": spi,
            "split_part_count": n_parts,
            "semantic_split": n_parts > 1,
        }

        chunks.append(
            Chunk(
                heading=cur_heading,
                page_start=page_start,
                page_end=page_end,
                text=part,
                metadata=metadata,
            )
        )
        sort_counter += 10

    return sort_counter


def chunk_blocks(
    blocks: List[Block],
    base_meta: Dict[str, Any],
    pages: Optional[List[PageRecord]] = None,
    visuals: Optional[List[Visual]] = None,
    elements: Optional[List[ElementRecord]] = None,
    tables: Optional[List[TableRecord]] = None,
    max_chars: int = 3500,
    overlap_chars: int = 250,
    include_page_summaries: bool = True,
    include_visual_summaries: bool = True,
    include_table_summaries: bool = True,
    chunk_sizing: Optional[ChunkSizingConfig] = None,
    *,
    sizing_measure: str = "chars",
    sizing_min_chars: int = 100,
    sizing_min_tokens: int = 30,
    sizing_max_tokens: int = 900,
) -> List[Chunk]:
    """
    Professional chunking pass:
    - prefers structured elements
    - supports visuals and tables as first-class assets
    - preserves section path and element ranges
    - prepares embedding_text
    """
    if chunk_sizing is None:
        sizing = build_chunk_sizing_config(
            measure=sizing_measure,
            min_chars=sizing_min_chars,
            min_tokens=sizing_min_tokens,
            max_chars=max_chars,
            max_tokens=sizing_max_tokens,
            overlap_chars=overlap_chars,
        )
    else:
        sizing = chunk_sizing

    pages_map = {p.page_num: p for p in (pages or [])}
    visuals_map = visuals_by_page(visuals)
    tables_map = tables_by_page(tables)

    chunks: List[Chunk] = []
    sort_counter = 10

    # -------------------------------------------------
    # Preferred path: structured elements
    # -------------------------------------------------
    if elements:
        ordered_elements = sort_elements(elements)

        cur_heading: Optional[str] = None
        cur_section_path: Optional[str] = None
        cur_type: str = "section_body"
        cur_role: str = "concept_explanation"
        cur_text: List[str] = []
        cur_visual_ids: List[int] = []
        cur_table_ids: List[int] = []
        page_start: Optional[int] = None
        page_end: Optional[int] = None
        source_element_start_index: Optional[int] = None
        source_element_end_index: Optional[int] = None
        cur_is_instructional = True
        cur_is_assessment = False
        cur_review_priority = 0

        current_page_num: Optional[int] = None
        page_elements_buffer: List[ElementRecord] = []

        def flush() -> None:
            nonlocal sort_counter
            nonlocal cur_heading, cur_section_path, cur_type, cur_role
            nonlocal cur_text, cur_visual_ids, cur_table_ids
            nonlocal page_start, page_end
            nonlocal source_element_start_index, source_element_end_index
            nonlocal cur_is_instructional, cur_is_assessment, cur_review_priority

            sort_counter = _flush_accumulator(
                chunks=chunks,
                base_meta=base_meta,
                cur_heading=cur_heading,
                cur_section_path=cur_section_path,
                cur_type=cur_type,
                cur_role=cur_role,
                cur_text=cur_text,
                cur_visual_ids=cur_visual_ids,
                cur_table_ids=cur_table_ids,
                page_start=page_start,
                page_end=page_end,
                source_element_start_index=source_element_start_index,
                source_element_end_index=source_element_end_index,
                sort_counter=sort_counter,
                sizing=sizing,
                is_instructional=cur_is_instructional,
                is_assessment_content=cur_is_assessment,
                review_priority=cur_review_priority,
            )

            cur_text = []
            cur_visual_ids = []
            cur_table_ids = []
            page_start = None
            page_end = None
            source_element_start_index = None
            source_element_end_index = None
            cur_type = "section_body"
            cur_role = "concept_explanation"
            cur_is_instructional = True
            cur_is_assessment = False
            cur_review_priority = 0

        def emit_page_assets(page_num: int, page_elements: List[ElementRecord]) -> None:
            nonlocal sort_counter

            page = pages_map.get(page_num)
            page_visuals = visuals_map.get(page_num, [])
            page_tables = tables_map.get(page_num, [])

            if include_page_summaries and page:
                summary = page_summary_text(page, page_elements, page_visuals, page_tables)
                if summary:
                    embedding_text = summary
                    chunks.append(
                        Chunk(
                            heading=f"Page {page_num} Summary",
                            page_start=page_num,
                            page_end=page_num,
                            text=summary,
                            metadata={
                                **base_meta,
                                "chunk_type": "page_summary",
                                "pedagogical_role": "reference",
                                "page_number": page_num,
                                "token_count_estimate": estimate_token_count(embedding_text),
                                "is_generated_summary": True,
                                "is_instructional": True,
                                "is_assessment_content": False,
                                "linked_visual_ids": [],
                                "linked_table_ids": [],
                                "embedding_text": embedding_text,
                                "sort_key": sort_counter,
                                "review_priority": 20,
                            },
                        )
                    )
                    sort_counter += 10

            if include_visual_summaries and page_visuals:
                vs = visual_summary_chunks(
                    page_visuals=page_visuals,
                    base_meta=base_meta,
                    page_num=page_num,
                    sort_seed=sort_counter,
                    sizing=sizing,
                )
                chunks.extend(vs)
                if vs:
                    sort_counter = max(int(c.metadata.get("sort_key", 0)) for c in vs) + 10

            if include_table_summaries and page_tables:
                ts = table_summary_chunks(
                    page_tables=page_tables,
                    base_meta=base_meta,
                    page_num=page_num,
                    sort_seed=sort_counter,
                    sizing=sizing,
                )
                chunks.extend(ts)
                if ts:
                    sort_counter = max(int(c.metadata.get("sort_key", 0)) for c in ts) + 10

        for e in ordered_elements:
            if current_page_num is None:
                current_page_num = e.page_number

            if e.page_number != current_page_num:
                flush()
                emit_page_assets(current_page_num, page_elements_buffer)
                page_elements_buffer = []
                current_page_num = e.page_number

            page_elements_buffer.append(e)

            etext = normalize_text(e.text or "")
            if not etext and e.element_type not in {"figure", "equation", "table"}:
                continue

            element_chunk_type = _chunk_type_from_element(e)
            element_role = _pedagogical_role_from_element(e, element_chunk_type)

            page_visuals = visuals_map.get(e.page_number, [])
            page_tables = tables_map.get(e.page_number, [])
            element_visual_ids, element_table_ids = _element_links_for_page(e, page_visuals, page_tables)

            this_heading = normalize_inline(e.title or e.text or "") if e.element_type in {"heading", "subheading"} else None
            this_section_path = e.hierarchy_path

            standalone_types = {"exercise", "worked_example", "learning_objectives", "summary", "figure_caption", "table_caption", "table", "visual_summary"}

            if e.element_type in {"heading", "subheading"}:
                flush()
                cur_heading = this_heading
                cur_section_path = this_section_path
                cur_type = "section_body"
                cur_role = "concept_explanation"
                page_start = e.page_number
                page_end = e.page_number
                source_element_start_index = e.element_index
                source_element_end_index = e.element_index
                cur_text = [etext] if etext else []
                cur_visual_ids = list(element_visual_ids)
                cur_table_ids = list(element_table_ids)
                cur_is_instructional = True
                cur_is_assessment = False
                cur_review_priority = 10
                continue

            if element_chunk_type in standalone_types:
                flush()

                chunk_heading = this_heading or cur_heading or first_line(etext) or e.element_type.replace("_", " ").title()
                chunk_section_path = this_section_path or cur_section_path

                chunk_body = etext
                if not chunk_body and e.element_type in {"figure", "equation"}:
                    chunk_body = normalize_text(e.text or e.title or "")

                body_parts = split_oversized_text_semantic(
                    chunk_body,
                    max_size=sizing.max_size,
                    overlap_chars=sizing.overlap_chars,
                    measure=sizing.measure,
                )
                if not body_parts:
                    body_parts = [chunk_body]
                n_body = len(body_parts)

                for spi, part in enumerate(body_parts):
                    part_embedding = _embedding_text_for_element_chunk(
                        heading=chunk_heading,
                        section_path=chunk_section_path,
                        text=part,
                        linked_visual_ids=element_visual_ids,
                        linked_table_ids=element_table_ids,
                    )
                    metadata = {
                        **base_meta,
                        "chunk_type": element_chunk_type,
                        "pedagogical_role": element_role,
                        "page_start": e.page_number,
                        "page_end": e.page_number,
                        "section_path": chunk_section_path,
                        "source_element_start_index": e.element_index,
                        "source_element_end_index": e.element_index,
                        "linked_visual_ids": list(dict.fromkeys(element_visual_ids))[:10],
                        "linked_table_ids": list(dict.fromkeys(element_table_ids))[:10],
                        "embedding_text": part_embedding,
                        "needs_reembedding": False,
                        "is_instructional": e.is_instructional,
                        "is_assessment_content": e.is_assessment_content,
                        "token_count_estimate": estimate_token_count(part_embedding),
                        "sort_key": sort_counter,
                        "review_priority": 50 if element_chunk_type in {"table", "visual_summary"} else 35,
                        "split_part_index": spi,
                        "split_part_count": n_body,
                        "semantic_split": n_body > 1,
                    }

                    chunks.append(
                        Chunk(
                            heading=chunk_heading,
                            page_start=e.page_number,
                            page_end=e.page_number,
                            text=part,
                            metadata=metadata,
                        )
                    )
                    sort_counter += 10
                continue

            # accumulate normal instructional body
            if page_start is None:
                page_start = e.page_number
                source_element_start_index = e.element_index
                if not cur_heading and this_heading:
                    cur_heading = this_heading
                if not cur_section_path and this_section_path:
                    cur_section_path = this_section_path

            page_end = e.page_number
            source_element_end_index = e.element_index

            if not cur_heading and this_heading:
                cur_heading = this_heading
            if not cur_section_path and this_section_path:
                cur_section_path = this_section_path

            cur_type = "section_body"
            cur_role = "concept_explanation"
            cur_text.append(etext)
            cur_visual_ids.extend(element_visual_ids)
            cur_table_ids.extend(element_table_ids)
            cur_is_instructional = cur_is_instructional and e.is_instructional
            cur_is_assessment = cur_is_assessment or e.is_assessment_content
            cur_review_priority = max(cur_review_priority, 10)

            merged_so_far = "\n\n".join(cur_text)
            if chunk_measure_size(merged_so_far, sizing.measure) > sizing.max_size:
                flush()
                # preserve heading context across section flushes

        flush()

        if current_page_num is not None:
            emit_page_assets(current_page_num, page_elements_buffer)

    # -------------------------------------------------
    # Fallback path: raw blocks only
    # -------------------------------------------------
    else:
        blocks = sort_blocks(blocks)

        cur_heading: Optional[str] = None
        cur_text: List[str] = []
        cur_visual_ids: List[int] = []
        cur_table_ids: List[int] = []
        cur_type: str = "section_body"
        page_start: Optional[int] = None
        page_end: Optional[int] = None

        def flush_block_mode(force_heading: Optional[str] = None) -> None:
            nonlocal sort_counter, cur_text, cur_visual_ids, cur_table_ids, cur_type, page_start, page_end

            if not cur_text or page_start is None or page_end is None:
                cur_text = []
                cur_visual_ids = []
                cur_table_ids = []
                return

            merged_text = "\n\n".join(t for t in cur_text if t.strip()).strip()
            if not merged_text:
                cur_text = []
                cur_visual_ids = []
                cur_table_ids = []
                return

            parts = split_oversized_text_semantic(
                merged_text,
                max_size=sizing.max_size,
                overlap_chars=sizing.overlap_chars,
                measure=sizing.measure,
            )
            n_parts = len(parts)
            for spi, part in enumerate(parts):
                embedding_text = _embedding_text_for_element_chunk(
                    heading=force_heading or cur_heading,
                    section_path=None,
                    text=part,
                    linked_visual_ids=list(dict.fromkeys(cur_visual_ids)),
                    linked_table_ids=list(dict.fromkeys(cur_table_ids)),
                )
                chunks.append(
                    Chunk(
                        heading=force_heading or cur_heading,
                        page_start=page_start,
                        page_end=page_end,
                        text=part,
                        metadata={
                            **base_meta,
                            "chunk_type": cur_type,
                            "pedagogical_role": "concept_explanation",
                            "page_start": page_start,
                            "page_end": page_end,
                            "token_count_estimate": estimate_token_count(embedding_text),
                            "linked_visual_ids": list(dict.fromkeys(cur_visual_ids))[:10],
                            "linked_table_ids": list(dict.fromkeys(cur_table_ids))[:10],
                            "embedding_text": embedding_text,
                            "needs_reembedding": False,
                            "is_instructional": True,
                            "is_assessment_content": cur_type == "exercise",
                            "sort_key": sort_counter,
                            "review_priority": 10,
                            "split_part_index": spi,
                            "split_part_count": n_parts,
                            "semantic_split": n_parts > 1,
                        },
                    )
                )
                sort_counter += 10

            cur_text = []
            cur_visual_ids = []
            cur_table_ids = []
            cur_type = "section_body"

        for b in blocks:
            text = normalize_text(b.text)
            if not text:
                continue

            fl = first_line(text)
            kind = classify_text_kind(fl)

            if page_start is None:
                page_start = b.page_num
            page_end = b.page_num

            # rough page-scoped linking
            for v in visuals_map.get(b.page_num, []):
                cur_visual_ids.append(v.visual_index)
            for t in tables_map.get(b.page_num, []):
                cur_table_ids.append(t.table_index)

            if kind == "heading":
                flush_block_mode()
                cur_heading = fl
                cur_type = "section_body"
                page_start = b.page_num
                page_end = b.page_num
                cur_text.append(text)
                continue

            if kind in ("exercise", "worked_example", "learning_objectives", "summary", "figure_caption", "table_caption", "table_like"):
                flush_block_mode()
                chunk_type = "table" if kind == "table_like" else kind
                heading = fl if kind != "table_like" else (cur_heading or "Table Content")
                body_parts = split_oversized_text_semantic(
                    text,
                    max_size=sizing.max_size,
                    overlap_chars=sizing.overlap_chars,
                    measure=sizing.measure,
                )
                n_bp = len(body_parts)
                for spi, part in enumerate(body_parts):
                    embedding_text = _embedding_text_for_element_chunk(
                        heading=heading,
                        section_path=None,
                        text=part,
                        linked_visual_ids=list(dict.fromkeys(cur_visual_ids)),
                        linked_table_ids=list(dict.fromkeys(cur_table_ids)),
                    )
                    chunks.append(
                        Chunk(
                            heading=heading,
                            page_start=b.page_num,
                            page_end=b.page_num,
                            text=part,
                            metadata={
                                **base_meta,
                                "chunk_type": chunk_type,
                                "pedagogical_role": "reference" if chunk_type in {"table", "figure_caption", "table_caption"} else "activity",
                                "page_start": b.page_num,
                                "page_end": b.page_num,
                                "token_count_estimate": estimate_token_count(embedding_text),
                                "linked_visual_ids": list(dict.fromkeys(cur_visual_ids))[:10],
                                "linked_table_ids": list(dict.fromkeys(cur_table_ids))[:10],
                                "embedding_text": embedding_text,
                                "needs_reembedding": False,
                                "is_instructional": True,
                                "is_assessment_content": chunk_type == "exercise",
                                "sort_key": sort_counter,
                                "review_priority": 20,
                                "split_part_index": spi,
                                "split_part_count": n_bp,
                                "semantic_split": n_bp > 1,
                            },
                        )
                    )
                    sort_counter += 10
                cur_text = []
                cur_visual_ids = []
                cur_table_ids = []
                page_start = None
                page_end = None
                continue

            cur_text.append(text)
            merged_blk = "\n\n".join(cur_text)
            if chunk_measure_size(merged_blk, sizing.measure) > sizing.max_size:
                flush_block_mode()
                page_start = None
                page_end = None

        flush_block_mode()

    apply_chunk_size_review_status(chunks, sizing)

    chunks.sort(
        key=lambda c: (
            int(c.metadata.get("sort_key", 0)),
            c.page_start,
            c.page_end,
            c.heading or "",
            int(c.metadata.get("split_part_index", 0)),
        )
    )

    return chunks