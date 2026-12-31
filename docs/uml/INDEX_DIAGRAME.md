# Indexul figurilor UML — Capitolul 2

Indexul cuprinde 30 de diagrame draw.io, fiecare într-un fișier separat, grupate în subfoldere după tip. ID-ul diagramei este și numele fișierului/tabului. Indicațiile de cod și tabele descriu elemente confirmate în repository; detaliile care nu apar explicit sunt marcate `[NECONFIRMAT ÎN COD]`.

| ID | Tip | Titlu | Fișier / tab | Tabele SQLite și surse PHP |
|---|---|---|---|---|
| UC-01 | Use-case | Consultarea și filtrarea catalogului | `use_case/UC-01.drawio` / `UC-01` | `books`, `categories`, `authors`, `book_authors`, `favorites`; `public/index.php`, `public/api/filter.php`, `includes/books.php` |
| UC-02 | Use-case | Crearea unui cont | `use_case/UC-02.drawio` / `UC-02` | `roles`, `users`; `public/register.php`, `includes/helpers.php` |
| UC-03 | Use-case | Autentificarea | `use_case/UC-03.drawio` / `UC-03` | `users`, `roles`; `public/login.php`, `includes/helpers.php` |
| UC-04 | Use-case | Adăugarea/eliminarea unei favorite | `use_case/UC-04.drawio` / `UC-04` | `favorites`, `books`, `categories`, `book_authors`, `authors`; `public/api/add_favorite.php`, `public/assets/js/app.js`, `includes/books.php` |
| UC-05 | Use-case | Citirea unei publicații PDF | `use_case/UC-05.drawio` / `UC-05` | `books`, `categories`, `book_authors`, `authors`, `subscriptions`; `public/reader.php`, `public/pdf.php`, `includes/helpers.php`, fișiere PDF din `uploads/` sau `storage/books/` |
| UC-06 | Use-case | Salvarea progresului de lectură | `use_case/UC-06.drawio` / `UC-06` | `reading_history`, `books`, `subscriptions`; `public/api/save_progress.php`, `public/assets/js/app.js`, `includes/helpers.php` |
| UC-07 | Use-case | Gestionarea profilului, parolei și abonamentului | `use_case/UC-07.drawio` / `UC-07` | `users`, `subscriptions`; `public/account.php`, `includes/helpers.php` |
| UC-08 | Use-case | Consultarea dashboard-ului și publicarea unui PDF | `use_case/UC-08.drawio` / `UC-08` | `books`, `users`, `loans`, `subscriptions`, `categories`, `authors`, `book_authors`; `public/dashboard.php`, `public/upload.php`, `includes/helpers.php` |
| ACT-01 | Activitate | Înregistrarea contului | `activities/ACT-01.drawio` / `ACT-01` | `roles`, `users`; `public/register.php`, `includes/helpers.php` |
| ACT-02 | Activitate | Autentificarea utilizatorului | `activities/ACT-02.drawio` / `ACT-02` | `users`, `roles`; `public/login.php`, `includes/helpers.php` |
| ACT-03 | Activitate | Căutarea și filtrarea catalogului | `activities/ACT-03.drawio` / `ACT-03` | `books`, `categories`, `authors`, `book_authors`, `favorites`; `public/index.php`, `public/api/filter.php`, `public/assets/js/app.js`, `includes/books.php` |
| ACT-04 | Activitate | Deschiderea reader-ului și salvarea progresului | `activities/ACT-04.drawio` / `ACT-04` | `books`, `subscriptions`, `reading_history`; `public/reader.php`, `public/pdf.php`, `public/api/save_progress.php`, `public/assets/js/app.js`, `includes/helpers.php` |
| SEQ-01 | Secvență | Înregistrarea și inițierea sesiunii | `sequence/SEQ-01.drawio` / `SEQ-01` | `roles`, `users`; `public/register.php`, `includes/bootstrap.php`, `includes/helpers.php`, `db/db.php` |
| SEQ-02 | Secvență | Login cu verificarea parolei | `sequence/SEQ-02.drawio` / `SEQ-02` | `users`, `roles`; `public/login.php`, `includes/bootstrap.php`, `includes/helpers.php` |
| SEQ-03 | Secvență | Filtrarea catalogului prin API | `sequence/SEQ-03.drawio` / `SEQ-03` | `books`, `categories`, `authors`, `book_authors`, `favorites`; `public/index.php`, `public/api/filter.php`, `public/assets/js/app.js`, `includes/books.php` |
| SEQ-04 | Secvență | Comutarea favoritei | `sequence/SEQ-04.drawio` / `SEQ-04` | `favorites`, `books`; `public/assets/js/app.js`, `public/api/add_favorite.php`, `includes/helpers.php`, `includes/books.php` |
| SEQ-05 | Secvență | Verificarea accesului PDF și servirea fișierului | `sequence/SEQ-05.drawio` / `SEQ-05` | `books`, `categories`, `book_authors`, `authors`, `subscriptions`; `public/reader.php`, `public/pdf.php`, `includes/helpers.php` |
| COL-01 | Colaborare — exemplu | ANA caută o carte și o salvează la favorite | `collaboration/COL-01.drawio` / `COL-01` | `books`, `categories`, `authors`, `book_authors`, `favorites`; `public/index.php`, `public/api/filter.php`, `public/api/add_favorite.php`, `includes/books.php` |
| COL-02 | Colaborare — specificare | Înregistrarea contului | `collaboration/COL-02.drawio` / `COL-02` | `roles`, `users`; `public/register.php`, `includes/helpers.php`, `db/db.php` |
| COL-03 | Colaborare — specificare | Accesarea și servirea PDF-ului | `collaboration/COL-03.drawio` / `COL-03` | `books`, `subscriptions`; `public/reader.php`, `public/pdf.php`, `includes/helpers.php` |
| COL-04 | Colaborare — specificare | Salvarea progresului de lectură | `collaboration/COL-04.drawio` / `COL-04` | `reading_history`, `books`, `subscriptions`; `public/api/save_progress.php`, `public/assets/js/app.js`, `includes/helpers.php` |
| CLS-01 | Clase / model relațional | Modelul complet al bazei de date SQLite | `classes/CLS-01.drawio` / `CLS-01` | Toate cele 10 tabele: `roles`, `categories`, `authors`, `users`, `books`, `book_authors`, `loans`, `subscriptions`, `favorites`, `reading_history`; `db/db_schema.sql` și rutele PHP de autentificare, catalog, cont, upload, reader și API |
| CLS-05 | Clase | Servicii PDO și componente PHP | `classes/CLS-05.drawio` / `CLS-05` | Cele 10 tabele ale MVP, în funcție de serviciu; `db/db.php`, `includes/bootstrap.php`, `includes/helpers.php`, `includes/books.php` |
| STA-01 | Stări | Ciclul sesiunii autentificate | `states/STA-01.drawio` / `STA-01` | `users`, `roles`; `public/login.php`, `public/logout.php`, `includes/helpers.php` |
| STA-02 | Stări | Starea abonamentului | `states/STA-02.drawio` / `STA-02` | `subscriptions`; `public/account.php`, `public/reader.php`, `public/pdf.php`, `includes/helpers.php` |
| STA-03 | Stări | Evoluția progresului pentru o carte | `states/STA-03.drawio` / `STA-03` | `reading_history`, `books`; `public/reader.php`, `public/api/save_progress.php` |
| CMP-01 | Componente | Pagini PHP și layout-ul comun | `components/CMP-01.drawio` / `CMP-01` | `users`, `roles`, `books`, `categories`, `authors`, `book_authors`; `public/*.php`, `includes/bootstrap.php`, `includes/header.php`, `includes/footer.php` |
| CMP-02 | Componente | API JSON și interfața JavaScript | `components/CMP-02.drawio` / `CMP-02` | `books`, `categories`, `authors`, `book_authors`, `favorites`, `reading_history`, `subscriptions`; `public/api/*.php`, `public/assets/js/app.js`, `includes/books.php`, `includes/helpers.php` |
| CMP-03 | Componente | Persistența SQLite și fișierele PDF | `components/CMP-03.drawio` / `CMP-03` | Cele 10 tabele MVP; `db/db.php`, `db/db_schema.sql`, `db/scripts/seed_tables.sql`, `public/upload.php`, `public/pdf.php`, `storage/books/`, `uploads/` |
| DEP-01 | Desfășurare | Desfășurarea logică PHP cu SQLite și stocarea PDF | `deployment/DEP-01.drawio` / `DEP-01` | Cele 10 tabele MVP; `public/`, `includes/`, `db/database.sqlite`, `storage/books/`, `uploads/`; hardware/host/rețea `[NECONFIRMAT ÎN COD]` |

## Convenții și delimitări

- Fiecare fișier `.drawio` conține o singură diagramă/tab, numită după ID.
- COL-01 este nivelul de exemplu și folosește instanțe concrete subliniate (`ana:Utilizator`, `catalog:PaginaCatalog`, `favorit:EndpointFavorite` etc.); sunt instanțe UML ilustrative pentru colaborarea procedurală, nu obiecte PHP instanțiate în repository. COL-02–COL-04 sunt nivel de specificare, cu roluri/clase generice.
- Detaliile care nu sunt explicite în PHP sau în schema SQLite sunt marcate `[NECONFIRMAT ÎN COD]`, nu prezentate ca funcționalitate implementată.
- CLS-01 reunește într-o singură diagramă cele zece tabele SQLite și relațiile lor; câmpurile DEFAULT sunt omise din desen pentru lizibilitate.
- `loans` este definit în schemă și numărat de dashboard, dar fluxuri de creare/administrare a împrumuturilor nu sunt confirmate în rutele inspectate; planul nu le atribuie unui use-case de împrumut.
- Diagramele CMP folosesc interfețe `I...` ca abstracții UML și componente substantivale; interfețele și relațiile lor de realizare sunt `[NECONFIRMAT ÎN COD]` ca declarații PHP.
- DEP-01 conține două noduri logice și o asociere numai între acestea; fișierele PHP, SQLite și directoarele PDF sunt artefacte plasate în noduri. Hardware-ul, host-ul, sistemul de operare, web-serverul și topologia rețelei sunt `[NECONFIRMAT ÎN COD]`. Niciun periferic `«device»` nu este desenat, întrucât repo-ul nu confirmă unul.
