<?php
/**
 * Permite personalului să valideze și să publice o carte împreună cu PDF-ul.
 * Tabele SQLite: categories, authors, books, book_authors.
 * Dependențe: bootstrap, sesiune staff, PDO, CSRF și directorul uploads/.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$user = btk_require_staff();
$errors = [];
$categories = btk_categories($pdo);
$authors = btk_authors($pdo);

$old = [
    'title' => '',
    'isbn' => '',
    'description' => '',
    'pages' => '240',
    'publication_year' => date('Y'),
    'category_id' => (string) ($categories[0]['id'] ?? ''),
    'language_code' => 'ro',
    'publisher_name' => 'Independent',
    'author_id' => (string) ($authors[0]['id'] ?? ''),
];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    foreach ([
        'title' => 180,
        'isbn' => 20,
        'description' => 2000,
        'pages' => 4,
        'publication_year' => 4,
        'category_id' => 12,
        'language_code' => 6,
        'publisher_name' => 160,
        'author_id' => 12,
    ] as $field => $maxLength) {
        $old[$field] = btk_clip((string) ($_POST[$field] ?? ''), $maxLength);
    }

    $title = btk_clip($old['title'], 180);
    $isbn = strtoupper((string) preg_replace('/\s+/', '', $old['isbn']));
    $description = btk_clip($old['description'], 2000);
    $pages = filter_var($old['pages'], FILTER_VALIDATE_INT);
    $year = filter_var($old['publication_year'], FILTER_VALIDATE_INT);
    $categoryId = (int) $old['category_id'];
    $languageCode = strtolower($old['language_code']);
    $publisherName = btk_clip($old['publisher_name'], 160);
    $authorId = (int) $old['author_id'];
    $storedPath = null;

    if (!btk_verify_csrf()) {
        $errors[] = 'Sesiune invalidă. Reîncarcă pagina și încearcă din nou.';
    }
    if ($title === '' || strlen($title) < 2) {
        $errors[] = 'Titlul este obligatoriu.';
    }
    $isbnDigits = preg_replace('/[^0-9X]/', '', $isbn) ?? '';
    if (!preg_match('/^[0-9X-]{10,20}$/', $isbn) || strlen($isbnDigits) < 10 || strlen($isbnDigits) > 13) {
        $errors[] = 'ISBN-ul trebuie să conțină 10–13 caractere semnificative.';
    }
    if ($description === '') {
        $errors[] = 'Descrierea este obligatorie.';
    }
    if ($pages === false || $pages < 60 || $pages > 900) {
        $errors[] = 'Numărul de pagini trebuie să fie între 60 și 900.';
    }
    if ($year === false || $year < 0 || $year > (int) date('Y')) {
        $errors[] = 'Anul apariției nu este valid.';
    }
    if (!preg_match('/^[a-z]{2,3}(?:-[a-z]{2})?$/', $languageCode)) {
        $errors[] = 'Codul limbii trebuie să aibă 2–3 litere, cu un subcod opțional.';
    }
    if ($publisherName === '') {
        $errors[] = 'Editura este obligatorie.';
    }

    $file = $_FILES['pdf'] ?? null;
    if (!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        $errors[] = 'Încarcă un fișier PDF.';
    } elseif ((int) $file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = (int) $file['error'] === UPLOAD_ERR_INI_SIZE
            ? 'Fișierul depășește limita serverului PHP.'
            : 'Încărcarea fișierului a eșuat.';
    } else {
        // Extensia, MIME-ul și semnătura binară sunt verificate împreună; numele nu este folosit pe disc.
        $original = (string) ($file['name'] ?? '');
        $extension = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        $size = (int) ($file['size'] ?? 0);
        $tmp = (string) ($file['tmp_name'] ?? '');
        $mime = is_file($tmp) ? (new finfo(FILEINFO_MIME_TYPE))->file($tmp) : false;
        $header = '';
        if (is_file($tmp)) {
            $handle = fopen($tmp, 'rb');
            if ($handle !== false) {
                $header = (string) fread($handle, 5);
                fclose($handle);
            }
        }
        if ($extension !== 'pdf' || $mime !== 'application/pdf' || $header !== '%PDF-') {
            $errors[] = 'Sunt acceptate doar fișiere PDF.';
        } elseif ($size < 1 || $size > BTK_MAX_PDF_BYTES) {
            $errors[] = 'Dimensiunea maximă este 8 MB.';
        } elseif (!is_uploaded_file($tmp)) {
            $errors[] = 'Fișierul încărcat nu este valid.';
        }
    }

    if ($errors === []) {
        /**
         * Verifică existența unui ID folosind interogarea pregătită de apelant.
         *
         * @param PDO $pdo Conexiunea SQLite.
         * @param string $sql Interogare parametrizată cu un singur placeholder.
         * @param int $id ID-ul verificat.
         * @return bool true dacă interogarea returnează un rând.
         */
        $exists = static function (PDO $pdo, string $sql, int $id): bool {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$id]);
            return (bool) $stmt->fetchColumn();
        };
        if (!$exists($pdo, 'SELECT 1 FROM categories WHERE id = ?', $categoryId)) {
            $errors[] = 'Categoria selectată nu există.';
        }
        if (!$exists($pdo, 'SELECT 1 FROM authors WHERE id = ?', $authorId)) {
            $errors[] = 'Autorul selectat nu există.';
        }
        $isbnStmt = $pdo->prepare('SELECT 1 FROM books WHERE isbn = ?');
        $isbnStmt->execute([$isbn]);
        if ($isbnStmt->fetchColumn()) {
            $errors[] = 'ISBN-ul există deja în catalog.';
        }
    }

    if ($errors === [] && is_array($file)) {
        $uploadDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
            $errors[] = 'Folderul de încărcare nu poate fi creat.';
        } else {
            $storedName = bin2hex(random_bytes(16)) . '.pdf';
            $absolute = $uploadDir . DIRECTORY_SEPARATOR . $storedName;
            if (!move_uploaded_file((string) $file['tmp_name'], $absolute)) {
                $errors[] = 'Fișierul nu a putut fi salvat.';
            } else {
                $storedPath = 'uploads/' . $storedName;
                try {
                    // Înregistrarea cărții și legătura autorului se confirmă sau se anulează împreună.
                    $pdo->beginTransaction();
                    $insert = $pdo->prepare(
                        'INSERT INTO books (category_id, title, isbn, description, pages, publication_year, language_code, publisher_name, file_path)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                    );
                    $insert->execute([
                        $categoryId,
                        $title,
                        $isbn,
                        $description,
                        $pages,
                        $year,
                        $languageCode,
                        $publisherName,
                        $storedPath,
                    ]);
                    $bookId = (int) $pdo->lastInsertId();
                    $link = $pdo->prepare('INSERT INTO book_authors (author_id, book_id) VALUES (?, ?)');
                    $link->execute([$authorId, $bookId]);
                    $pdo->commit();
                    btk_flash('success', 'Publicația „' . $title . '” a fost adăugată în catalog.');
                    header('Location: upload.php');
                    exit;
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    if (is_file($absolute)) {
                        unlink($absolute);
                    }
                    error_log('BiblioTechK upload: ' . $e->getMessage());
                    $errors[] = 'Publicația nu a fost salvată. Verifică datele și încearcă din nou.';
                }
            }
        }
    }
}

$pageTitle = 'Publicare';
$activeNav = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>
<section class="container py-4">
    <p class="eyebrow">Autor</p>
    <h1 class="h3">Publică un PDF</h1>
    <p class="text-secondary">Fișierul intră în <code>uploads/</code>, iar publicația este salvată folosind coloanele definite în <code>db/db_schema.sql</code>.</p>
    <?php if ($errors !== []): ?>
        <div class="alert alert-danger" role="alert">
            <?php foreach ($errors as $message): ?>
                <div><?= h($message) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <form class="auth-card upload-card" method="post" action="upload.php" enctype="multipart/form-data" data-validate="upload" novalidate>
        <?= btk_csrf_field() ?>
        <div class="row g-3">
            <div class="col-md-8">
                <label class="form-label" for="title">Titlu</label>
                <input class="form-control" id="title" name="title" required maxlength="180" value="<?= h($old['title']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="isbn">ISBN</label>
                <input class="form-control" id="isbn" name="isbn" required maxlength="20" value="<?= h($old['isbn']) ?>" placeholder="978-0-0000-0000-0">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="author_id">Autor</label>
                <select class="form-select" id="author_id" name="author_id" required>
                    <?php foreach ($authors as $author): ?>
                        <?php $authorId = (string) $author['id']; ?>
                        <option value="<?= (int) $author['id'] ?>" <?= $old['author_id'] === $authorId ? 'selected' : '' ?>>
                            <?= h((string) $author['first_name'] . ' ' . (string) $author['last_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="category_id">Categorie</label>
                <select class="form-select" id="category_id" name="category_id" required>
                    <?php foreach ($categories as $category): ?>
                        <?php $id = (string) $category['id']; ?>
                        <option value="<?= (int) $category['id'] ?>" <?= $old['category_id'] === $id ? 'selected' : '' ?>><?= h((string) $category['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="language_code">Cod limbă</label>
                <input class="form-control" id="language_code" name="language_code" required maxlength="6" value="<?= h($old['language_code']) ?>" placeholder="ro">
            </div>
            <div class="col-md-8">
                <label class="form-label" for="publisher_name">Editură</label>
                <input class="form-control" id="publisher_name" name="publisher_name" required maxlength="160" value="<?= h($old['publisher_name']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="pages">Pagini</label>
                <input class="form-control" id="pages" name="pages" type="number" min="60" max="900" required value="<?= h($old['pages']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="publication_year">An</label>
                <input class="form-control" id="publication_year" name="publication_year" type="number" min="0" max="<?= (int) date('Y') ?>" required value="<?= h($old['publication_year']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="pdf">Fișier PDF</label>
                <input class="form-control" id="pdf" name="pdf" type="file" accept="application/pdf,.pdf" required>
            </div>
            <div class="col-12">
                <label class="form-label" for="description">Descriere</label>
                <textarea class="form-control" id="description" name="description" rows="3" maxlength="2000" required><?= h($old['description']) ?></textarea>
            </div>
        </div>
        <p class="form-text">Maxim 8 MB. Numele salvat pe disc este generat aleatoriu.</p>
        <button class="btn btn-copper" type="submit">Publică</button>
        <a class="btn btn-link" href="dashboard.php">Înapoi la dashboard</a>
    </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
