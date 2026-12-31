from __future__ import annotations

import re
import struct
from pathlib import Path

from docx import Document
from docx.enum.table import WD_CELL_VERTICAL_ALIGNMENT, WD_TABLE_ALIGNMENT
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.shared import Inches, Pt, RGBColor


ROOT = Path(__file__).resolve().parents[2]
SOURCE = ROOT / "docs/uml/CAPITOLUL_2_UML.md"
IMAGE_DIR = ROOT / "docs/uml/images"
OUTPUT = ROOT / "docs/uml/CAPITOLUL_2_UML.docx"

FIGURE_RE = re.compile(r"^### Figura (2\.\d+)\.\s*(.*?)\s+—\s*([A-Z]+-\d+)\s*$")
INLINE_RE = re.compile(r"(`[^`]+`|\*\*[^*]+\*\*|\*[^*]+\*|\[[^\]]+\]\([^)]+\))")
SEPARATOR_RE = re.compile(r"^\|?[\s:|-]+\|?$")
BLUE = "1F4E79"


def set_run_font(run, name: str = "Times New Roman", size: float = 12) -> None:
    run.font.name = name
    run._element.get_or_add_rPr().get_or_add_rFonts().set(qn("w:eastAsia"), name)
    run.font.size = Pt(size)


def add_inline_text(paragraph, text: str, *, size: float = 12) -> None:
    for token in INLINE_RE.split(text):
        if not token:
            continue
        is_code = token.startswith("`") and token.endswith("`")
        is_bold = token.startswith("**") and token.endswith("**")
        is_italic = token.startswith("*") and token.endswith("*")
        if token.startswith("[") and "](" in token and token.endswith(")"):
            visible_text = token[1 : token.index("](")]
        elif is_code:
            visible_text = token[1:-1]
        elif is_bold:
            visible_text = token[2:-2]
        elif is_italic:
            visible_text = token[1:-1]
        else:
            visible_text = token

        run = paragraph.add_run(visible_text)
        set_run_font(run, "Courier New" if is_code else "Times New Roman", 10 if is_code else size)
        run.bold = is_bold
        run.italic = is_italic


def shade_cell(cell, fill: str) -> None:
    shading = OxmlElement("w:shd")
    shading.set(qn("w:fill"), fill)
    cell._tc.get_or_add_tcPr().append(shading)


def mark_header_row(row) -> None:
    header = OxmlElement("w:tblHeader")
    header.set(qn("w:val"), "true")
    row._tr.get_or_add_trPr().append(header)


def set_cell_text(cell, text: str, *, header: bool = False) -> None:
    cell.vertical_alignment = WD_CELL_VERTICAL_ALIGNMENT.CENTER
    paragraph = cell.paragraphs[0]
    paragraph.alignment = WD_ALIGN_PARAGRAPH.LEFT
    paragraph.paragraph_format.line_spacing = 1.0
    paragraph.paragraph_format.space_after = Pt(2)
    add_inline_text(paragraph, text, size=8 if not header else 8.5)
    if header:
        for run in paragraph.runs:
            run.bold = True
            run.font.color.rgb = RGBColor(255, 255, 255)
        shade_cell(cell, BLUE)


def add_markdown_table(document, rows: list[list[str]]) -> None:
    if not rows:
        return
    column_count = len(rows[0])
    table = document.add_table(rows=1, cols=column_count)
    table.style = "Table Grid"
    table.alignment = WD_TABLE_ALIGNMENT.CENTER
    table.autofit = False

    widths = [0.78, 1.75, 2.55, 1.39]
    for index, cell in enumerate(table.rows[0].cells):
        cell.width = Inches(widths[index] if index < len(widths) else 6.47 / column_count)
        set_cell_text(cell, rows[0][index], header=True)
    mark_header_row(table.rows[0])

    for values in rows[1:]:
        row = table.add_row()
        for index, cell in enumerate(row.cells):
            cell.width = Inches(widths[index] if index < len(widths) else 6.47 / column_count)
            set_cell_text(cell, values[index] if index < len(values) else "")


def parse_table_row(line: str) -> list[str]:
    return [cell.strip() for cell in line.strip().strip("|").split("|")]


def append_figure(document, figure_id: str, caption: str, max_width: float, max_height: float) -> None:
    image_path = IMAGE_DIR / f"{figure_id}.png"
    if not image_path.is_file():
        raise FileNotFoundError(f"Missing rendered diagram: {image_path}")

    with image_path.open("rb") as image_file:
        image_file.seek(16)
        width_px, height_px = struct.unpack(">II", image_file.read(8))
    scale = min(max_width / width_px, max_height / height_px)

    image_paragraph = document.add_paragraph()
    image_paragraph.alignment = WD_ALIGN_PARAGRAPH.CENTER
    image_paragraph.paragraph_format.space_before = Pt(6)
    image_paragraph.paragraph_format.space_after = Pt(2)
    image_paragraph.paragraph_format.keep_with_next = True
    image_paragraph.paragraph_format.keep_together = True
    image_paragraph.add_run().add_picture(
        str(image_path),
        width=Inches(width_px * scale),
        height=Inches(height_px * scale),
    )

    caption_paragraph = document.add_paragraph()
    caption_paragraph.alignment = WD_ALIGN_PARAGRAPH.CENTER
    caption_paragraph.paragraph_format.space_after = Pt(12)
    caption_paragraph.paragraph_format.keep_together = True
    caption_run = caption_paragraph.add_run(caption)
    set_run_font(caption_run, size=10)
    caption_run.italic = True


def add_page_number(paragraph) -> None:
    paragraph.alignment = WD_ALIGN_PARAGRAPH.CENTER
    run = paragraph.add_run()
    set_run_font(run, size=9)
    field = OxmlElement("w:fldSimple")
    field.set(qn("w:instr"), "PAGE")
    run._r.addnext(field)


def configure_document(document) -> tuple[float, float]:
    section = document.sections[0]
    section.page_width = Inches(8.27)
    section.page_height = Inches(11.69)
    section.top_margin = Inches(0.85)
    section.bottom_margin = Inches(0.85)
    section.left_margin = Inches(0.9)
    section.right_margin = Inches(0.9)

    normal = document.styles["Normal"]
    normal.font.name = "Times New Roman"
    normal._element.rPr.rFonts.set(qn("w:eastAsia"), "Times New Roman")
    normal.font.size = Pt(12)
    normal.paragraph_format.alignment = WD_ALIGN_PARAGRAPH.JUSTIFY
    normal.paragraph_format.line_spacing = 1.15
    normal.paragraph_format.space_after = Pt(6)

    for name, size in (("Title", 18), ("Heading 1", 15), ("Heading 2", 13)):
        style = document.styles[name]
        style.font.name = "Times New Roman"
        style._element.rPr.rFonts.set(qn("w:eastAsia"), "Times New Roman")
        style.font.size = Pt(size)
        style.font.bold = True
        style.font.color.rgb = RGBColor.from_string(BLUE)
        style.paragraph_format.space_before = Pt(12)
        style.paragraph_format.space_after = Pt(6)
        style.paragraph_format.keep_with_next = True

    header = section.header.paragraphs[0]
    header.alignment = WD_ALIGN_PARAGRAPH.RIGHT
    header_run = header.add_run("BiblioTechK | Capitolul 2")
    set_run_font(header_run, size=9)
    header_run.font.color.rgb = RGBColor(100, 100, 100)
    add_page_number(section.footer.paragraphs[0])

    usable_width = 8.27 - 0.9 - 0.9
    usable_height = 11.69 - 0.85 - 0.85
    return usable_width, usable_height


def main() -> None:
    lines = SOURCE.read_text(encoding="utf-8").splitlines()
    document = Document()
    usable_width, usable_height = configure_document(document)
    max_image_width = usable_width - 0.12
    max_image_height = min(7.2, usable_height - 1.6)

    current_figure: tuple[str, str] | None = None
    table_lines: list[str] = []
    figure_ids: list[str] = []

    def flush_figure() -> None:
        nonlocal current_figure
        if current_figure is None:
            return
        figure_id, caption = current_figure
        append_figure(document, figure_id, caption, max_image_width, max_image_height)
        current_figure = None

    def flush_table() -> None:
        nonlocal table_lines
        if not table_lines:
            return
        rows = [parse_table_row(line) for line in table_lines]
        rows = [row for row in rows if not SEPARATOR_RE.fullmatch("|" + "|".join(row) + "|")]
        add_markdown_table(document, rows)
        table_lines = []

    for raw_line in lines:
        line = raw_line.strip()
        if not line:
            continue

        figure_match = FIGURE_RE.match(line)
        if figure_match:
            flush_table()
            flush_figure()
            figure_number, figure_title, figure_id = figure_match.groups()
            current_figure = (figure_id, f"Figura {figure_number}. {figure_title}")
            figure_ids.append(figure_id)
            continue

        if line.startswith("|"):
            flush_figure()
            table_lines.append(line)
            continue
        flush_table()

        if line.startswith("#"):
            flush_figure()
            level = len(line) - len(line.lstrip("#"))
            text = line[level:].strip()
            heading_level = 0 if level == 1 else min(level - 1, 2)
            paragraph = document.add_heading(text, level=heading_level)
            if heading_level == 0:
                paragraph.alignment = WD_ALIGN_PARAGRAPH.CENTER
            continue

        bullet = line.startswith("- ") or line.startswith("* ")
        text = line[2:].strip() if bullet else line
        paragraph = document.add_paragraph(style="List Bullet" if bullet else "Normal")
        if current_figure is not None:
            paragraph.paragraph_format.keep_with_next = True
        add_inline_text(paragraph, text)

    flush_table()
    flush_figure()

    if not figure_ids or len(set(figure_ids)) != len(figure_ids):
        raise ValueError("The Markdown must contain at least one uniquely identified diagram figure.")

    document.core_properties.title = "Capitolul 2. Modelarea aplicației folosind diagramele UML"
    document.core_properties.subject = "BiblioTechK — diagrame UML și trasabilitate cod–bază de date"
    document.save(OUTPUT)
    print(f"Created {OUTPUT} with {len(figure_ids)} embedded diagrams.")


if __name__ == "__main__":
    main()
