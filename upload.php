<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$user = btk_require_staff();
$errors = [];
$categories = btk_categories($pdo);
$languages = btk_languages($pdo);
$publishers = btk_publishers($pdo);
$authors = btk_authors($pdo);

$old = [
    'title' => '',
    'isbn' => '',
    'description' => BTK_BOOK_FORMATS[1],
    'pages' => '240',
    'publication_year' => '2024',
    'category_id' => (string) ($categories[0]['id'] ?? ''),
    'language_id' => (string) ($languages[0]['id'] ?? ''),
    'publisher_id' => (string) ($publishers[0]['id'] ?? ''),
    'author_id' => (string) ($authors[0]['id'] ?? ''),
];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    foreach (['title', 'isbn', 'description', 'pages', 'publication_year', 'category_id', 'language_id', 'publisher_id', 'author_id'] as $field) {
        $old[$field] = btk_clip((string) ($_POST[$field] ?? ''), 200);
    }

    $title = btk_clip($old['title'], 180);
    $isbn = strtoupper((string) preg_replace('/\s+/', '', $old['isbn']));
    $format = $old['description'];
    $pages = filter_var($old['pages'], FILTER_VALIDATE_INT);
    $year = filter_var($old['publication_year'], FILTER_VALIDATE_INT);
    $categoryId = (int) $old['category_id'];
    $languageId = (int) $old['language_id'];
    $publisherId = (int) $old['publisher_id'];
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
    if (!in_array($format, BTK_BOOK_FORMATS, true)) {
        $errors[] = 'Formatul trebuie să fie una dintre valorile acceptate de catalog.';
    }
    if ($pages === false || $pages < 60 || $pages > 900) {
        $errors[] = 'Numărul de pagini trebuie să fie între 60 și 900.';
    }
    if ($year === false || $year < 1950 || $year > 2025) {
        $errors[] = 'Anul apariției trebuie să fie între 1950 și 2025.';
    }

    $file = $_FILES['pdf'] ?? null;
    if (!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        $errors[] = 'Încarcă un fișier PDF.';
    } elseif ((int) $file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = (int) $file['error'] === UPLOAD_ERR_INI_SIZE
            ? 'Fișierul depășește limita serverului PHP.'
            : 'Încărcarea fișierului a eșuat.';
    } else {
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
        $exists = static function (PDO $pdo, string $sql, int $id): bool {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$id]);
            return (bool) $stmt->fetchColumn();
        };
        if (!$exists($pdo, 'SELECT 1 FROM categories WHERE id = ?', $categoryId)) {
            $errors[] = 'Categoria selectată nu există.';
        }
        if (!$exists($pdo, 'SELECT 1 FROM languages WHERE id = ?', $languageId)) {
            $errors[] = 'Limba selectată nu există.';
        }
        if (!$exists($pdo, 'SELECT 1 FROM publishers WHERE id = ?', $publisherId)) {
            $errors[] = 'Editura selectată nu există.';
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
        $uploadDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads';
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
                    $pdo->beginTransaction();
                    $insert = $pdo->prepare(
                        'INSERT INTO books (category_id, description, isbn, language_id, pages, publication_year, publisher_id, title, pdf_path)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                    );
                    $insert->execute([
                        $categoryId,
                        $format,
                        $isbn,
                        $languageId,
                        $pages,
                        $year,
                        $publisherId,
                        $title,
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
                    $errors[] = 'Publicația nu a fost salvată. Verifică ISBN-ul, paginile (60–900) și anul (1950–2025).';
                }
            }
        }
    }
}

$pageTitle = 'Publicare';
$activeNav = 'dashboard';
require __DIR__ . '/includes/header.php';
?>
<section class="container py-4">
    <p class="eyebrow">Autor</p>
    <h1 class="h3">Publică un PDF</h1>
    <p class="text-secondary">Fișierul intră în <code>uploads/</code>, iar rândul din <code>books</code> primește toate coloanele obligatorii, inclusiv <code>pdf_path</code>. Câmpul <code>description</code> păstrează formatul tipărit impus de schema existentă.</p>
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
                <label class="form-label" for="language_id">Limbă</label>
                <select class="form-select" id="language_id" name="language_id" required>
                    <?php foreach ($languages as $language): ?>
                        <?php $id = (string) $language['id']; ?>
                        <option value="<?= (int) $language['id'] ?>" <?= $old['language_id'] === $id ? 'selected' : '' ?>><?= h((string) $language['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="publisher_id">Editură</label>
                <select class="form-select" id="publisher_id" name="publisher_id" required>
                    <?php foreach ($publishers as $publisher): ?>
                        <?php $id = (string) $publisher['id']; ?>
                        <option value="<?= (int) $publisher['id'] ?>" <?= $old['publisher_id'] === $id ? 'selected' : '' ?>><?= h((string) $publisher['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="description">Format</label>
                <select class="form-select" id="description" name="description" required>
                    <?php foreach (BTK_BOOK_FORMATS as $format): ?>
                        <option value="<?= h($format) ?>" <?= $old['description'] === $format ? 'selected' : '' ?>><?= h($format) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="pages">Pagini</label>
                <input class="form-control" id="pages" name="pages" type="number" min="60" max="900" required value="<?= h($old['pages']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="publication_year">An</label>
                <input class="form-control" id="publication_year" name="publication_year" type="number" min="1950" max="2025" required value="<?= h($old['publication_year']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="pdf">Fișier PDF</label>
                <input class="form-control" id="pdf" name="pdf" type="file" accept="application/pdf,.pdf" required>
            </div>
        </div>
        <p class="form-text">Maxim 8 MB. Numele salvat pe disc este generat aleatoriu.</p>
        <button class="btn btn-copper" type="submit">Publică</button>
        <a class="btn btn-link" href="dashboard.php">Înapoi la dashboard</a>
    </form>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
