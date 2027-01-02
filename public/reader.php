<?php
/**
 * Unește favoritele, progresul de lectură și vizualizarea PDF într-o singură pagină.
 * Tabele SQLite: favorites, books, categories, authors, book_authors, reading_history, subscriptions.
 * Dependențe: bootstrap, sesiune autentificată, PDO și funcțiile din helpers/books.php.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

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
$favorites = btk_favorites($pdo, $userId);
$readingHistory = btk_reading_history($pdo, $userId);
$lastPage = 1;
$progressUpdated = null;

if ($book !== null) {
    // Se citește doar progresul asociat utilizatorului autentificat și cărții deschise.
    $bookProgressStmt = $pdo->prepare('SELECT last_page, updated_at FROM reading_history WHERE user_id = ? AND book_id = ?');
    $bookProgressStmt->execute([$userId, (int) $book['id']]);
    $row = $bookProgressStmt->fetch();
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
require __DIR__ . '/../includes/header.php';
?>
<section class="container py-4">
    <p class="eyebrow">Lectură în browser</p>
    <h1 class="h3">Reader PDF</h1>

    <section class="mt-4" aria-labelledby="favorites-heading">
        <h2 class="h4" id="favorites-heading">Favorite</h2>
        <?php if ($favorites === []): ?>
            <div class="empty-state">Nu ai publicații salvate. Adaugă una din <a href="index.php">catalog</a>.</div>
        <?php else: ?>
            <div class="row g-4" id="favorites-list" data-remove-on-unfavorite="1">
                <?php foreach ($favorites as $favorite): ?>
                    <article class="col-md-6 col-xl-4 favorite-card">
                        <div class="pub-card h-100">
                            <div class="pub-card-top">
                                <span class="pub-kicker"><?= h((string) ($favorite['category'] ?? 'Categorie indisponibilă')) ?></span>
                                <span class="pub-year"><?= (int) ($favorite['publication_year'] ?? 0) ?></span>
                            </div>
                            <h3 class="pub-title"><?= h((string) ($favorite['title'] ?? 'Titlu indisponibil')) ?></h3>
                            <p class="pub-authors"><?= h((string) ($favorite['authors'] ?? 'Autor necunoscut')) ?></p>
                            <div class="pub-actions">
                                <a class="btn btn-sm btn-ink" href="reader.php?book_id=<?= (int) $favorite['id'] ?>">Citește</a>
                                <button type="button" class="btn btn-sm btn-outline-copper js-favorite is-saved"
                                    data-book-id="<?= (int) $favorite['id'] ?>" data-favorite="1" aria-pressed="true">Elimină</button>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="mt-4" aria-labelledby="reading-history-heading">
        <h2 class="h4" id="reading-history-heading">În curs de citire</h2>
        <?php if ($readingHistory === []): ?>
            <div class="empty-state">Nu ai încă progres de lectură salvat.</div>
        <?php else: ?>
            <div class="alert alert-danger d-none" id="reading-history-status" role="alert" aria-live="polite"></div>
            <div class="row g-4" id="reading-history-list">
                <?php foreach ($readingHistory as $historyItem): ?>
                    <?php
                    $pages = max(0, (int) ($historyItem['pages'] ?? 0));
                    $historyPage = max(0, (int) ($historyItem['last_page'] ?? 0));
                    // Helper-ul tratează totalul nul și plafonează procentul la 100%.
                    $percent = btk_reading_progress_percent($historyPage, $pages);
                    ?>
                    <article class="col-md-6 col-xl-4 reading-card">
                        <div class="pub-card h-100">
                            <div class="pub-card-top">
                                <span class="pub-kicker">Progres</span>
                                <span class="pub-year"><?= $percent ?>%</span>
                            </div>
                            <h3 class="pub-title"><?= h((string) ($historyItem['title'] ?? 'Titlu indisponibil')) ?></h3>
                            <p class="mb-2">Pagina <?= $historyPage ?> / <?= $pages > 0 ? $pages : '—' ?></p>
                            <div class="progress mb-3" role="progressbar" aria-valuenow="<?= $percent ?>" aria-valuemin="0" aria-valuemax="100">
                                <div class="progress-bar" style="width: <?= $percent ?>%"></div>
                            </div>
                            <div class="d-flex flex-column align-items-start gap-2">
                                <a class="btn btn-sm btn-ink" href="reader.php?book_id=<?= (int) $historyItem['id'] ?>">Reia lectura</a>
                                <button class="btn btn-sm btn-outline-danger js-delete-reading" type="button"
                                    data-book-id="<?= (int) $historyItem['id'] ?>"
                                    aria-label="Șterge progresul pentru <?= h((string) ($historyItem['title'] ?? 'această publicație')) ?>">Șterge lectura</button>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <?php if ($subscribeError !== ''): ?>
        <div class="alert alert-danger" role="alert"><?= h($subscribeError) ?></div>
    <?php endif; ?>

    <?php if (!$access['active']): ?>
        <div class="alert alert-warning" role="alert">
            <h2 class="h5">Abonamentul lunar nu este activ</h2>
            <p class="mb-3">Cititorul PDF este disponibil pentru conturile cu un abonament activ în <code>subscriptions</code>. Activarea de mai jos simulează o perioadă de 30 de zile.</p>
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
                            <?= $progressUpdated ? 'Ultima salvare: ' . h($progressUpdated) : 'Apasă „Salvează” pentru a înregistra progresul.' ?>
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

</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
