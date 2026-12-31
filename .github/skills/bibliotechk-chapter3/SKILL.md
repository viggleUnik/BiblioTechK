---
name: bibliotechk-chapter3
description: Create or update the BiblioTechK Chapter 3 implementation report and its DOCX using verified repository code.
---

# BiblioTechK Chapter 3 authoring workflow

Use this skill when creating or updating **Chapter 3: Realizarea aplicației utilizând tehnologiile web**. Treat the current repository as the only factual source. The chapter is a practical implementation report, not a proposal for features that are absent from the code.

## Repository baseline and source of truth

- Active database schema: `db/db_schema.sql`.
- Active seed: `db/scripts/seed_tables.sql`; database connection/initialization: `db/db.php`.
- `db/library-database.sql` is identified in the project README as a legacy dump, not the active application schema.
- Current application pages are under `public/`; shared PHP helpers are under `includes/`; JavaScript is `public/assets/js/app.js`.
- PDF files are stored outside the public document root in `storage/books/` and `uploads/`, then delivered through `public/pdf.php`.
- Current chapter output: `docs/uml/Capitolul_3_BiblioTechK.docx`. At the time this skill was written, no `generate_capitolul_3.py` script was present. Check before creating one; when needed, keep the exact script basename and place it with the chapter output, for example `docs/uml/generate_capitolul_3.py`.

The active schema has these ten tables: `roles`, `categories`, `authors`, `users`, `books`, `book_authors`, `loans`, `subscriptions`, `favorites`, and `reading_history`. Do not substitute invented names such as `schema_mvp.sql` or `seed_mvp.sql`. The existence of `loans` does not prove that a loan-creation or loan-management workflow is implemented.

## Mandatory factual and editorial rules

1. Inspect the relevant PHP, SQL, JavaScript, README, and tests before writing or updating claims. Copy code excerpts directly from their current source files; do not reconstruct code from memory.
2. Mark anything not explicitly confirmed in the repository as **`[NECONFIRMAT ÎN COD]`**. Do not invent pages, routes, tables, APIs, transactions, server rules, screenshot evidence, or automated test results.
3. Keep the chapter prose in Romanian unless the user requests another language. Preserve exact identifiers and paths from the repository.
4. Do not repeat Chapter 1 material:
   - comparisons with OPAC, ALEPH, Primo, DSpace, IEEE, ACM, O'Reilly, Telegram, or Drive;
   - conceptual novelty such as SaaS/subscription monetization, Spotify-style author payments, or WebSockets/chat;
   - why Draw.io was selected;
   - general textbook definitions of relational databases, HTML/CSS/JavaScript, or client-server architecture.
5. Mention a technology only when it is present and relevant to the implementation. The README confirms PHP, SQLite, Bootstrap CDN usage, and Codespaces guidance; do not add Node.js/Express.js or other technologies as part of the application stack unless current code confirms them.
6. Clearly distinguish expected scenario results, manually observed results, and automated test results. Only claim that a test passed if it was actually run.

## Required chapter structure

Keep the chapter practical and follow these sections:

### 3.1. Mediul de dezvoltare și structura proiectului

Explain the actual development/runtime environment and add a table of real files, their roles, and the SQLite tables they access. Cite only files found in the repository. Useful confirmed paths include `public/index.php`, `public/login.php`, `public/register.php`, `public/reader.php`, `public/account.php`, `public/pdf.php`, `public/api/`, `includes/`, `db/db.php`, and `db/db_schema.sql`.

### 3.2. Implementarea bazei de date SQLite

Explain the active schema and initialization using `db/db_schema.sql`, `db/scripts/seed_tables.sql`, and `db/db.php`. Include short, exact code fragments. Describe integrity verification only as performed or documented (for example `PRAGMA integrity_check;` and `PRAGMA foreign_key_check;`); do not say these commands ran unless they did.

### 3.3. Modulul de autentificare și sesiuni

Trace registration and login through the actual routes, `password_hash`, `password_verify`, the shared session helpers, and the `users`/`roles` tables. Verify the precise session and role behavior before describing it.

### 3.4. Modulul Catalog și pagina principală

Follow actual catalog/filter flow across `public/index.php`, `public/api/filter.php`, `includes/books.php`, and `public/assets/js/app.js`. Include only real `JOIN` queries and supported filters; identify the tables actually read.

### 3.5. Pagina unificată Reader

Describe the Favorite and In Progress sections from `public/reader.php`, the data helpers, and the progress endpoint. Explain bounds/normalization only as implemented in the current code; do not claim a calculated percentage or automatic progress saving unless source code confirms it.

### 3.6. Livrarea securizată a fișierelor PDF

Trace the browser-to-`public/pdf.php` flow. Confirm the session check, active subscription check, file existence/type handling, approved roots, and path containment in current PHP code. The current README describes the private roots as `uploads/` and `storage/books/`; do not imply that either is a public static URL.

### 3.7. Pagina de administrare a contului

Describe `public/account.php` tabs for profile/personal data, subscription, and password. Confirm allowed actions, validation, and tables from current code.

### 3.8. Rularea în GitHub Codespaces

Use the repository README command:

```bash
php -S 0.0.0.0:8000 -t public
```

Explain opening/forwarding port 8000 in the Codespaces **Ports** view. Do not require XAMPP. There is no `router.php` in the current repository; do not invent one. Explain only the access controls implemented by PHP, and label any undocumented Codespaces/server behavior `[NECONFIRMAT ÎN COD]`.

### 3.9. Testarea funcțională și limitările curente

Create scenarios **T-01–T-08** with reproducible steps and expected outcomes grounded in code. Use `testing/run.php` and other available checks where relevant, and report actual execution separately from expected results. End with current prototype limitations supported by the repository (for example the README's documented lack of loan-management pages/endpoints); do not present future recommendations as implemented features.

## DOCX and screenshot requirements

Generate or update the document with `python-docx`; do not manually edit only the compiled `.docx`.

- Output: `docs/uml/Capitolul_3_BiblioTechK.docx`.
- Body: Times New Roman, 12 pt, justified, 1.15 line spacing.
- Code excerpts: exact source copied from the repository, Courier New 9 pt, light gray background, followed by a short practical explanation.
- For each requested screenshot, include a visible dotted-border placeholder containing:
  `[ LOC PENTRU CAPTURĂ DE ECRAN — Figura 3.X ]`
  followed by a specific instruction naming the actual page, file, command, or database view to capture, and then a caption:
  `Figura 3.X. Titlu`.
- Do not replace placeholders with fabricated screenshots. Number figures sequentially, keep each placeholder, instruction, and caption together, and include a final list of all required figures.
- Report the approximate page count **without screenshots** only after generating/rendering the document. `python-docx` alone does not know Word's final pagination; describe the count as an estimate and state how it was measured.

## Suggested update and validation loop

1. Inspect the exact files supporting each section; use `db/db_schema.sql`, not the legacy SQL dump.
2. Draft/update the generator and chapter prose together. Avoid oversized code excerpts; validate each copied excerpt against its source.
3. Run the generator from the repository root:

   ```bash
   .venv/bin/python docs/uml/generate_capitolul_3.py
   ```

   If `python-docx` is missing, use the repository's isolated environment and install only that required package there; do not install dependencies globally or add unrelated tooling.
4. Verify the DOCX package and output:

   ```bash
   unzip -tq docs/uml/Capitolul_3_BiblioTechK.docx
   ```

   Reopen it with `python-docx` to check section headings, all eight test scenarios, screenshot placeholders/captions, tables, and code blocks. If a document renderer is available, export to PDF to estimate pages and inspect pagination.
5. Run the narrowest relevant repository test/check (for example `php testing/run.php`, PHP lint on changed PHP files, and `PRAGMA` checks against a safe/test database). Do not run destructive schema/database operations against the user's live `db/database.sqlite`.
6. Search the final chapter for unsupported paths or features (especially `router.php`, made-up schema/seed files, unimplemented loan operations, and unconfirmed server rules). Fix claims or mark them `[NECONFIRMAT ÎN COD]`.

## Final handoff

Provide links to the generator and DOCX, summarize the sections and code-backed sources included, state which checks actually ran, give the estimated page count without screenshots, and list every figure placeholder the user needs to capture.
