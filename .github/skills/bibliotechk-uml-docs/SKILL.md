---
name: bibliotechk-uml-docs
description: Update BiblioTechK UML diagrams, Chapter 2 source text, rendered images, and the compiled DOCX.
---

# UML diagrams and Chapter 2 update workflow

Use this guide when a BiblioTechK diagram, its explanatory text, or the compiled Chapter 2 document needs updating. The repository code and SQLite schema are the factual source; do not infer features from diagram labels or old project concepts.

## Current files and source of truth

| Purpose | File or directory |
|---|---|
| Editable diagram sources | `docs/uml/{use_case,activities,sequence,collaboration,classes,states,components,deployment}/` |
| Diagram inventory and code/source mapping | `docs/uml/INDEX_DIAGRAME.md` |
| Chapter text, figure descriptions, traceability table, conclusions | `docs/uml/CAPITOLUL_2_UML.md` |
| Rendered diagram PNGs (generated) | `docs/uml/images/<ID>.png` |
| DOCX generator (generated document is not edited by hand) | `docs/uml/generate_capitolul_2_docx.py` |
| Compiled Chapter 2 | `docs/uml/CAPITOLUL_2_UML.docx` |

The diagram labels are in English. The explanatory chapter text is in Romanian, matching the Markdown source. Keep that distinction unless the requested deliverable explicitly changes language.

Current inventory: 30 diagrams — UC-01–UC-08, ACT-01–ACT-04, SEQ-01–SEQ-05, COL-01–COL-04, CLS-01 and CLS-05, STA-01–STA-03, CMP-01–CMP-03, and DEP-01. The class diagrams include the consolidated database model in CLS-01; do not recreate the former individual database diagrams unless requested. Collaboration convention: COL-01 is the example-level diagram with underlined illustrative instances; COL-02–COL-04 are generic specification-level diagrams.

## Update procedure

1. **Verify the implementation first.** Inspect the relevant PHP routes/helpers, actual storage paths, and `db/db_schema.sql`. Describe only confirmed behavior and tables. Use `[UNCONFIRMED IN CODE]` in English diagram content (and `[NECONFIRMAT ÎN COD]` in the Romanian chapter) for claims the repository does not establish.
2. **Update the editable `.drawio` source.** Keep one `<diagram>` page per file, the existing blue title bar, and a structured technical note. Use bold section labels such as **Purpose**, **Actor/elements**, **Sources**, **Tables**, and, when needed, **Flow/constraints**. Keep file paths, table names, and function names exact. Avoid overlaps and keep connector references valid.
3. **Synchronize the chapter and inventory.** Update the corresponding figure heading/description in `CAPITOLUL_2_UML.md`, its traceability table when sources or tables change, and the entry in `INDEX_DIAGRAME.md`. If adding/removing diagrams, ensure the Markdown figure heading ends with its unique diagram ID, for example `### Figura 2.31. ... — UC-09`.
4. **Validate the draw.io XML.** From the repository root, parse all source files:

   ```bash
   .venv/bin/python -c "from pathlib import Path; import xml.etree.ElementTree as ET; files=sorted(Path('docs/uml').rglob('*.drawio')); [ET.parse(p) for p in files]; print(f'{len(files)} draw.io files: XML OK')"
   ```

5. **Render PNGs.** The previously validated headless renderer was draw.io Desktop 33.0.9 at `/tmp/drawio-root/opt/drawio/drawio`; `/tmp` is temporary, so verify that path before relying on it. If it is absent, obtain the official draw.io Desktop build and its headless/Xvfb dependencies; do not add the renderer binary to the repository. With the renderer available:

   ```bash
   mkdir -p docs/uml/images
   find docs/uml -mindepth 2 -maxdepth 2 -type f -name '*.drawio' -print0 |
     xargs -0 xvfb-run -a /tmp/drawio-root/opt/drawio/drawio \
       --no-sandbox --disable-gpu --export --format png --scale 2 --size page \
       --output docs/uml/images
   ```

   The export uses the diagram ID as the PNG basename. If an ID is removed or renamed, remove only its now-orphaned PNG from `docs/uml/images`; the exporter does not clean stale images automatically.

6. **Regenerate the DOCX** after changing the Markdown or PNGs:

   ```bash
   .venv/bin/python docs/uml/generate_capitolul_2_docx.py
   ```

   The script reads the Markdown and the `images/<ID>.png` files, inserts each image at its matching figure, builds the traceability table, and writes `CAPITOLUL_2_UML.docx`. It validates unique figure IDs and fails if a referenced PNG is missing. For a different Python environment, ensure `python-docx` is installed in that environment.

7. **Verify the deliverables.**

   ```bash
   unzip -tq docs/uml/CAPITOLUL_2_UML.docx
   unzip -Z1 docs/uml/CAPITOLUL_2_UML.docx | grep -c '^word/media/'
   find docs/uml/images -maxdepth 1 -type f -name '*.png' | wc -l
   ```

   Confirm the DOCX media count matches the number of figure headings, inspect representative PNGs (especially the widest/tallest diagrams), and open the DOCX once to check page breaks, image legibility, captions, and the multi-page table.

## Formatting and safety reminders

- The DOCX generator applies A4 pages, Times New Roman 12 pt body text, justified alignment, 1.15 line spacing, centered figure images/captions, and a styled traceability table.
- Regenerate the DOCX; do not edit the generated DOCX as the source of truth.
- Do not add claims about ERP functionality, unimplemented loan workflows, hosting infrastructure, or undeclared PHP classes/interfaces. Distinguish database schema from implemented behavior.
- Do not commit temporary renderer files, `/tmp` outputs, or the virtual environment.
