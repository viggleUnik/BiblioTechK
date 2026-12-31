PRAGMA foreign_keys = ON;
BEGIN TRANSACTION;

-- 1. Roluri
INSERT OR IGNORE INTO roles (id, name, description) VALUES
  (1, 'admin', 'Administrator platformă și catalog'),
  (2, 'member', 'Student / cititor cu acces la reader'),
  (3, 'librarian', 'Gestionează catalogul și publică materiale');

-- 2. Categorii tehnice
INSERT OR IGNORE INTO categories (id, name, description) VALUES
  (1, 'Inginerie Software', 'Arhitectură, clean code, design patterns, testare'),
  (2, 'Rețele & Sisteme', 'TCP/IP, sisteme de operare, sisteme distribuite'),
  (3, 'Baze de Date', 'SQL, indexare, tranzacții, modelare relațională'),
  (4, 'Electronică & Hardware', 'Circuite analogice/digitale, microcontrolere'),
  (5, 'Securitate & DevOps', 'CI/CD, containere, hardening, criptografie');

-- 3. Autori
INSERT OR IGNORE INTO authors (id, first_name, last_name, biography) VALUES
  (1, 'Robert C.', 'Martin', 'Autor și inginer software, promotor al clean code.'),
  (2, 'Martin', 'Kleppmann', 'Cercetător și autor pe sisteme distribuite și date.'),
  (3, 'Markus', 'Winand', 'Specialist în performanță SQL și indexare.'),
  (4, 'Paul', 'Horowitz', 'Fizician, coautor The Art of Electronics.'),
  (5, 'Brendan', 'Gregg', 'Inginer de performanță sisteme Linux și observabilitate.'),
  (6, 'Elena', 'Ionescu', 'Coordonator cursuri rețele și arhitecturi cloud.');

-- 4. Utilizatori demonstrativi (parola pentru toți: password; schimbă hash-urile înainte de deployment)
INSERT OR IGNORE INTO users (id, role_id, email, password_hash, first_name, last_name, phone) VALUES
  (1, 1, 'admin@bibliotechk.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Andrei', 'Popescu', '0722000001'),
  (2, 2, 'alex.pop@bibliotechk.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Alex', 'Pop', '0722000002'),
  (3, 2, 'maria.stan@bibliotechk.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Maria', 'Stan', '0722000003'),
  (4, 2, 'radu.dobre@bibliotechk.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Radu', 'Dobre', '0722000004');

-- 5. Cărți tehnice
INSERT OR IGNORE INTO books (
  id, category_id, title, isbn, description, pages, publication_year, language_code, publisher_name, file_path
) VALUES
  (1, 1, 'Clean Code', '978-0132350884', 'Principii practice pentru scrierea codului lizibil și mentenabil.', 464, 2008, 'en', 'Prentice Hall', 'storage/books/clean-code.pdf'),
  (2, 2, 'Designing Data-Intensive Applications', '978-1449373320', 'Replicare, partiționare, consens și fluxuri de date la scară.', 616, 2017, 'en', 'O Reilly', 'storage/books/ddia.pdf'),
  (3, 3, 'SQL Performance Explained', '978-3950307825', 'Ghid aplicat despre indecși B-tree, planuri de execuție și JOIN-uri.', 218, 2012, 'en', 'Self-Published', 'storage/books/sql-perf.pdf'),
  (4, 4, 'The Art of Electronics', '978-0521809269', 'Referință completă pentru circuite analogice, digitale și măsurători.', 1224, 2015, 'en', 'Cambridge University Press', 'storage/books/electronics.pdf'),
  (5, 5, 'Systems Performance', '978-0136820154', 'Analiza CPU, memorie, I/O și rețea în Linux și cloud.', 912, 2020, 'en', 'Addison-Wesley', 'storage/books/sys-perf.pdf'),
  (6, 2, 'Note de curs: Protocoale și Rețele', '978-6060000006', 'Material didactic pentru laboratorul de rețele de calculatoare.', 180, 2025, 'ro', 'Editura Tehnică Locală', NULL);

-- 6. Autori <-> Cărți
INSERT OR IGNORE INTO book_authors (book_id, author_id) VALUES
  (1, 1),
  (2, 2),
  (3, 3),
  (4, 4),
  (5, 5),
  (6, 6),
  (6, 2);

-- 7. Abonamente
INSERT OR IGNORE INTO subscriptions (id, user_id, start_date, end_date, status) VALUES
  (1, 1, date('now', '-30 days'), date('now', '+335 days'), 'active'),
  (2, 2, date('now', '-10 days'), date('now', '+180 days'), 'active'),
  (3, 3, date('now', '-90 days'), date('now', '-5 days'), 'expired'),
  (4, 4, date('now'), date('now', '+30 days'), 'active');

-- 8. Împrumuturi
INSERT OR IGNORE INTO loans (id, user_id, book_id, loan_date, due_date, return_date, status) VALUES
  (1, 2, 1, date('now', '-12 days'), date('now', '+16 days'), NULL, 'active'),
  (2, 2, 3, date('now', '-40 days'), date('now', '-10 days'), date('now', '-12 days'), 'returned'),
  (3, 3, 2, date('now', '-35 days'), date('now', '-5 days'), NULL, 'overdue'),
  (4, 4, 4, date('now', '-3 days'), date('now', '+25 days'), NULL, 'active');

-- 9. Favorite
INSERT OR IGNORE INTO favorites (user_id, book_id, created_at) VALUES
  (2, 1, datetime('now', '-7 days')),
  (2, 2, datetime('now', '-3 days')),
  (3, 5, datetime('now', '-14 days')),
  (4, 4, datetime('now', '-1 days'));

-- 10. Istoric lectură (progres reader)
INSERT OR IGNORE INTO reading_history (user_id, book_id, last_page, updated_at) VALUES
  (2, 1, 128, datetime('now', '-2 hours')),
  (2, 2, 54, datetime('now', '-2 days')),
  (3, 5, 310, datetime('now', '-9 days')),
  (4, 4, 19, datetime('now', '-30 minutes'));

COMMIT;