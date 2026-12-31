# LAB_NOTES — BiblioTechK

## 1. Arhitectura pe scurt

Aplicația este o aplicație web în **PHP** cu baza de date **SQLite** într-un singur fișier, `db/database.sqlite`.

- Serverul rulează paginile din `public/`; comanda documentată este `php -S 0.0.0.0:8000 -t public`.
- Implementarea conexiunii PDO SQLite este în [`db/db.php`](/workspaces/BiblioTechK/db/db.php), care folosește `new PDO('sqlite:' . $path)`.
- Conexiunea activează cheile străine (`PRAGMA foreign_keys = ON`) și timeout-ul de blocare (`PRAGMA busy_timeout = 5000`).
- Inițializarea este încercată la prima apelare a `btk_db()`:
  1. deschide `db/database.sqlite`;
  2. aplică schema prin `btk_apply_schema()`;
  3. validează coloanele esențiale prin `btk_validate_schema()`;
  4. seed-uiește datele dacă tabela `roles` este goală.
- Schema reală curentă are **10 tabele**: `roles`, `users`, `categories`, `authors`, `books`, `book_authors`, `loans`, `subscriptions`, `favorites`, `reading_history`.

Fișierul real al schemei este [`db/db_schema.sql`](/workspaces/BiblioTechK/db/db_schema.sql), iar seed-ul real este [`db/scripts/seed_tables.sql`](/workspaces/BiblioTechK/db/scripts/seed_tables.sql). Denumirile cerute în prompt, `schema_mvp.sql` și `seed_mvp.sql`, **nu există în repository** — sunt `[NECONFIRMAT ÎN COD]`, deci nu sunt folosite de aplicația reală.

Referințele către baza de date au fost actualizate după mutarea fișierelor: `includes/bootstrap.php` include acum [`db/db.php`](/workspaces/BiblioTechK/db/db.php); acesta deschide `db/database.sqlite`, aplică `db/db_schema.sql` și folosește `db/scripts/seed_tables.sql` pentru seed. Scriptul [`db/scripts/query_database.sql`](/workspaces/BiblioTechK/db/scripts/query_database.sql) folosește, de asemenea, căile noi.

## 2. Inventar fișiere cheie

### Pagini publice

| Fișier real | Responsabilitate | Funcții/componente importante | Tabele citite/scrise |
|---|---|---|---|
| [`public/index.php`](/workspaces/BiblioTechK/public/index.php) | Catalog public, căutare și filtrare | `btk_categories()`, `btk_fetch_books()`; parametri `q`, `category_id` | Citește `categories`, `books`, `authors`, `book_authors`; citește/opțional `favorites` pentru marcarea favoritelor |
| [`public/login.php`](/workspaces/BiblioTechK/public/login.php) | Formular și procesare autentificare | `password_verify()`, `btk_verify_csrf()`, `btk_establish_session()` | Citește `users` cu JOIN pe `roles` |
| [`public/register.php`](/workspaces/BiblioTechK/public/register.php) | Creare cont și autentificare imediată | `password_hash()`, `btk_establish_session()` | Citește `roles`; scrie `users` într-o tranzacție |
| [`public/reader.php`](/workspaces/BiblioTechK/public/reader.php) | Interfața reader-ului și activarea abonamentului | `btk_require_login()`, `btk_activate_subscription()`, `btk_access()`, `btk_fetch_books()`, `btk_book()` | Citește/scrie `subscriptions`, citește `reading_history`, `books`, `categories`, `authors`, `book_authors`, `favorites` |
| [`public/pdf.php`](/workspaces/BiblioTechK/public/pdf.php) | Livrare controlată a fișierului PDF | verificare directă în fișier; folosește `btk_access()` și `btk_book()` | `subscriptions`, `books`, plus verificarea fișierelor din `uploads/` și `storage/books/` |
| [`public/dashboard.php`](/workspaces/BiblioTechK/public/dashboard.php) | Statistici pentru personal | `btk_require_staff()` | Citește `books`, `users`, `loans`, `subscriptions` |
| [`public/upload.php`](/workspaces/BiblioTechK/public/upload.php) | Publicare carte și încărcare PDF | `btk_require_staff()`, `btk_categories()`, `btk_authors()` | Citește `categories`, `authors`, `books`; scrie `books`, `book_authors`; fișier în `uploads/` |
| [`public/favorites.php`](/workspaces/BiblioTechK/public/favorites.php) | Listă favorite și progres | `btk_require_login()`, `btk_favorites()`, `btk_access()` | Citește `favorites`, `books`, `categories`, `book_authors`, `authors`, `reading_history`; `subscriptions` pentru acces |
| [`public/logout.php`](/workspaces/BiblioTechK/public/logout.php) | Ieșire din sesiune | curăță `$_SESSION`, șterge cookie-ul și face `session_destroy()` | Nu accesează direct tabela SQL |

Nu există în repo un fișier rădăcină real `index.php` sau `login.php`; versiunea de catalog este [`public/index.php`](/workspaces/BiblioTechK/public/index.php), iar autentificarea este [`public/login.php`](/workspaces/BiblioTechK/public/login.php). `[NECONFIRMAT ÎN COD]` pentru alte variante de rute.

### Include-uri

| Fișier | Responsabilitate și funcții reale | Tabele SQL |
|---|---|---|
| [`includes/bootstrap.php`](/workspaces/BiblioTechK/includes/bootstrap.php) | Pornește sesiunea, setează cookie-uri și headere securitate, apoi include conexiunea, helper-ele și catalogul | Indirect toate tabelele prin inițializarea PDO |
| [`db/db.php`](/workspaces/BiblioTechK/db/db.php) | `btk_db()`, `btk_apply_schema()`, `btk_validate_schema()`, `btk_seed_if_empty()` | Toate tabelele; aplică/validează schema și seed-ul |
| [`includes/helpers.php`](/workspaces/BiblioTechK/includes/helpers.php) | `h()`, `btk_clip()`, CSRF, flash, sesiune, roluri, acces JSON și abonament: `btk_csrf_token()`, `btk_verify_csrf()`, `btk_establish_session()`, `btk_require_login()`, `btk_require_staff()`, `btk_access()`, `btk_activate_subscription()` | `subscriptions`; indirect `users`/`roles` prin obiectul sesiunii |
| [`includes/books.php`](/workspaces/BiblioTechK/includes/books.php) | Catalog și relații: `btk_categories()`, `btk_authors()`, `btk_fetch_books()`, `btk_book()`, `btk_favorites()`, `btk_normalize_book()`, `btk_authors_label()`, `btk_book_card()` | `categories`, `authors`, `books`, `book_authors`, `favorites`, `reading_history` |
| [`includes/header.php`](/workspaces/BiblioTechK/includes/header.php) | Layout/nav și `btk_nav_class()` | Nu face interogări SQL |
| [`includes/footer.php`](/workspaces/BiblioTechK/includes/footer.php) | Încheiere HTML/layout | Nicio interogare SQL |

### API-uri

| Endpoint real | Funcții responsabile | Metodă/acces | Tabele |
|---|---|---|---|
| [`api/filter.php`](/workspaces/BiblioTechK/api/filter.php) | `btk_fetch_books()`, `btk_json()` | GET, public | `books`, `categories`, `authors`, `book_authors`, opțional `favorites` |
| [`api/add_favorite.php`](/workspaces/BiblioTechK/api/add_favorite.php) | `btk_require_user_json()`, `btk_require_csrf_json()`, `btk_book()`, `btk_json()` | POST, autentificat + CSRF | Citește/scrie `favorites`; validează cartea în `books` |
| [`api/save_progress.php`](/workspaces/BiblioTechK/api/save_progress.php) | `btk_require_user_json()`, `btk_require_csrf_json()`, `btk_access()`, `btk_book()` | POST, autentificat + CSRF + abonament activ | Citește `subscriptions`, `books`; scrie `reading_history` |

### Schema și seed

- [`db/db_schema.sql`](/workspaces/BiblioTechK/db/db_schema.sql): creează cele 10 tabele și cei 3 indecși exprimați în fișier.
- [`db/scripts/seed_tables.sql`](/workspaces/BiblioTechK/db/scripts/seed_tables.sql): seed pentru roluri, categorii, autori, 4 utilizatori, 6 cărți, asociări, abonamente, împrumuturi, favorite și istoric.
- [`db/scripts/query_database.sql`](/workspaces/BiblioTechK/db/scripts/query_database.sql): comenzi orientative CLI cu căile curente către baza de date, schemă și seed.
- [`db/library-database.sql`](/workspaces/BiblioTechK/db/library-database.sql): dump legacy cu 30 de tabele. **Nu este folosit** de `db/db.php` și nu reprezintă schema MVP.

## 3. Fluxuri end-to-end

### Autentificare

1. `public/register.php` validează datele, verifică rolul selectat în tabela `roles`, generează hash-ul cu `password_hash(..., PASSWORD_DEFAULT)` și inserează în `users`.
2. `public/login.php` caută utilizatorul prin JOIN `users u INNER JOIN roles r ON r.id = u.role_id`.
3. Verificarea parolei se face cu `password_verify($password, $user['password_hash'])`.
4. Succesul este preluat de `btk_establish_session()` din [`includes/helpers.php`](/workspaces/BiblioTechK/includes/helpers.php): se regeneră ID-ul sesiunii și se păstrează în `$_SESSION['user']` câmpurile `id`, `email`, nume și rol.
5. Sesiunea este pornită în `includes/bootstrap.php`, cu cookie `HttpOnly`, `SameSite=Lax` și `Secure` când traficul este HTTPS.
6. `btk_require_login()` protejează paginile personale, iar `btk_require_staff()` permite numai rolurile din `BTK_STAFF_ROLES`: `admin`, `librarian`, `branch_manager`.
7. Seed-ul definește utilizatori demo cu parola `password`, iar verificarea PHP confirmă că hash-ul din seed o validează.

### Catalog

1. `public/index.php` citește categoria și textul căutării, apoi apelează `btk_fetch_books()`.
2. `btk_fetch_books()` face JOIN `books INNER JOIN categories` și LEFT JOIN cu `book_authors` și `authors`, astfel încât să adune autorii.
3. Căutarea filtrează titlul sau autorii; categoria este filtrată când `category_id != 0`.
4. Dacă utilizatorul este autentificat, se face LEFT JOIN opțional cu `favorites f ON f.book_id = b.id AND f.user_id = :user_id`, pentru ca fiecare rezultat să primească `is_favorite`.
5. `api/filter.php` expune același rezultat în JSON prin `btk_json()`.
6. `api/add_favorite.php` alternează între `INSERT` și `DELETE` în tabela `favorites`, după autentificare și verificare CSRF.

### Împrumuturi și abonamente

- `loans` este definit în schema și populat în seed; dashboard-ul afișează numărul de rânduri cu `status = 'active'`.
- **Nu există în repo pagini sau API-uri pentru crearea/închiderea împrumuturilor**. `[NECONFIRMAT ÎN COD]` dacă un împrumut este creat automat de altceva.
- `subscriptions` controlează accesul la reader. `btk_access()` caută `status = 'active'` și `date(end_date) >= date('now')`, ordonând descrescător după `end_date`.
- `btk_activate_subscription()` creează un rând demo cu începutul de azi și finalul peste 30 de zile.
- Activarea se face din `public/reader.php` prin formular POST și răspunde cu tranzacția `beginTransaction()`/`commit()`.
- **Nu există integrare de plată**. `[NECONFIRMAT ÎN COD]` orice procesare reală de facturare sau renovare.

### Reader PDF

1. `public/reader.php` verifică login-ul, apoi `btk_access()` verifică `subscriptions`.
2. Abonamentul este activ doar dacă rândul este `active` și `end_date` nu este depășită.
3. `btk_book()` obține metadatele și `file_path` din `books`.
4. Un PDF se afișează într-un `<iframe>` către `pdf.php?book_id=<id>#page=<lastPage>`.
5. `public/pdf.php` re-verifică sesiunea și abonamentul, apoi validă că `file_path` nu conține `..` și că fișierul real se află sub rădăcina `uploads/` sau `storage/books/`.
6. Dacă validarea reușește, răspunsul este livrat cu `Content-Type: application/pdf`.
7. Progresul este citit din `reading_history` și poate fi salvat prin `api/save_progress.php` cu o cheie compusă `(user_id, book_id)`, folosind `INSERT ... ON CONFLICT ... DO UPDATE`.

Fișierele PDF reale preexistente sunt în [`storage/books/`](/workspaces/BiblioTechK/storage/books/) (`clean-code.pdf`, `ddia.pdf`, `electronics.pdf`, `sql-perf.pdf`, `sys-perf.pdf`), iar cele încărcate prin `public/upload.php` merg în [`uploads/`](/workspaces/BiblioTechK/uploads/).

## 4. Decizii de design și limitări

- Migrarea de la un model vechi cu 30 de tabele la MVP-ul curent cu 10 tabele este confirmată prin existența [`db/library-database.sql`](/workspaces/BiblioTechK/db/library-database.sql) și prin schema reală curentă. Relațiile și entitățile suplimentare vechi nu sunt utilizate de aplicație.
- Schema MVP păstrează limbile și editurile direct în `books`, nu în tabele separate.
- `favorites` și `reading_history` folosesc chei primare compuse.
- Baza folosește chei străine SQLite; operațiile de înregistrare, abonament și upload folosesc tranzacții unde au efect mai multe rânduri/fișiere.
- Parolele noilor conturi sunt hash-uite cu `password_hash/PASSWORD_DEFAULT`; conturile seed au hash bcrypt demonstrativ și se pot autentifica cu parola `password`.
- Publicarea restrictivă de PDF: staff-ul este limitat la rolurile `admin`, `librarian`, `branch_manager`; în formularul Register sunt permise public `member` și `librarian`, deci un utilizator poate auto-alege rolul `librarian`. Aceasta este o limitare importantă de securitate.
- PDF-urile sunt păstrate în afara document root-ului și livrate doar prin `public/pdf.php`, după autentificare și acces activ.
- Upload-ul verifică extensia, MIME-ul, antetul `%PDF-`, dimensiunea maximă de 8 MiB și un nume aleatoriu.
- Baza SQLite și lock-ul sunt în `db/`; schema, seed-ul și comenzile SQL au fost mutate/organizate în `db/` și `db/scripts/`.
- `db/database.sqlite` existent nu compensează schema: codul aplică tot `db/db_schema.sql` prin `btk_apply_schema()`.
- Nu există un runner de teste automat configurat în repo. `[NECONFIRMAT ÎN COD]` dacă există testare externă în deployment.
- SQLite este potrivit pentru laborator și demonstrări locale, dar nu există mecanism confirmat de replicare sau backup automat.
- Bootstrap și fonturile sunt încărcate prin CDN; fără internet, aspectul poate fi incomplet. `[NECONFIRMAT ÎN COD]` impactul în medii offline.

## 5. Întrebări probabile la laborator

**Cum se conectează aplicația la SQLite?**
`btk_db()` creează un obiect `PDO` cu DSN-ul `sqlite:/calea/database.sqlite`, activează cheile străine și apelează inițializarea schemei.

**Care sunt cele 10 tabele?**
`roles`, `users`, `categories`, `authors`, `books`, `book_authors`, `loans`, `subscriptions`, `favorites`, `reading_history`.

**Ce relații many-to-many există?**
`book_authors` leagă `books` de `authors` cu cheie primară compusă `(book_id, author_id)`. `favorites` și `reading_history` folosesc la fel chei compuse pentru utilizator-carte.

**Cum filtrează catalogul?**
`public/index.php` trimite categoria și textul în `btk_fetch_books()`, care folosește JOIN-uri cu `categories`, `book_authors` și `authors`, plus filtre pentru titlu și autor.

**Cum se autentifică un utilizator?**
Se citește hash-ul din `users`, se verifică cu `password_verify()`, iar la succes se regeneră sesiunea și se pune utilizatorul în `$_SESSION['user']`.

**Ce roluri sunt definite?**
Seed-ul definește `admin`, `member` și `librarian`. Codul recunoaște și `branch_manager` în lista staff, deși seed-ul nu creează acest rol implicit.

**Cum se verifică abonamentul?**
`btk_access()` verifică în `subscriptions` un rând `active` pentru utilizator cu `end_date >= date('now')`.

**Unde se salvează progresul de citire?**
În `reading_history`, pe cheie compusă `(user_id, book_id)`, prin upsert în `api/save_progress.php`.

**Cum se protejează PDF-ul?**
Se verifică sesiunea, abonamentul și faptul că `file_path` indică un fișier real inclus strict în `uploads/` sau `storage/books/`; fișierul este servit doar de `public/pdf.php`.

**Se gestionează împrumuturile în interfață?**
Nu. Tabela `loans` este creată și seed-uită, iar dashboard-ul numără cele active, dar nu există formulare sau endpoint-uri reale pentru administrarea lor.

**Ce este dat în schema legacy?**
`db/library-database.sql` conține 30 de tabele și a fost păstrat ca dump vechi, dar schema MVP din `db/db_schema.sql` definește 10 tabele.
