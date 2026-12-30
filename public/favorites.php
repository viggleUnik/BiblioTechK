<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$user = btk_require_login();
$userId = (int) $user['id'];
$items = btk_favorites($pdo, $userId);
$access = btk_access($pdo, $userId);

$pageTitle = 'Favorite';
$activeNav = 'favorites';
require __DIR__ . '/../includes/header.php';
?>
<section class="container py-4">
    <p class="eyebrow">Spațiu personal</p>
    <h1 class="h3">Favorite și progres</h1>
    <p class="text-secondary">Titlurile salvate, împreună cu ultima pagină citită, ca să poți relua lectura.</p>

    <?php if (!$access['active']): ?>
        <div class="alert alert-warning" role="status">
            Abonamentul nu este activ. Poți păstra favorite, iar citirea PDF se deblochează din <a href="reader.php">Reader</a>.
        </div>
    <?php endif; ?>

    <?php if ($items === []): ?>
        <div class="empty-state">Nu ai publicații salvate. Adaugă una din <a href="index.php">catalog</a>.</div>
    <?php else: ?>
        <div class="row g-4" id="favorites-list" data-remove-on-unfavorite="1">
            <?php foreach ($items as $item): ?>
                <?php
                $pages = max(1, (int) $item['pages']);
                $last = $item['last_page'] ?? null;
                $percent = $last === null ? 0 : (int) min(100, round(((int) $last / $pages) * 100));
                ?>
                <article class="col-md-6 favorite-card">
                    <div class="pub-card h-100">
                        <div class="pub-card-top">
                            <span class="pub-kicker"><?= h((string) $item['category']) ?></span>
                            <span class="pub-year"><?= (int) $item['publication_year'] ?></span>
                        </div>
                        <h2 class="pub-title"><?= h((string) $item['title']) ?></h2>
                        <p class="pub-authors"><?= h((string) $item['authors']) ?></p>
                        <p class="mb-2">Progres: <?= $last === null ? 'neînceput' : 'pagina ' . (int) $last . ' din ' . $pages ?></p>
                        <div class="progress mb-3" role="progressbar" aria-valuenow="<?= $percent ?>" aria-valuemin="0" aria-valuemax="100">
                            <div class="progress-bar" style="width: <?= $percent ?>%"></div>
                        </div>
                        <div class="pub-actions">
                            <a class="btn btn-sm btn-ink" href="reader.php?book_id=<?= (int) $item['id'] ?>">Reia lectura</a>
                            <button type="button" class="btn btn-sm btn-outline-copper js-favorite is-saved" data-book-id="<?= (int) $item['id'] ?>" data-favorite="1" aria-pressed="true">Elimină</button>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
