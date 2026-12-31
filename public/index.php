<?php
/**
 * Afișează catalogul și filtrele de căutare ale bibliotecii.
 * Tabele SQLite: categories, books, book_authors, authors; favorites pentru utilizator logat.
 * Dependențe: bootstrap, PDO, books.php și layout-ul comun.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$categoryId = max(0, (int) ($_GET['category_id'] ?? 0));
$q = btk_clip((string) ($_GET['q'] ?? ''), 120);
$userId = isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null;
$loggedIn = $userId !== null;
$categories = btk_categories($pdo);
$books = btk_fetch_books($pdo, $categoryId, $q, $userId);

$pageTitle = 'Catalog';
$activeNav = 'catalog';
require __DIR__ . '/../includes/header.php';
?>
<section class="hero">
    <div class="container">
        <p class="eyebrow">Bibliotecă digitală</p>
        <h1>Publicații pentru ingineri și studenți</h1>
        <p class="lead mb-0">Caută în catalog, salvează titluri și reia lectura din browser, de la ultima pagină.</p>
    </div>
</section>
<section class="container py-4">
    <form id="catalog-filters" class="filter-bar row g-3 align-items-end" method="get" action="index.php" role="search">
        <div class="col-lg-5">
            <label class="form-label" for="search-input">Titlu sau autor</label>
            <input class="form-control" id="search-input" name="q" value="<?= h($q) ?>" maxlength="120" placeholder="Ex. Storm Night sau Gleason">
        </div>
        <div class="col-lg-4">
            <label class="form-label" for="category-filter">Categorie</label>
            <select class="form-select" id="category-filter" name="category_id">
                <option value="0">Toate categoriile</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>" <?= $categoryId === (int) $category['id'] ? 'selected' : '' ?>>
                        <?= h((string) $category['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-lg-3">
            <button class="btn btn-ink w-100" type="submit">Filtrează</button>
        </div>
    </form>
    <p class="catalog-count" id="catalog-count" aria-live="polite"><?= count($books) ?> publicații</p>
    <div class="row g-4" id="catalog-grid" data-logged-in="<?= $loggedIn ? '1' : '0' ?>">
        <?php foreach ($books as $book): ?>
            <?= btk_book_card($book, $loggedIn) ?>
        <?php endforeach; ?>
        <?php if ($books === []): ?>
            <div class="col-12"><div class="empty-state">Nicio publicație nu corespunde filtrului.</div></div>
        <?php endif; ?>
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
                    <div><dt>Descriere</dt><dd id="modal-description"></dd></div>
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
<?php require __DIR__ . '/../includes/footer.php'; ?>
