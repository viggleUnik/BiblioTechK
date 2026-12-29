<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$user = btk_require_login();
$userId = (int) $user['id'];
$bookId = (int) ($_POST['book_id'] ?? $_GET['book_id'] ?? 0);
$subscribeError = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && (string) ($_POST['action'] ?? '') === 'subscribe') {
    if (!btk_verify_csrf()) {
        $subscribeError = 'Sesiune invalidă. Reîncarcă pagina și încearcă din nou.';
    } else {
        try {
            $until = btk_activate_subscription($pdo, $userId);
            btk_flash('success', 'Abonamentul lunar este activ până la ' . $until . '.');
            $target = 'reader.php' . ($bookId > 0 ? '?book_id=' . $bookId : '');
            header('Location: ' . $target);
            exit;
        } catch (Throwable $e) {
            error_log('BiblioTechK subscribe: ' . $e->getMessage());
            $subscribeError = 'Abonamentul nu a putut fi activat.';
        }
    }
}

$access = btk_access($pdo, $userId);
$book = $bookId > 0 ? btk_book($pdo, $bookId) : null;
$catalog = btk_fetch_books($pdo, 0, '', $userId, 24);
$lastPage = 1;
$progressUpdated = null;

if ($book !== null) {
    $progress = $pdo->prepare('SELECT last_page, updated_at FROM reading_history WHERE user_id = ? AND book_id = ?');
    $progress->execute([$userId, (int) $book['id']]);
    $row = $progress->fetch();
    if ($row) {
        $lastPage = max(1, (int) $row['last_page']);
        $progressUpdated = (string) $row['updated_at'];
    }
    if ($lastPage > (int) $book['pages']) {
        $lastPage = (int) $book['pages'];
    }
}

$pageTitle = 'Reader';
$activeNav = 'reader';
require __DIR__ . '/includes/header.php';
?>
<section class="container py-4">
    <p class="eyebrow">Lectură în browser</p>
    <h1 class="h3">Reader PDF</h1>

    <?php if ($subscribeError !== ''): ?>
        <div class="alert alert-danger" role="alert"><?= h($subscribeError) ?></div>
    <?php endif; ?>

    <?php if (!$access['active']): ?>
        <div class="alert alert-warning" role="alert">
            <h2 class="h5">Abonamentul lunar nu este activ</h2>
            <p class="mb-3">Cititorul PDF este disponibil pentru conturile cu <code>subscription_active = 1</code> sau cu o înregistrare activă în <code>subscriptions</code> / <code>memberships</code>. Activarea de mai jos simulează o perioadă de 30 de zile.</p>
            <form method="post" action="reader.php<?= $bookId > 0 ? '?book_id=' . $bookId : '' ?>">
                <?= btk_csrf_field() ?>
                <input type="hidden" name="action" value="subscribe">
                <input type="hidden" name="book_id" value="<?= $bookId ?>">
                <button class="btn btn-copper" type="submit">Activează abonamentul lunar</button>
            </form>
        </div>
    <?php else: ?>
        <div class="alert alert-success" role="status">
            Abonament activ<?= $access['until'] ? ' până la ' . h((string) $access['until']) : '' ?>.
            Sursa: <?= h((string) $access['source']) ?>.
        </div>
    <?php endif; ?>

    <?php if ($bookId > 0 && $book === null): ?>
        <div class="alert alert-danger" role="alert">Publicația cerută nu există.</div>
    <?php elseif ($book !== null && $access['active']): ?>
        <article class="reader-panel" id="reader-app" data-book-id="<?= (int) $book['id'] ?>" data-pdf-base="pdf.php?book_id=<?= (int) $book['id'] ?>">
            <header class="reader-head">
                <div>
                    <h2 class="h4 mb-1"><?= h((string) $book['title']) ?></h2>
                    <p class="mb-0 text-secondary"><?= h((string) $book['authors']) ?> · <?= h((string) $book['category']) ?> · <?= (int) $book['pages'] ?> pagini</p>
                </div>
                <?php if ((int) $book['has_pdf'] === 1): ?>
                    <form class="progress-form" id="progress-form">
                        <label class="form-label mb-1" for="last-page">Ultima pagină</label>
                        <div class="input-group">
                            <input class="form-control" id="last-page" type="number" min="1" max="<?= (int) $book['pages'] ?>" value="<?= $lastPage ?>" required>
                            <button class="btn btn-ink" id="save-progress" type="button">Salvează</button>
                        </div>
                        <p class="progress-status" id="progress-status" aria-live="polite">
                            <?= $progressUpdated ? 'Ultima salvare: ' . h($progressUpdated) : 'Progresul se salvează fără reîncărcarea paginii.' ?>
                        </p>
                    </form>
                <?php endif; ?>
            </header>
            <?php if ((int) $book['has_pdf'] === 1): ?>
                <iframe id="pdf-frame" class="pdf-frame" title="Vizualizator PDF" src="pdf.php?book_id=<?= (int) $book['id'] ?>#page=<?= $lastPage ?>"></iframe>
            <?php else: ?>
                <div class="alert alert-info mb-0" role="status">Această publicație nu are încă un fișier PDF asociat. Un autor îl poate încărca din modulul de publicare.</div>
            <?php endif; ?>
        </article>
    <?php endif; ?>

    <h2 class="h5 mt-4">Alege o publicație</h2>
    <div class="row g-4" id="catalog-grid" data-logged-in="1">
        <?php foreach ($catalog as $item): ?>
            <?= btk_book_card($item, true) ?>
        <?php endforeach; ?>
    </div>
</section>
<div class="modal fade" id="bookModal" tabindex="-1" aria-labelledby="bookModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="bookModalLabel">Detalii publicație</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Închide"></button>
            </div>
            <div class="modal-body">
                <p class="pub-authors mb-2" id="modal-authors"></p>
                <dl class="pub-meta modal-meta">
                    <div><dt>Categorie</dt><dd id="modal-category"></dd></div>
                    <div><dt>An</dt><dd id="modal-year"></dd></div>
                    <div><dt>Editură</dt><dd id="modal-publisher"></dd></div>
                    <div><dt>Limbă</dt><dd id="modal-language"></dd></div>
                    <div><dt>Format</dt><dd id="modal-format"></dd></div>
                    <div><dt>Pagini</dt><dd id="modal-pages"></dd></div>
                    <div><dt>ISBN</dt><dd id="modal-isbn"></dd></div>
                    <div><dt>Fișier</dt><dd id="modal-pdf"></dd></div>
                </dl>
            </div>
            <div class="modal-footer">
                <a class="btn btn-ink" id="modal-read" href="reader.php">Deschide în reader</a>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
