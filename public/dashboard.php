<?php
/**
 * Afișează statisticile catalogului și publicațiile fără fișier PDF.
 * Tabele SQLite: books, users, loans, subscriptions.
 * Dependențe: bootstrap, sesiune cu rol staff, PDO și layout-ul comun.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$user = btk_require_staff();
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
