# Capitolul 2. Modelarea aplicației folosind diagramele UML

## 2.1. Scopul și abordarea modelării

Acest capitol modelează aplicația BiblioTechK pe baza codului PHP și a schemei SQLite existente în repository. Scopul este să explice funcțiile implementate, colaborarea dintre rute și funcțiile comune, structura datelor și configurația tehnică observabilă, nu să propună un sistem bibliotecar mai larg decât aplicația curentă.

Au fost folosite opt perspective UML: cazuri de utilizare, activități, secvențe, colaborări, clase, stări, componente și desfășurare. Fiecare figură este păstrată într-un fișier draw.io individual, grupat în subfolder după tip. Etichetele din diagrame sunt în limba engleză; comentariile tehnice sunt în română. Lista completă a ID-urilor și surselor se găsește în [INDEX_DIAGRAME.md](./INDEX_DIAGRAME.md).

## 2.2. Baza factuală și convenții de interpretare

Schema [db/db_schema.sql](../../db/db_schema.sql) definește zece tabele: `roles`, `categories`, `authors`, `users`, `books`, `book_authors`, `loans`, `subscriptions`, `favorites` și `reading_history`. Relațiile și cardinalitățile din modelele de clase sunt deduse din cheile primare și străine efectiv declarate.

Codul PHP este predominant procedural. Funcțiile precum `btk_fetch_books()` și `btk_access()` sunt funcții, nu metode ale unor clase PHP. Prin urmare, diagramele de clase care reprezintă tabele sunt modele conceptuale ale entităților persistente; diagrama serviciilor marchează explicit clasele/modulele conceptuale care nu există ca declarații `class` în cod.

Eticheta `[NECONFIRMAT ÎN COD]` delimitează elemente pe care repository-ul nu le confirmă explicit. În particular, topologia de hosting, sistemul de operare, serverul HTTP, containerele și rețeaua nu sunt deduse din simpla existență a rutelor PHP. În mod similar, tabela `loans` există și este numărată în dashboard, dar rutele inspectate nu confirmă un flux de creare sau administrare a împrumuturilor.

Diagramele de componente folosesc componente denumite prin substantive și dependențe între componente. Interfețele cu prefixul `I` și relațiile de realizare sunt contracte UML conceptuale `[NECONFIRMAT ÎN COD]`; codul PHP inspectat este procedural și nu declară aceste interfețe. În diagrama de desfășurare, asocierea conectează numai nodurile; fișierele PHP, baza SQLite și directoarele PDF sunt artefacte plasate în noduri. Nu este adăugat un periferic `«device»`, deoarece niciunul nu este confirmat de repository.

## 2.3. Diagrame de cazuri de utilizare

### Figura 2.1. Consultarea și filtrarea catalogului — UC-01

Figura surprinde navigarea catalogului de către vizitator sau membrul autentificat, căutarea după titlu/autor și categorie, consultarea detaliilor și solicitarea deschiderii în reader. Sursa este `public/index.php`; filtrarea asincronă trece prin `public/api/filter.php` și funcțiile din `includes/books.php`. Datele provin din `books`, `categories`, `authors` și `book_authors`; starea favoritei este asociată doar sesiunii autentificate, prin `favorites`.

### Figura 2.2. Crearea unui cont — UC-02

Vizitatorul completează datele contului, iar aplicația verifică CSRF, formatul câmpurilor, rolul permis și confirmarea parolei. `public/register.php` citește `roles`, inserează `users` cu hash al parolei într-o tranzacție, apoi stabilește sesiunea prin funcțiile comune. Diagrama nu presupune activare prin email sau aprobare administrativă, deoarece acestea nu apar în fluxul inspectat.

### Figura 2.3. Autentificarea — UC-03

Utilizatorul trimite emailul și parola către `public/login.php`. Ruta citește utilizatorul împreună cu numele rolului, verifică hash-ul, regenerează identificatorul sesiunii și redirecționează către destinația internă validată. Persistența consultată este în `users` și `roles`; o autentificare eșuată nu creează o sesiune autentificată.

### Figura 2.4. Adăugarea sau eliminarea unei favorite — UC-04

Membrul autentificat comută starea unei publicații prin interfața JavaScript și endpoint-ul `public/api/add_favorite.php`. Endpoint-ul validează sesiunea și CSRF, verifică existența cărții și inserează sau șterge perechea utilizator–carte din `favorites`. `books`, `categories`, `book_authors` și `authors` sunt utilizate pentru verificarea și afișarea publicației.

### Figura 2.5. Citirea unei publicații PDF — UC-05

Figura separă deschiderea paginii `public/reader.php` de cererea fișierului prin `public/pdf.php`. Pentru livrarea PDF-ului, ruta verifică utilizatorul, existența cărții, accesul printr-un abonament activ și calea privată a fișierului. Tabelele relevante sunt `books` și `subscriptions`, cu metadatele catalogului încărcate prin relațiile de autor și categorie.

### Figura 2.6. Salvarea progresului de lectură — UC-06

Utilizatorul trimite manual ultima pagină citită din reader. Endpoint-ul `public/api/save_progress.php` verifică sesiunea, CSRF, cartea, abonamentul și limitele paginii, apoi inserează sau actualizează `reading_history`. Interfața din `public/assets/js/app.js` afișează răspunsul JSON și repoziționează vizualizatorul PDF după succes.

### Figura 2.7. Gestionarea profilului, parolei și abonamentului — UC-07

Membrul autentificat poate modifica datele personale, schimba parola sau reînnoi abonamentul din `public/account.php`. Unicitatea emailului este verificată înainte de actualizare; schimbarea parolei cere parola curentă; reînnoirea acceptă 30 sau 365 de zile și folosește tranzacția helper-ului. Datele sunt persistate în `users` și `subscriptions`.

### Figura 2.8. Dashboard și publicare PDF — UC-08

Personalul cu rol staff poate consulta statisticile din `public/dashboard.php` și poate publica o carte prin `public/upload.php`. Publicarea validează metadatele, categoria, autorul și PDF-ul, apoi salvează înregistrarea cărții și asocierea autorului într-o tranzacție. Dashboard-ul numără înregistrările `loans`, însă use-case-ul nu atribuie aplicației un proces de creare sau gestionare a împrumuturilor.

## 2.4. Diagrame de activități

### Figura 2.9. Înregistrarea contului — ACT-01

Fluxul pornește de la completarea formularului și trece prin verificarea CSRF și validarea numelui, emailului, telefonului, rolului și parolelor. Numai datele valide ajung la tranzacția care citește `roles` și creează rândul `users`; succesul inițiază sesiunea și redirecționează către catalog. Ramura de validare păstrează formularul și raportează erorile.

### Figura 2.10. Autentificarea utilizatorului — ACT-02

Diagrama arată verificarea CSRF și a câmpurilor, citirea utilizatorului/rolului după email și comparația parolei cu hash-ul din baza de date. Succesul regenerează sesiunea și folosește destinația internă validată; datele invalide păstrează sesiunea neautentificată. Sursa principală este `public/login.php`.

### Figura 2.11. Căutarea și filtrarea catalogului — ACT-03

Utilizatorul modifică textul sau categoria, iar JavaScript trimite o cerere GET către endpoint-ul API. Endpoint-ul respinge alte metode cu HTTP 405, iar `btk_fetch_books()` obține lista și favoritele corespunzătoare utilizatorului curent. Răspunsul JSON reușit actualizează cardurile și numărul rezultatelor; răspunsul nereușit sau eroarea de rețea produce starea de eroare a catalogului.

### Figura 2.12. Deschiderea reader-ului și salvarea progresului — ACT-04

Fluxul include redirecționarea utilizatorului anonim către login, tratarea cărții inexistente și verificarea abonamentului. Dacă membrul solicită activarea, ruta validează CSRF, creează un abonament de 30 de zile și reîncarcă reader-ul; fără abonament, PDF-ul rămâne inaccesibil. Pentru o carte cu PDF, ruta protejată îl livrează; salvarea paginii este opțională și poate produce fie un UPSERT în `reading_history`, fie un răspuns de eroare fără modificarea progresului.

## 2.5. Diagrame de secvență

### Figura 2.13. Înregistrarea și inițierea sesiunii — SEQ-01

Secvența urmărește formularul POST către `register.php`, validarea, citirea rolului și inserarea tranzacțională în SQLite. Sesiunea este stabilită numai după confirmarea salvării. Tabele: `roles` și `users`.

### Figura 2.14. Login cu verificarea parolei — SEQ-02

`login.php` cere utilizatorul și rolul printr-un join, apoi verifică parola cu hash-ul stocat. La potrivire, helper-ul regenerează ID-ul sesiunii; altfel ruta întoarce eroare fără autentificare. Tabele: `users`, `roles`.

### Figura 2.15. Filtrarea catalogului prin API — SEQ-03

Browserul trimite criteriile către `api/filter.php`; endpoint-ul apelează `btk_fetch_books()` și returnează lista normalizată în JSON. Interogarea corelează cartea cu categoria și autorii și atașează favoritele numai când există utilizator în sesiune. Tabele: `books`, `categories`, `book_authors`, `authors`, opțional `favorites`.

### Figura 2.16. Comutarea favoritei — SEQ-04

JavaScript trimite POST JSON și token CSRF către `api/add_favorite.php`. Endpoint-ul cere utilizatorul autentificat, verifică tokenul și cartea, apoi elimină sau adaugă rândul din `favorites`. Răspunsul JSON actualizează controalele din interfață.

### Figura 2.17. Verificarea accesului PDF și servirea fișierului — SEQ-05

Reader-ul încarcă metadatele și starea abonamentului, apoi iframe-ul cere fișierul de la `pdf.php`. Endpoint-ul PDF repetă verificările de acces și validează că fișierul rezolvat se află într-o rădăcină privată permisă. Absența cărții, a abonamentului sau a fișierului determină răspuns HTTP de eroare, nu livrarea PDF-ului.

## 2.6. Diagrame de colaborare

### Figura 2.18. Exemplu concret: căutarea și salvarea favoritei — COL-01

Aceasta este singura diagramă de colaborare la nivel de exemplu. Instanțele concrete sunt subliniate și numite `obiect:Clasa`; ele ilustrează colaborarea dintre utilizator, catalog, endpoint-uri și PDO, nu declară obiecte PHP existente. Fluxul folosește `index.php`, `api/filter.php`, `api/add_favorite.php` și tabelele catalogului/favoritelor. Numele de obiecte/clase conceptuale sunt `[NECONFIRMAT ÎN COD]`.

### Figura 2.19. Specificare: înregistrarea contului — COL-02

Rolurile generice colaborează la validarea formularului, citirea rolului permis, inserarea utilizatorului și stabilirea sesiunii. Tranzacția acoperă scrierea în `users`; rolul provine din `roles`. Elementele corespund codului procedural din `register.php` și helper-elor comune.

### Figura 2.20. Specificare: accesarea și servirea PDF-ului — COL-03

Figura modelează rolurile generice utilizator, reader, rută PDF, bază de date și stocare privată. `reader.php` și `pdf.php` verifică accesul la `subscriptions`, iar `pdf.php` validează calea înainte de streaming. Sunt incluse doar rădăcinile de fișiere confirmate în cod.

### Figura 2.21. Specificare: salvarea progresului — COL-04

UI-ul reader trimite identificatorul cărții, pagina și tokenul CSRF către endpoint-ul de progres. Acesta verifică accesul și limitele paginii înainte de UPSERT-ul din `reading_history`. Figura este la nivel de specificare și folosește roluri generice, nu instanțe nominale.

## 2.7. Diagrame de clase

### Figura 2.22. Modelul unificat al bazei de date SQLite — CLS-01

Figura reunește toate cele zece tabele ale schemei MVP într-o singură imagine: `roles`, `categories`, `authors`, `users`, `books`, `book_authors`, `loans`, `subscriptions`, `favorites` și `reading_history`. Câmpurile PK/FK/UNIQUE și cardinalitățile sunt trasate după `db/db_schema.sql`; DEFAULT-urile au fost omise pentru lizibilitate. Clasele sunt reprezentări UML ale tabelelor, nu clase PHP. Prezența tabelului `loans` în model descrie schema și nu afirmă existența unui flux de împrumut implementat.

### Figura 2.23. Module PHP procedurale și PDO — CLS-05

Diagrama organizează funcțiile din `db/db.php`, `includes/bootstrap.php`, `includes/helpers.php` și `includes/books.php` ca module conceptuale și arată dependențele față de PDO. Repository-ul nu declară aceste module ca clase PHP; reprezentarea ca clase este marcată `[NECONFIRMAT ÎN COD]` la nivel de tip UML, iar numele funcțiilor din compartimente sunt cele reale.

## 2.8. Diagrame de stări

### Figura 2.24. Ciclul sesiunii autentificate — STA-01

Stările conceptuale sunt sesiune anonimă, autentificare încercată, sesiune autentificată și logout. Verificarea parolei stabilește sesiunea doar la succes; logout-ul golește și distruge sesiunea. Stările nu sunt o coloană de stare din baza SQLite.

### Figura 2.25. Evaluarea accesului abonamentului — STA-02

Diagrama separă accesul efectiv de câmpul `status` stocat. `btk_access()` consideră accesul activ dacă status-ul este `active` și `end_date` nu a trecut; după expirare accesul este evaluat inactiv, însă helper-ul nu schimbă status-ul în DB. Activarea și reînnoirea pot crea noi rânduri active.

### Figura 2.26. Evoluția progresului de lectură — STA-03

În lipsa unui rând `reading_history`, reader-ul pornește de la pagina 1; la redeschidere, rândul existent furnizează `last_page`. Salvarea unei pagini valide face UPSERT și actualizează timpul. Validările eșuate nu schimbă progresul stocat.

## 2.9. Diagrame de componente

### Figura 2.27. Pagini PHP și layout comun — CMP-01

Componentele grupează rutele PHP, bootstrap-ul, layout-ul comun, helper-ele și accesul PDO. Rutele includ pagini de catalog, cont, reader și staff; funcțiile comune sunt încărcate prin `includes/bootstrap.php`. Dependențele conectează componente, iar fiecare componentă realizează o interfață UML cu nume de forma `I...`. Interfețele `IPageHandling`, `ISessionContext`, `IRenderedLayout`, `IDataServices` și `ISQLitePersistence` sunt contracte abstracte `[NECONFIRMAT ÎN COD]`, nu declarații existente în PHP.

### Figura 2.28. API JSON și interfața JavaScript — CMP-02

`app.js` apelează endpoint-urile de filtrare, favorite și progres. Endpoint-urile reutilizează helper-ele de sesiune/CSRF și funcțiile de acces la date, iar apoi persistă sau citesc datele prin SQLite. Componentele API realizează `IFilterCatalog`, `IFavoriteToggle` și `IProgressSaving`; `SharedServices` realizează `IRequestValidation`, iar `Persistence` realizează separat `IDataPersistence`. Aceste interfețe sunt abstracții UML `[NECONFIRMAT ÎN COD]`, nu interfețe PHP declarate. Tabelele diferă în funcție de API: catalog, favorite, abonament și progres.

### Figura 2.29. Persistența SQLite și fișierele PDF — CMP-03

Componentele regrupează schema SQLite, modulele de publicare/servire PDF și directoarele de fișiere prin dependențe. `upload.php` folosește `dirname(__DIR__)/uploads`, adică directorul `uploads/` de la rădăcina proiectului, și salvează în `file_path` valoarea relativă `uploads/<nume>`. `pdf.php` rezolvă calea relativ la aceeași rădăcină și permite `uploads/` sau `storage/books/`; căile sunt compatibile în cod. Interfețele `ISchemaLoading`, `IPdfPublishing`, `IPdfDelivery`, `ISQLiteStorage` și `IPrivatePdfFiles` sunt contracte UML conceptuale `[NECONFIRMAT ÎN COD]`, nu declarații PHP.

## 2.10. Diagrama de desfășurare

### Figura 2.30. Aplicația PHP cu SQLite și stocarea PDF — DEP-01

Figura folosește două noduri substantivale (`ClientComputer` și `ApplicationServer`) și o singură asociere între noduri; echipamentele/host-urile reale și rețeaua sunt `[NECONFIRMAT ÎN COD]`. Artefactele PHP, `db/database.sqlite` și directoarele PDF sunt plasate în nodurile corespunzătoare, fără conexiuni tratate ca asocieri între noduri. Nu este reprezentat un periferic `«device»`, deoarece repository-ul nu confirmă unul. Codul confirmă rutele PHP, utilizarea SQLite și directoarele de fișiere. `upload.php` înregistrează calea relativă `uploads/<nume>`, iar `pdf.php` permite `uploads/` sau `storage/books/`; aceste căi sunt compatibile.

## 2.11. Tabel de trasabilitate cod–bază de date–UML

| Tabel SQLite | Rol confirmat de schemă/cod | Fișiere PHP relevante | Figuri UML |
|---|---|---|---|
| `roles` | Rolurile asociate conturilor; rolul este citit la login și înregistrare. | `db/db_schema.sql`, `db/db.php`, `public/login.php`, `public/register.php` | UC-02, UC-03, ACT-01, ACT-02, SEQ-01, SEQ-02, COL-02, CLS-01, CMP-01, STA-01 |
| `categories` | Categorii obligatorii pentru cărți și criteriu de filtrare. | `public/index.php`, `public/api/filter.php`, `includes/books.php`, `public/upload.php` | UC-01, UC-08, ACT-03, SEQ-03, COL-01, CLS-01, CMP-01, CMP-02 |
| `authors` | Date de autor afișate și asociate cărților prin tabela de legătură. | `includes/books.php`, `public/api/filter.php`, `public/upload.php` | UC-01, UC-08, ACT-03, SEQ-03, COL-01, CLS-01, CMP-01, CMP-02 |
| `users` | Conturi, parole hash, profil și cheie pentru datele personale. | `public/register.php`, `public/login.php`, `public/account.php`, `includes/helpers.php` | UC-02, UC-03, UC-07, UC-08, ACT-01, ACT-02, SEQ-01, SEQ-02, COL-02, CLS-01 |
| `books` | Metadate, categorie și cale opțională către fișierul publicației. | `includes/books.php`, `public/index.php`, `public/reader.php`, `public/pdf.php`, `public/upload.php` | UC-01, UC-04, UC-05, UC-06, UC-08, ACT-03, ACT-04, SEQ-03–SEQ-05, COL-01, COL-03, COL-04, CLS-01, CMP-01–CMP-03, DEP-01 |
| `book_authors` | Cheie asociativă între cărți și autori. | `includes/books.php`, `public/upload.php` | UC-01, ACT-03, SEQ-03, COL-01, CLS-01, CMP-01, CMP-02 |
| `loans` | Tabel definit de schemă; dashboard-ul numără rândurile cu `status = active`. Flux de creare/administrare neconfirmat în rutele inspectate. | `db/db_schema.sql`, `public/dashboard.php` | UC-08, CLS-01 |
| `subscriptions` | Perioade și status; verificarea accesului la reader/PDF și operațiile de activare/reînnoire. | `includes/helpers.php`, `public/account.php`, `public/reader.php`, `public/pdf.php`, `public/api/save_progress.php` | UC-05–UC-08, ACT-04, SEQ-05, COL-03, COL-04, CLS-01, CLS-05, STA-02, STA-03, CMP-02, CMP-03 |
| `favorites` | Asociere utilizator–carte, citită în catalog/reader și comutată prin API. | `includes/books.php`, `public/reader.php`, `public/api/add_favorite.php` | UC-01, UC-04, ACT-03, SEQ-03, SEQ-04, COL-01, CLS-01, CLS-05, CMP-02 |
| `reading_history` | Ultima pagină și timestamp pentru perechea utilizator–carte. | `includes/books.php`, `public/reader.php`, `public/api/save_progress.php` | UC-06, ACT-04, COL-04, CLS-01, STA-03, CMP-02 |

## 2.12. Concluzii

Modelele descriu o aplicație PHP procedurală cu persistență SQLite, catalog filtrabil, conturi cu roluri, favorite, abonamente și progres de lectură. Relațiile principale din schema MVP sunt reflectate în diagramele de clase; rutele/API-urile și verificările relevante sunt urmărite prin diagramele de activitate, secvență și colaborare.

Delimitarea dintre comportament confirmat și ipoteză este esențială pentru interpretare. Nu este modelat un flux de împrumut doar pentru că tabela `loans` există. Clasele din diagramele de date sunt reprezentări conceptuale ale tabelelor, iar interfețele componentelor și nodurile de deployment sunt abstracții logice, nu declarații PHP sau infrastructură confirmată.

Directorul folosit de `upload.php` și calea relativă consumată de `pdf.php` sunt compatibile în cod: ambele indică `uploads/` la rădăcina proiectului. Detaliile deployment-ului în afara acestor căi și a conexiunii SQLite rămân neconfirmate.
