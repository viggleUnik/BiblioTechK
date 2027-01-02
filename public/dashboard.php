<?php
/**
 * Afișează statisticile catalogului și publicațiile fără fișier PDF.
 * Tabele SQLite: books, users, loans, subscriptions.
 * Dependențe: bootstrap, sesiune cu rol staff, PDO și layout-ul comun.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$user = btk_require_staff();
$deleteError = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && (string) ($_POST['action'] ?? '') === 'delete_publication') {
    $bookId = (int) ($_POST['book_id'] ?? 0);
    if (!btk_verify_csrf()) {
        $deleteError = 'Sesiune invalidă. Reîncarcă pagina și încearcă din nou.';
    } elseif ($bookId < 1) {
        $deleteError = 'Publicația selectată nu este validă.';
    } else {
        try {
            $deletedBook = btk_delete_publication($pdo, $bookId);
            if ($deletedBook === null) {
                $deleteError = 'Publicația nu mai există în catalog.';
            } else {
                $relativePath = str_replace('\\', '/', (string) ($deletedBook['file_path'] ?? ''));
                $uploadRoot = realpath(dirname(__DIR__) . '/uploads');
                $pdfPath = $relativePath !== '' && str_starts_with($relativePath, 'uploads/') && $uploadRoot !== false
                    ? realpath(dirname(__DIR__) . '/' . $relativePath)
                    : false;
                if ($pdfPath !== false && is_file($pdfPath) && dirname($pdfPath) === $uploadRoot && !unlink($pdfPath)) {
                    error_log('BiblioTechK dashboard: uploaded PDF could not be removed for book ' . $bookId);
                }
                btk_flash('success', 'Publicația „' . (string) $deletedBook['title'] . '” a fost eliminată.');
                header('Location: dashboard.php');
                exit;
            }
        } catch (DomainException $e) {
            $deleteError = $e->getMessage();
        } catch (Throwable $e) {
            error_log('BiblioTechK publication delete: ' . $e->getMessage());
            $deleteError = 'Publicația nu a putut fi eliminată.';
        }
    }
}

$stats = [
    'Publicații' => (int) $pdo->query('SELECT COUNT(*) FROM books')->fetchColumn(),
    'Conturi' => (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'Împrumuturi active' => (int) $pdo->query("SELECT COUNT(*) FROM loans WHERE status = 'active'")->fetchColumn(),
    'Abonamente active' => (int) $pdo->query("SELECT COUNT(*) FROM subscriptions WHERE status = 'active' AND date(end_date) >= date('now')")->fetchColumn(),
];
$missingPdf = $pdo->query(
    "SELECT id, title, isbn FROM books
     WHERE file_path IS NULL OR TRIM(file_path) = ''
     ORDER BY title COLLATE NOCASE
     LIMIT 12"
)->fetchAll();
$publications = $pdo->query(
    'SELECT id, title, isbn FROM books ORDER BY title COLLATE NOCASE'
)->fetchAll();

$pageTitle = 'Dashboard';
$activeNav = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>
<section class="container py-4">
    <p class="eyebrow"><?= h(btk_role_label((string) $user['role_name'])) ?></p>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <h1 class="h3 mb-0">Dashboard</h1>
        <a class="btn btn-copper" href="upload.php">Publică un PDF</a>
    </div>
    <div class="row g-3 mt-2">
        <?php foreach ($stats as $label => $value): ?>
            <div class="col-6 col-lg-3">
                <article class="stat-card">
                    <p><?= h($label) ?></p>
                    <strong><?= $value ?></strong>
                </article>
            </div>
        <?php endforeach; ?>
    </div>
    <?php if ($deleteError !== ''): ?>
        <div class="alert alert-danger mt-4" role="alert"><?= h($deleteError) ?></div>
    <?php endif; ?>
    <h2 class="h5 mt-4">Catalog</h2>
    <?php if ($publications === []): ?>
        <div class="empty-state">Catalogul nu conține publicații.</div>
    <?php else: ?>
        <div class="table-responsive sheet">
            <table class="table mb-0 align-middle">
                <thead>
                    <tr><th>Titlu</th><th>ISBN</th><th class="text-end">Acțiuni</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($publications as $publication): ?>
                        <tr>
                            <td><?= h((string) $publication['title']) ?></td>
                            <td class="text-nowrap"><?= h((string) $publication['isbn']) ?></td>
                            <td class="text-end text-nowrap">
                                <a class="btn btn-sm btn-outline-copper" href="reader.php?book_id=<?= (int) $publication['id'] ?>">Deschide</a>
                                <form class="d-inline js-delete-publication" method="post" action="dashboard.php">
                                    <?= btk_csrf_field() ?>
                                    <input type="hidden" name="action" value="delete_publication">
                                    <input type="hidden" name="book_id" value="<?= (int) $publication['id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Elimină</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <h2 class="h5 mt-4">Publicații fără PDF</h2>
    <?php if ($missingPdf === []): ?>
        <div class="empty-state">Toate publicațiile au un fișier asociat.</div>
    <?php else: ?>
        <div class="table-responsive sheet">
            <table class="table mb-0 align-middle">
                <thead>
                    <tr><th>Titlu</th><th>ISBN</th><th></th></tr>
                </thead>
                <tbody>
                    <?php foreach ($missingPdf as $book): ?>
                        <tr>
                            <td><?= h((string) $book['title']) ?></td>
                            <td class="text-nowrap"><?= h((string) $book['isbn']) ?></td>
                            <td class="text-end"><a href="reader.php?book_id=<?= (int) $book['id'] ?>">Deschide</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
