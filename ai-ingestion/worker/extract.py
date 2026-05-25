from __future__ import annotations

import os
import re
from dataclasses import dataclass, field
from typing import Any, Dict, List, Optional, Tuple

import fitz  # PyMuPDF


# -----------------------------
# Data models
# -----------------------------

@dataclass
class Block:
    page_num: int  # 1-based PDF page number
    text: str

    # geometry
    x0: float
    y0: float
    x1: float
    y1: float

    # source metadata
    block_no: int
    block_type: str  # text|caption_candidate|table_candidate|other
    reading_order: int

    metadata: Dict[str, Any] = field(default_factory=dict)


@dataclass
class PageRecord:
    page_num: int
    width: int
    height: int
    rotation: int
    text_content: str
    has_images: bool
    has_tables: bool
    has_diagrams: bool
    render_path: Optional[str] = None
    metadata: Dict[str, Any] = field(default_factory=dict)


@dataclass
class Visual:
    page_num: int
    visual_index: int
    visual_type: str  # figure|diagram|chart|photo|map|table_image|equation_image|other

    x0: float
    y0: float
    x1: float
    y1: float

    caption_text: Optional[str] = None
    title: Optional[str] = None
    alt_text: Optional[str] = None
    surrounding_text: Optional[str] = None
    storage_path: Optional[str] = None

    metadata: Dict[str, Any] = field(default_factory=dict)


@dataclass
class ElementRecord:
    element_index: int
    page_number: int
    element_type: str  # heading|paragraph|list|list_item|table|figure|caption|equation|activity|question|answer|note|callout|example|subheading
    text: Optional[str]

    title: Optional[str] = None
    normalized_text: Optional[str] = None
    hierarchy_path: Optional[str] = None
    heading_level: Optional[int] = None

    x0: float = 0.0
    y0: float = 0.0
    x1: float = 0.0
    y1: float = 0.0

    reading_order: int = 0
    parent_element_index: Optional[int] = None

    is_structural: bool = False
    is_instructional: bool = True
    is_assessment_content: bool = False

    status: str = "detected"
    metadata: Dict[str, Any] = field(default_factory=dict)

    @property
    def bbox(self) -> Dict[str, float]:
        return {
            "x0": self.x0,
            "y0": self.y0,
            "x1": self.x1,
            "y1": self.y1,
        }


@dataclass
class TableCellRecord:
    row_index: int
    col_index: int
    text: Optional[str]

    row_span: int = 1
    col_span: int = 1
    is_header: bool = False

    x0: float = 0.0
    y0: float = 0.0
    x1: float = 0.0
    y1: float = 0.0

    normalized_text: Optional[str] = None
    metadata: Dict[str, Any] = field(default_factory=dict)

    @property
    def bbox(self) -> Dict[str, float]:
        return {
            "x0": self.x0,
            "y0": self.y0,
            "x1": self.x1,
            "y1": self.y1,
        }


@dataclass
class TableRecord:
    table_index: int
    page_start: int
    page_end: int

    title: Optional[str] = None
    caption_text: Optional[str] = None

    headers_json: Optional[List[str]] = None
    rows_json: Optional[List[List[str]]] = None

    normalized_text: Optional[str] = None
    reviewed_summary: Optional[str] = None
    embedding_text: Optional[str] = None

    table_type: str = "data_table"
    pedagogical_role: Optional[str] = None
    importance_level: str = "medium"

    x0: float = 0.0
    y0: float = 0.0
    x1: float = 0.0
    y1: float = 0.0

    source_element_index: Optional[int] = None
    is_active: bool = True
    needs_reembedding: bool = False
    status: str = "detected"

    cells: List[TableCellRecord] = field(default_factory=list)
    metadata: Dict[str, Any] = field(default_factory=dict)

    @property
    def bbox(self) -> Dict[str, float]:
        return {
            "x0": self.x0,
            "y0": self.y0,
            "x1": self.x1,
            "y1": self.y1,
        }


@dataclass
class DocumentExtraction:
    pages: List[PageRecord]
    blocks: List[Block]
    visuals: List[Visual]
    elements: List[ElementRecord]
    tables: List[TableRecord]


# -----------------------------
# Heuristics / regexes
# -----------------------------

CAPTION_RE = re.compile(
    r"^\s*(figure|fig\.?|diagram|chart|map|image|photo|plate|table)\s*[\dA-Za-z\.\-:]*\s+.+$",
    re.IGNORECASE,
)

TABLE_CAPTION_RE = re.compile(
    r"^\s*(table)\s*[\dA-Za-z\.\-:]*\s+.+$",
    re.IGNORECASE,
)

TABLE_HINT_RE = re.compile(r"\b(table|tabular)\b", re.IGNORECASE)
DIAGRAM_HINT_RE = re.compile(r"\b(diagram|flowchart|illustration|graph|plot|map)\b", re.IGNORECASE)

HEADING_NUMBERED_RE = re.compile(r"^\s*\d+(\.\d+)*\s+.+$")
HEADING_SHORT_RE = re.compile(r"^[A-Z][A-Za-z0-9,\-\(\)\/ ]{1,100}$")
ALL_CAPS_HEADING_RE = re.compile(r"^[A-Z0-9\s\-\(\):,]{3,120}$")

OBJECTIVE_RE = re.compile(
    r"^\s*(objective|objectives|learning outcome|learning outcomes)\b",
    re.IGNORECASE,
)
SUMMARY_RE = re.compile(r"^\s*(summary|key points|recap)\b", re.IGNORECASE)
EXERCISE_RE = re.compile(r"^\s*(exercise|activity|practice)\s+\d+(\.\d+)?", re.IGNORECASE)
EXAMPLE_RE = re.compile(r"^\s*(example|worked example)\s+\d+(\.\d+)?", re.IGNORECASE)
QUESTION_RE = re.compile(r"^\s*(\(?[a-zA-Z0-9]+\)|\d+[\.\)])\s+.+$")
NOTE_RE = re.compile(r"^\s*(note|remember|important|key idea)\b", re.IGNORECASE)

BULLET_RE = re.compile(r"^\s*(?:[-•●◦▪‣*]|\d+[\.\)]|[a-zA-Z][\.\)])\s+")
TABLE_SPLIT_RE = re.compile(r"\t+|\s{2,}|\s+\|\s+|\|")


# -----------------------------
# Helpers
# -----------------------------

def _ensure_dir(path: Optional[str]) -> None:
    if path:
        os.makedirs(path, exist_ok=True)


def _normalize_text(text: str) -> str:
    text = (text or "").strip()
    if not text:
        return ""
    lines = [line.strip() for line in text.splitlines() if line.strip()]
    return "\n".join(lines).strip()


def _normalize_space(text: str) -> str:
    return re.sub(r"\s+", " ", (text or "")).strip()


def _extract_text_from_text_block(block: Dict[str, Any]) -> str:
    """
    PyMuPDF dict block -> normalized text.
    """
    lines_out: List[str] = []

    for line in block.get("lines", []):
        spans = line.get("spans", [])
        line_text = "".join(span.get("text", "") for span in spans)
        line_text = line_text.strip()
        if line_text:
            lines_out.append(line_text)

    return _normalize_text("\n".join(lines_out))


def _extract_line_texts_from_text_block(block: Dict[str, Any]) -> List[str]:
    out: List[str] = []
    for line in block.get("lines", []):
        spans = line.get("spans", [])
        line_text = "".join(span.get("text", "") for span in spans).strip()
        if line_text:
            out.append(line_text)
    return out


def _bbox_to_tuple(bbox: List[float]) -> Tuple[float, float, float, float]:
    if not bbox or len(bbox) != 4:
        return 0.0, 0.0, 0.0, 0.0
    return float(bbox[0]), float(bbox[1]), float(bbox[2]), float(bbox[3])


def _looks_like_caption(text: str) -> bool:
    if not text:
        return False
    return bool(CAPTION_RE.match(text.strip()))


def _looks_like_table_caption(text: str) -> bool:
    if not text:
        return False
    return bool(TABLE_CAPTION_RE.match(text.strip()))


def _looks_like_table_text(text: str) -> bool:
    if not text:
        return False

    lines = [ln.strip() for ln in text.splitlines() if ln.strip()]
    if len(lines) < 2:
        return False

    score = 0
    for ln in lines[:8]:
        if "|" in ln:
            score += 2
        elif "\t" in ln:
            score += 2
        elif len(TABLE_SPLIT_RE.split(ln)) >= 3:
            score += 1

    return score >= 2


def _split_table_line(line: str) -> List[str]:
    raw = [part.strip() for part in TABLE_SPLIT_RE.split(line) if part.strip()]
    return raw


def _block_line_density(text: str) -> float:
    lines = [ln for ln in (text or "").splitlines() if ln.strip()]
    if not lines:
        return 0.0
    return len(lines) / max(1.0, len(text) / 80.0)


def _guess_visual_type(caption_text: Optional[str], surrounding_text: Optional[str]) -> str:
    hay = " ".join([caption_text or "", surrounding_text or ""]).strip()

    if not hay:
        return "figure"

    if re.search(r"\b(map)\b", hay, re.IGNORECASE):
        return "map"
    if re.search(r"\b(chart|graph|plot)\b", hay, re.IGNORECASE):
        return "chart"
    if re.search(r"\b(photo|image|photograph)\b", hay, re.IGNORECASE):
        return "photo"
    if re.search(r"\b(table)\b", hay, re.IGNORECASE):
        return "table_image"
    if re.search(r"\b(equation|formula)\b", hay, re.IGNORECASE):
        return "equation_image"
    if re.search(r"\b(diagram|illustration|flowchart)\b", hay, re.IGNORECASE):
        return "diagram"

    return "figure"


def _nearest_caption_for_visual(
    visual_bbox: Tuple[float, float, float, float],
    caption_blocks: List[Block],
    page_height: float,
) -> Optional[Block]:
    """
    Pick the nearest caption candidate above or below the visual on the same page.
    """
    vx0, vy0, vx1, vy1 = visual_bbox
    threshold = max(80.0, page_height * 0.08)

    best: Optional[Tuple[float, Block]] = None

    for block in caption_blocks:
        overlap = min(vx1, block.x1) - max(vx0, block.x0)
        if overlap < 0:
            overlap = 0

        visual_width = max(1.0, vx1 - vx0)
        overlap_ratio = overlap / visual_width

        if overlap_ratio < 0.20:
            continue

        if block.y0 >= vy1:
            dist = block.y0 - vy1
        elif block.y1 <= vy0:
            dist = vy0 - block.y1
        else:
            continue

        if dist > threshold:
            continue

        if best is None or dist < best[0]:
            best = (dist, block)

    return best[1] if best else None


def _nearest_surrounding_text(
    visual_bbox: Tuple[float, float, float, float],
    text_blocks: List[Block],
    max_blocks: int = 3,
) -> str:
    vx0, vy0, vx1, vy1 = visual_bbox

    scored: List[Tuple[float, Block]] = []

    for block in text_blocks:
        bx = (block.x0 + block.x1) / 2
        by = (block.y0 + block.y1) / 2
        vx = (vx0 + vx1) / 2
        vy = (vy0 + vy1) / 2

        dist = ((bx - vx) ** 2 + (by - vy) ** 2) ** 0.5
        scored.append((dist, block))

    scored.sort(key=lambda x: x[0])

    selected = [b.text for _, b in scored[:max_blocks] if b.text]
    return "\n\n".join(selected).strip()


def _render_page(page: fitz.Page, out_path: str, dpi: int = 144) -> None:
    zoom = dpi / 72.0
    matrix = fitz.Matrix(zoom, zoom)
    pix = page.get_pixmap(matrix=matrix, alpha=False)
    pix.save(out_path)


def _render_clip(page: fitz.Page, bbox: Tuple[float, float, float, float], out_path: str, dpi: int = 144) -> None:
    zoom = dpi / 72.0
    matrix = fitz.Matrix(zoom, zoom)
    rect = fitz.Rect(*bbox)
    pix = page.get_pixmap(matrix=matrix, clip=rect, alpha=False)
    pix.save(out_path)


def _is_likely_heading(
    text: str,
    page_width: float,
    x0: float,
    x1: float,
    line_count: int,
    avg_font_size: Optional[float],
    page_text_block_index: int,
) -> Tuple[bool, Optional[int]]:
    text_norm = _normalize_space(text)
    if not text_norm:
        return False, None

    # Too long -> rarely a heading
    if len(text_norm) > 140:
        return False, None

    # Strong numbered heading
    if HEADING_NUMBERED_RE.match(text_norm):
        level = text_norm.split(" ", 1)[0].count(".") + 1
        return True, max(1, min(level, 6))

    # First block and visually compact
    if (
        page_text_block_index <= 2
        and line_count <= 2
        and avg_font_size is not None
        and avg_font_size >= 13.0
    ):
        return True, 1

    width_ratio = (x1 - x0) / max(1.0, page_width)

    if (
        line_count <= 2
        and width_ratio <= 0.85
        and (
            HEADING_SHORT_RE.match(text_norm)
            or ALL_CAPS_HEADING_RE.match(text_norm)
        )
    ):
        if avg_font_size is not None and avg_font_size >= 12.0:
            return True, 2
        if avg_font_size is None:
            return True, 2

    return False, None


def _classify_text_element_type(text: str, is_heading: bool) -> str:
    t = _normalize_space(text)
    if not t:
        return "paragraph"

    if is_heading:
        if HEADING_NUMBERED_RE.match(t):
            return "subheading"
        return "heading"

    if _looks_like_table_caption(t):
        return "caption"

    if OBJECTIVE_RE.match(t):
        return "note"

    if SUMMARY_RE.match(t):
        return "note"

    if EXERCISE_RE.match(t):
        return "activity"

    if EXAMPLE_RE.match(t):
        return "example"

    if QUESTION_RE.match(t):
        return "question"

    if NOTE_RE.match(t):
        return "note"

    if BULLET_RE.match(t):
        return "list_item"

    if _looks_like_table_text(t):
        return "table"

    return "paragraph"


def _guess_instructional_flags(element_type: str, text: Optional[str]) -> Tuple[bool, bool]:
    et = element_type or "paragraph"
    t = _normalize_space(text or "")

    is_instructional = True
    is_assessment = False

    if et in {"question"}:
        is_assessment = True
    elif et in {"activity"} and EXERCISE_RE.match(t):
        is_assessment = True
    elif "past paper" in t.lower():
        is_assessment = True

    return is_instructional, is_assessment


def _make_normalized_table_text(title: Optional[str], caption: Optional[str], headers: List[str], rows: List[List[str]]) -> str:
    parts: List[str] = []

    if title:
        parts.append(f"Table title: {title}.")
    if caption and caption != title:
        parts.append(f"Caption: {caption}.")

    if headers:
        parts.append("Columns: " + " | ".join(headers) + ".")

    for i, row in enumerate(rows, start=1):
        if row:
            parts.append(f"Row {i}: " + " | ".join(row) + ".")

    return "\n".join(parts).strip()


def _table_type_from_content(caption_text: Optional[str], headers: List[str], rows: List[List[str]]) -> str:
    hay = " ".join([caption_text or "", " ".join(headers)]).lower()

    if "marking" in hay or "score" in hay or "grade" in hay:
        return "marking_scheme"
    if "schedule" in hay or "timetable" in hay:
        return "schedule"
    if "compare" in hay or "comparison" in hay:
        return "comparison_table"
    if "formula" in hay:
        return "formula_table"

    return "data_table"


def _build_table_from_text_block(
    page_num: int,
    table_index: int,
    block: Block,
    caption_block: Optional[Block],
    source_element_index: Optional[int],
) -> Optional[TableRecord]:
    lines = [ln.strip() for ln in block.text.splitlines() if ln.strip()]
    if len(lines) < 2:
        return None

    parsed_rows: List[List[str]] = []
    for ln in lines:
        parts = _split_table_line(ln)
        if len(parts) >= 2:
            parsed_rows.append(parts)

    if len(parsed_rows) < 2:
        return None

    max_cols = max(len(r) for r in parsed_rows)
    if max_cols < 2:
        return None

    normalized_rows = []
    for row in parsed_rows:
        padded = row + [""] * (max_cols - len(row))
        normalized_rows.append(padded)

    headers = normalized_rows[0]
    body_rows = normalized_rows[1:]

    cells: List[TableCellRecord] = []
    for r_idx, row in enumerate(normalized_rows):
        for c_idx, value in enumerate(row):
            cells.append(
                TableCellRecord(
                    row_index=r_idx,
                    col_index=c_idx,
                    text=value,
                    normalized_text=_normalize_space(value),
                    is_header=(r_idx == 0),
                    x0=block.x0,
                    y0=block.y0,
                    x1=block.x1,
                    y1=block.y1,
                    metadata={},
                )
            )

    caption_text = caption_block.text if caption_block else None
    title = caption_text or "Table"

    normalized_text = _make_normalized_table_text(title, caption_text, headers, body_rows)
    table_type = _table_type_from_content(caption_text, headers, body_rows)

    return TableRecord(
        table_index=table_index,
        page_start=page_num,
        page_end=page_num,
        title=title,
        caption_text=caption_text,
        headers_json=headers,
        rows_json=body_rows,
        normalized_text=normalized_text,
        reviewed_summary=None,
        embedding_text=normalized_text,
        table_type=table_type,
        pedagogical_role="reference",
        importance_level="high",
        x0=block.x0,
        y0=block.y0,
        x1=block.x1,
        y1=block.y1,
        source_element_index=source_element_index,
        is_active=True,
        needs_reembedding=False,
        status="detected",
        cells=cells,
        metadata={
            "source": "text_block_table_heuristic",
            "caption_text": caption_text,
        },
    )


# -----------------------------
# Main extraction
# -----------------------------

def extract_document(
    pdf_path: str,
    render_page_dir: Optional[str] = None,
    render_visual_dir: Optional[str] = None,
    render_pages: bool = False,
    render_visuals: bool = False,
    dpi: int = 144,
) -> DocumentExtraction:
    """
    Structured extraction pass:
    - pages
    - text blocks with coordinates
    - visuals
    - structured elements
    - table records + cells
    - optional page/visual rendering
    """
    _ensure_dir(render_page_dir if render_pages else None)
    _ensure_dir(render_visual_dir if render_visuals else None)

    doc = fitz.open(pdf_path)

    pages: List[PageRecord] = []
    blocks: List[Block] = []
    visuals: List[Visual] = []
    elements: List[ElementRecord] = []
    tables: List[TableRecord] = []

    global_reading_order = 0
    global_element_index = 0

    current_heading_stack: List[Tuple[int, str, int]] = []  # (level, text, element_index)

    for p in range(len(doc)):
        page = doc[p]
        page_num = p + 1
        page_width = int(page.rect.width)
        page_height = int(page.rect.height)
        page_rotation = int(page.rotation)

        page_render_path: Optional[str] = None
        if render_pages and render_page_dir:
            page_render_path = os.path.join(render_page_dir, f"page_{page_num:04d}.png")
            _render_page(page, page_render_path, dpi=dpi)

        text_dict = page.get_text("dict", sort=True)
        raw_blocks = text_dict.get("blocks", [])

        page_text_blocks: List[Block] = []
        page_caption_blocks: List[Block] = []
        page_table_blocks: List[Block] = []
        page_visuals: List[Visual] = []

        visual_index = 0
        table_index = 0
        page_text_block_index = 0
        all_page_text: List[str] = []

        has_images = False
        has_tables = False
        has_diagrams = False
        has_equations = False

        for block_no, raw_block in enumerate(raw_blocks):
            block_type_num = raw_block.get("type", -1)
            bbox = raw_block.get("bbox", [0, 0, 0, 0])
            x0, y0, x1, y1 = _bbox_to_tuple(bbox)

            # Text block
            if block_type_num == 0:
                text = _extract_text_from_text_block(raw_block)
                if not text:
                    continue

                line_texts = _extract_line_texts_from_text_block(raw_block)
                line_count = len(line_texts)

                font_sizes: List[float] = []
                for line in raw_block.get("lines", []):
                    for span in line.get("spans", []):
                        size = span.get("size")
                        if isinstance(size, (int, float)):
                            font_sizes.append(float(size))
                avg_font_size = sum(font_sizes) / len(font_sizes) if font_sizes else None

                is_caption = _looks_like_caption(text)
                is_table_text = _looks_like_table_text(text)

                if TABLE_HINT_RE.search(text) or is_table_text:
                    has_tables = True
                if DIAGRAM_HINT_RE.search(text):
                    has_diagrams = True
                if re.search(r"\b(equation|formula)\b", text, re.IGNORECASE):
                    has_equations = True

                block_kind = "text"
                if is_caption:
                    block_kind = "caption_candidate"
                elif is_table_text:
                    block_kind = "table_candidate"

                blk = Block(
                    page_num=page_num,
                    text=text,
                    x0=x0,
                    y0=y0,
                    x1=x1,
                    y1=y1,
                    block_no=block_no,
                    block_type=block_kind,
                    reading_order=global_reading_order,
                    metadata={
                        "raw_block_type": block_type_num,
                        "line_count": line_count,
                        "avg_font_size": avg_font_size,
                    },
                )

                global_reading_order += 1
                blocks.append(blk)
                page_text_blocks.append(blk)
                all_page_text.append(text)

                if is_caption:
                    page_caption_blocks.append(blk)
                if is_table_text:
                    page_table_blocks.append(blk)

                # Create element
                is_heading, heading_level = _is_likely_heading(
                    text=text,
                    page_width=page.rect.width,
                    x0=x0,
                    x1=x1,
                    line_count=line_count,
                    avg_font_size=avg_font_size,
                    page_text_block_index=page_text_block_index,
                )
                page_text_block_index += 1

                element_type = _classify_text_element_type(text, is_heading=is_heading)
                is_instructional, is_assessment = _guess_instructional_flags(element_type, text)

                title = _normalize_space(text) if element_type in {"heading", "subheading"} else None
                normalized_text = _normalize_space(text)

                parent_element_index: Optional[int] = None
                hierarchy_path: Optional[str] = None

                if is_heading:
                    level = heading_level or 1

                    while current_heading_stack and current_heading_stack[-1][0] >= level:
                        current_heading_stack.pop()

                    parent_element_index = current_heading_stack[-1][2] if current_heading_stack else None
                    if current_heading_stack:
                        parent_titles = [item[1] for item in current_heading_stack]
                        hierarchy_path = " > ".join(parent_titles + [title or normalized_text])
                    else:
                        hierarchy_path = title or normalized_text
                else:
                    if current_heading_stack:
                        parent_element_index = current_heading_stack[-1][2]
                        hierarchy_path = " > ".join([item[1] for item in current_heading_stack])

                element = ElementRecord(
                    element_index=global_element_index,
                    page_number=page_num,
                    element_type=element_type,
                    text=text,
                    title=title,
                    normalized_text=normalized_text,
                    hierarchy_path=hierarchy_path,
                    heading_level=heading_level,
                    x0=x0,
                    y0=y0,
                    x1=x1,
                    y1=y1,
                    reading_order=blk.reading_order,
                    parent_element_index=parent_element_index,
                    is_structural=element_type in {"heading", "subheading", "caption", "table", "figure", "equation"},
                    is_instructional=is_instructional,
                    is_assessment_content=is_assessment,
                    status="detected",
                    metadata={
                        "source_block_no": block_no,
                        "source_block_type": block_kind,
                        "avg_font_size": avg_font_size,
                        "line_count": line_count,
                    },
                )
                elements.append(element)

                if is_heading:
                    current_heading_stack.append((heading_level or 1, title or normalized_text, global_element_index))

                # If it looks like a text table, create a table record
                if is_table_text:
                    nearest_caption = _nearest_caption_for_visual(
                        visual_bbox=(x0, y0, x1, y1),
                        caption_blocks=page_caption_blocks,
                        page_height=page.rect.height,
                    )
                    table = _build_table_from_text_block(
                        page_num=page_num,
                        table_index=table_index,
                        block=blk,
                        caption_block=nearest_caption if nearest_caption and _looks_like_table_caption(nearest_caption.text) else None,
                        source_element_index=global_element_index,
                    )
                    if table:
                        tables.append(table)
                        table_index += 1

                global_element_index += 1

            # Image block
            elif block_type_num == 1:
                has_images = True

                visual_bbox = (x0, y0, x1, y1)

                caption_block = _nearest_caption_for_visual(
                    visual_bbox=visual_bbox,
                    caption_blocks=page_caption_blocks,
                    page_height=page.rect.height,
                )
                caption_text = caption_block.text if caption_block else None

                surrounding_text = _nearest_surrounding_text(
                    visual_bbox=visual_bbox,
                    text_blocks=page_text_blocks,
                    max_blocks=3,
                )

                visual_type = _guess_visual_type(
                    caption_text=caption_text,
                    surrounding_text=surrounding_text,
                )

                if visual_type == "table_image":
                    has_tables = True
                if visual_type in ("diagram", "chart", "map"):
                    has_diagrams = True
                if visual_type == "equation_image":
                    has_equations = True

                visual_storage_path: Optional[str] = None
                if render_visuals and render_visual_dir:
                    visual_storage_path = os.path.join(
                        render_visual_dir,
                        f"page_{page_num:04d}_visual_{visual_index:03d}.png",
                    )
                    try:
                        _render_clip(page, visual_bbox, visual_storage_path, dpi=dpi)
                    except Exception:
                        visual_storage_path = None

                page_visuals.append(
                    Visual(
                        page_num=page_num,
                        visual_index=visual_index,
                        visual_type=visual_type,
                        x0=x0,
                        y0=y0,
                        x1=x1,
                        y1=y1,
                        caption_text=caption_text,
                        title=caption_text,
                        alt_text=None,
                        surrounding_text=surrounding_text or None,
                        storage_path=visual_storage_path,
                        metadata={
                            "raw_block_type": block_type_num,
                            "bbox": {
                                "x0": x0,
                                "y0": y0,
                                "x1": x1,
                                "y1": y1,
                            },
                            "pedagogical_role": (
                                "reference" if visual_type == "table_image"
                                else "core_explanation" if visual_type in {"diagram", "chart", "map"}
                                else None
                            ),
                            "importance_level": (
                                "high" if visual_type in {"diagram", "chart", "map", "table_image"}
                                else "medium"
                            ),
                            "contains_labels": visual_type in {"diagram", "chart", "map"},
                            "contains_text_in_image": visual_type in {"table_image", "equation_image"},
                            "is_decorative": False,
                            "status": "detected",
                        },
                    )
                )

                # Create figure element
                figure_parent = current_heading_stack[-1][2] if current_heading_stack else None
                figure_hierarchy = " > ".join([item[1] for item in current_heading_stack]) if current_heading_stack else None

                elements.append(
                    ElementRecord(
                        element_index=global_element_index,
                        page_number=page_num,
                        element_type="figure" if visual_type != "equation_image" else "equation",
                        text=caption_text or surrounding_text or f"{visual_type} on page {page_num}",
                        title=caption_text or f"{visual_type.title()} on page {page_num}",
                        normalized_text=_normalize_space(caption_text or surrounding_text or ""),
                        hierarchy_path=figure_hierarchy,
                        heading_level=None,
                        x0=x0,
                        y0=y0,
                        x1=x1,
                        y1=y1,
                        reading_order=global_reading_order,
                        parent_element_index=figure_parent,
                        is_structural=True,
                        is_instructional=True,
                        is_assessment_content=False,
                        status="detected",
                        metadata={
                            "visual_index": visual_index,
                            "visual_type": visual_type,
                        },
                    )
                )
                global_element_index += 1
                global_reading_order += 1

                visual_index += 1

            else:
                continue

        pages.append(
            PageRecord(
                page_num=page_num,
                width=page_width,
                height=page_height,
                rotation=page_rotation,
                text_content=_normalize_text("\n\n".join(all_page_text)),
                has_images=has_images,
                has_tables=has_tables,
                has_diagrams=has_diagrams,
                render_path=page_render_path,
                metadata={
                    "has_equations": has_equations,
                    "text_block_count": len(page_text_blocks),
                    "visual_count": len(page_visuals),
                    "table_count_detected": len([t for t in tables if t.page_start == page_num]),
                },
            )
        )

        visuals.extend(page_visuals)

    doc.close()

    return DocumentExtraction(
        pages=pages,
        blocks=blocks,
        visuals=visuals,
        elements=elements,
        tables=tables,
    )


# -----------------------------
# Backward-compatible helper
# -----------------------------

def extract_blocks(pdf_path: str) -> List[Block]:
    """
    Backward-compatible wrapper for existing callers.
    Returns enriched Block objects.
    """
    result = extract_document(pdf_path=pdf_path)
    return result.blocks