# BiblioTechK

BiblioTechK este o aplicație web de bibliotecă digitală pentru catalogarea publicațiilor și lectura PDF în browser. Proiectul folosește PHP, SQLite și o interfață Bootstrap; nu necesită Apache, MySQL, XAMPP, Composer sau npm pentru rularea aplicației.

## Cuprins

- [Funcționalități](#funcționalități)
- [Tehnologii și cerințe](#tehnologii-și-cerințe)
- [Structura repository-ului](#structura-repository-ului)
- [Pornire locală](#pornire-locală)
- [Baza de date](#baza-de-date)
- [Pagini și API](#pagini-și-api)
- [Autentificare și acces](#autentificare-și-acces)
- [Publicarea unei cărți](#publicarea-unei-cărți)
- [Dezvoltare și verificări](#dezvoltare-și-verificări)
- [Limitări și recomandări pentru producție](#limitări-și-recomandări-pentru-producție)
- [Depanare](#depanare)

## Funcționalități

- Catalog de cărți cu filtrare după categorie și căutare după titlu sau autor.
- Înregistrare, autentificare și sesiuni pentru cititori și personal.
- Salvarea și eliminarea cărților din lista de favorite.
- Reader PDF cu progres de lectură salvat pe utilizator și carte.
- Abonament demonstrativ de 30 de zile, necesar pentru deschiderea PDF-urilor.
- Dashboard pentru personal, cu numărul de cărți, utilizatori, împrumuturi active și abonamente active.
- Formular pentru personal pentru publicarea unei cărți și încărcarea PDF-ului asociat.

## Tehnologii și cerințe

- PHP 8.4 (versiunea folosită de proiect).
- PDO SQLite (`pdo_sqlite`) și extensia `fileinfo` pentru verificarea fișierelor PDF.
- Sesiuni PHP activate.
- Browser modern cu JavaScript activat.
- Conexiune la internet pentru Bootstrap 5.3.3 și fonturile încărcate prin CDN.
- `sqlite3` este opțional; aplicația creează și inițializează baza de date fără utilitarul CLI.
- Node.js este opțional și necesar doar pentru verificarea sintaxei JavaScript.

## Structura repository-ului

```text
.
├── public/                 # Document root și pagini PHP web
│   ├── index.php           # Catalog
│   ├── login.php
│   ├── register.php
│   ├── favorites.php
│   ├── reader.php
│   ├── pdf.php
│   ├── dashboard.php
│   ├── upload.php
│   ├── api -> ../api        # Legătură simbolică pentru rutele API
│   └── assets -> ../assets  # Legătură simbolică pentru CSS și JavaScript
├── api/                    # Endpoint-uri JSON
├── assets/
│   ├── css/app.css
│   └── js/app.js
├── includes/               # Bootstrap, sesiuni, helper-e și interogări catalog
├── db/
│   ├── db_schema.sql       # Schema SQLite folosită de aplicație
│   ├── seed_tables.sql     # Date inițiale demonstrative
│   └── db_management.sql   # Comenzi CLI orientative pentru SQLite
├── uploads/                # PDF-uri încărcate; intenționat în afara public/
├── storage/books/          # PDF-uri importate sau preexistente; tot în afara public/
├── db.php                  # Conexiune și inițializare PDO SQLite
├── database.sqlite         # Baza de date locală, creată la prima pornire dacă lipsește
├── database.lock           # Fișier de blocare creat la rulare
└── library-database.sql    # Dump vechi; nu este folosit de inițializarea curentă
```

Serverul trebuie să folosească `public/` ca document root. API-ul și resursele statice sunt păstrate la rădăcina repository-ului și expuse prin legăturile simbolice `public/api` și `public/assets`. Codul din `includes/` este încărcat de PHP prin căi locale, nu este servit ca pagină publică. Directoarele `uploads/` și `storage/books/` nu sunt expuse prin `public/`; PDF-urile din aceste locații sunt livrate prin `public/pdf.php`, după verificarea accesului.

## Pornire locală

Din rădăcina repository-ului:

```bash
php -v
php -m | grep -Ei '^(PDO|pdo_sqlite|sqlite3|fileinfo)$'
php -S 0.0.0.0:8000 -t public
```

Deschide `http://localhost:8000` sau portul 8000 din GitHub Codespaces. Comanda de pornire este notată și în fișierul [`commands`](./commands).

Dacă lipsesc legăturile simbolice (de exemplu după o copiere manuală a fișierelor), creează-le din rădăcina repository-ului:

```bash
ln -s ../api public/api
ln -s ../assets public/assets
```

Nu crea o legătură `public/uploads`: păstrarea fișierelor încărcate în afara document root-ului permite livrarea lor numai prin endpoint-ul care verifică autentificarea și abonamentul.

## Baza de date

### Inițializare automată

La prima cerere web, [`db.php`](./db.php):

1. Deschide `database.sqlite` din rădăcina repository-ului.
2. Activează cheile străine SQLite și un timeout de așteptare pentru blocări.
3. Aplică [`db/db_schema.sql`](./db/db_schema.sql), care creează tabelele și indecșii lipsă fără a șterge date.
4. Verifică prezența coloanelor esențiale folosite de aplicație.
5. Dacă tabela `roles` este goală, încarcă datele din [`db/seed_tables.sql`](./db/seed_tables.sql).
6. Se asigură că există rolul `librarian`, folosit de formularul de înregistrare și de publicare.

Schema se aplică folosind `CREATE TABLE IF NOT EXISTS` și `CREATE INDEX IF NOT EXISTS`; aceasta nu este o migrare automată a coloanelor unei baze vechi. Dacă o tabelă existentă nu corespunde schemei curente, inițializarea se oprește și eroarea detaliată se scrie în logul PHP. Baza de date nu este ștearsă sau recreată automat.

### Tabele

| Tabel | Scop |
| --- | --- |
| `roles` | Rolurile utilizatorilor. |
| `users` | Conturi, date de autentificare și rol. |
| `categories` | Categoriile din catalog. |
| `authors` | Datele autorilor. |
| `books` | Metadatele cărților, limba, editura și calea PDF opțională. |
| `book_authors` | Relația many-to-many dintre cărți și autori. |
| `loans` | Înregistrările de împrumut; dashboard-ul numără împrumuturile cu status `active`. |
| `subscriptions` | Perioadele de acces la reader. |
| `favorites` | Favorite per pereche utilizator-carte. |
| `reading_history` | Ultima pagină citită per pereche utilizator-carte. |

`favorites` și `reading_history` folosesc chei primare compuse. Câmpurile `language_code` și `publisher_name` sunt stocate direct în `books`; nu există tabele separate pentru limbi sau edituri în schema curentă.

### Inițializare și verificare manuală

Aplicația inițializează baza automat. Dacă vrei să rulezi comenzile manual, din rădăcina repository-ului:

```bash
sqlite3 database.sqlite < db/db_schema.sql
sqlite3 database.sqlite < db/seed_tables.sql
sqlite3 database.sqlite "PRAGMA integrity_check;"
sqlite3 database.sqlite "PRAGMA foreign_key_check;"
```

Seed-ul folosește `INSERT OR IGNORE` și creează conturi demonstrative. Parola tuturor este `password`; acestea sunt doar pentru dezvoltare locală și trebuie schimbate sau eliminate înainte de expunerea aplicației.

Fă o copie de siguranță a `database.sqlite` înainte de modificări manuale ale schemei sau datelor. `library-database.sql` este un dump legacy și nu este folosit de `db.php`.

## Pagini și API

### Pagini web

| URL | Autentificare | Funcție |
| --- | --- | --- |
| `/` sau `/index.php` | Nu | Catalog, căutare și filtrare după categorie. |
| `/register.php` | Nu | Crearea unui cont `member` sau `librarian`. |
| `/login.php` | Nu | Autentificare cu email și parolă. |
| `/logout.php` | Da | Închiderea sesiunii. |
| `/favorites.php` | Da | Favorite și progresul de lectură. |
| `/reader.php` | Da | Catalogul reader-ului, accesul la abonament și progresul cărții selectate. |
| `/pdf.php?book_id=<id>` | Da și abonament activ | Livrarea controlată a PDF-ului. |
| `/dashboard.php` | Personal | Statistici și lista cărților fără PDF. |
| `/upload.php` | Personal | Adăugarea unei cărți și încărcarea PDF-ului. |

### Endpoint-uri JSON

Toate răspunsurile JSON includ câmpul `ok` pentru indicarea rezultatului.

| Metodă și URL | Cerere | Acces și comportament |
| --- | --- | --- |
| `GET /api/filter.php?q=...&category_id=...` | Parametri opționali `q` și `category_id`. | Public; întoarce `count` și lista `books`. |
| `POST /api/add_favorite.php` | JSON: `{"book_id": 1}`. | Necesită sesiune și token CSRF; adaugă sau elimină cartea din favorite. |
| `POST /api/save_progress.php` | JSON: `{"book_id": 1, "last_page": 12}`. | Necesită sesiune, token CSRF și abonament activ; validează pagina față de numărul de pagini al cărții. |

Tokenul CSRF este furnizat în `<meta name="csrf-token">`; operațiile POST îl trimit în antetul `X-CSRF-Token`. Endpoint-urile POST resping alte metode HTTP. Erorile de autentificare, CSRF, validare sau acces sunt raportate cu coduri HTTP și mesaje JSON.

## Autentificare și acces

- Parolele conturilor noi sunt procesate cu `password_hash`; autentificarea folosește `password_verify`.
- La autentificare, ID-ul sesiunii este regenerat. Cookie-ul sesiunii este `HttpOnly`, `SameSite=Lax` și devine `Secure` când aplicația detectează HTTPS.
- Rolurile considerate personal sunt `admin`, `librarian` și `branch_manager`.
- Înregistrarea publică oferă rolurile `member` și `librarian`. Asta permite în prezent autoînregistrarea ca personal; înainte de o lansare publică, restricționează alegerea rolurilor din formularul Register.
- Accesul la reader este acordat de un rând `subscriptions` cu status `active` și o dată `end_date` care nu a trecut.
- Butonul de activare creează un abonament demonstrativ de 30 de zile; nu există integrare de plată.
- Favoritele pot fi păstrate fără abonament; deschiderea PDF-urilor și salvarea progresului necesită abonament activ.

## Publicarea unei cărți

Utilizatorii cu rol de personal pot publica o carte din Dashboard. Formularul:

- validează titlul, ISBN-ul, categoria, autorul, anul, paginile, codul limbii, editura și descrierea;
- acceptă PDF-uri de cel mult 8 MiB și verifică extensia, tipul MIME și antetul `%PDF-`;
- generează un nume aleatoriu pentru fișier și îl salvează în `uploads/`;
- inserează cartea și asocierea cu autorul într-o tranzacție SQLite.

PDF-urile deja importate pot avea `file_path` în `storage/books/`; atât aceste fișiere, cât și cele încărcate prin formular rămân în afara document root-ului.

`upload_max_filesize` și `post_max_size` din PHP trebuie configurate astfel încât încărcările de până la 8 MiB să ajungă la aplicație. La citire, `pdf.php` verifică sesiunea, abonamentul, existența fișierului și faptul că acesta rămâne în `uploads/` sau `storage/books/`.

## Dezvoltare și verificări

Verifică sintaxa PHP:

```bash
find . -path './.git' -prune -o -type f -name '*.php' -print0 | xargs -0 -n1 php -l
```

Verifică sintaxa JavaScript:

```bash
node --check assets/js/app.js
```

Nu este configurat în prezent un runner dedicat pentru teste automate. Pentru verificarea schemei SQLite, folosește comenzile `PRAGMA` din secțiunea [Baza de date](#baza-de-date).

## Limitări și recomandări pentru producție

- Serverul PHP integrat (`php -S`) este destinat dezvoltării, nu servirii producției.
- Păstrează document root-ul la `public/`; nu folosi rădăcina repository-ului ca document root.
- Restricționează rolurile de personal la înregistrare și înlocuiește activarea demonstrativă a abonamentului cu un flux real de autorizare/plată înainte de lansare.
- Bootstrap și fonturile sunt încărcate de la servicii CDN; fără conexiune la internet, stilurile externe și fonturile pot lipsi.
- `loans` este definit și seed-uit în baza de date, dar proiectul nu are încă pagini sau endpoint-uri pentru administrarea împrumuturilor.
- SQLite este o bază locală într-un singur fișier; configurează backup-uri regulate și permisiuni de fișier adecvate.

## Depanare

**Eroare de conexiune la baza de date**

- Confirmă că `pdo_sqlite` este activ în PHP.
- Verifică drepturile de citire/scriere pentru rădăcina repository-ului; aplicația creează `database.sqlite` și `database.lock` acolo.
- Consultă logul PHP pentru mesajul detaliat. Dacă lipsesc coloane, verifică structura bazei față de `db/db_schema.sql`; aplicația nu migrează automat tabele vechi.

**Pagina se încarcă fără stiluri sau cererile API eșuează**

- Pornește serverul cu `-t public`.
- Verifică legăturile `public/assets -> ../assets` și `public/api -> ../api`.
- Confirmă că serverul web permite urmărirea legăturilor simbolice.

**Încărcarea PDF-ului eșuează**

- Verifică extensia PHP `fileinfo`, limita de 8 MiB și setările `upload_max_filesize` / `post_max_size`.
- Confirmă că PHP poate scrie în `uploads/`.

**Conturile demonstrative**

- Conturile create de seed folosesc parola `password`. Creează un cont nou din Register sau schimbă parola demo înainte de orice deployment.
