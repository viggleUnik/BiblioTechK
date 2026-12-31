<?php
/**
 * Randează antetul, navigarea și mesajele flash ale sesiunii.
 * Tabele SQLite: niciunul accesat direct.
 * Dependențe: sesiune PHP și helpers.php (escape, CSRF, roluri și flash).
 */
declare(strict_types=1);

$pageTitle = $pageTitle ?? 'BiblioTechK';
$activeNav = $activeNav ?? '';
$currentUser = (isset($_SESSION['user']) && is_array($_SESSION['user'])) ? $_SESSION['user'] : null;
$flash = btk_pull_flash();
$flashType = 'info';
if ($flash !== null && in_array((string) ($flash['type'] ?? ''), ['success', 'danger', 'warning', 'info'], true)) {
    $flashType = (string) $flash['type'];
}

/**
 * Returnează clasa Bootstrap pentru elementul de navigare activ.
 *
 * @param string $key Cheia elementului de navigare.
 * @param string $active Cheia paginii active.
 * @return string Clasa CSS nav-link cu sau fără active.
 */
function btk_nav_class(string $key, string $active): string
{
    return $key === $active ? 'nav-link active' : 'nav-link';
}
?>
<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= h(btk_csrf_token()) ?>">
    <title><?= h($pageTitle) ?> · BiblioTechK</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,560;9..144,680&family=Outfit:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/app.css" rel="stylesheet">
</head>
<body>
<a class="skip-link" href="#content">Sari la conținut</a>
<nav class="navbar navbar-expand-lg navbar-dark navbar-btk sticky-top">
    <div class="container">
        <a class="navbar-brand" href="index.php">
            <span class="brand-mark" aria-hidden="true">BK</span>
            BiblioTechK
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Deschide meniul">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item"><a class="<?= btk_nav_class('catalog', $activeNav) ?>" href="index.php">Catalog</a></li>
                <?php if ($currentUser !== null): ?>
                    <li class="nav-item"><a class="<?= btk_nav_class('reader', $activeNav) ?>" href="reader.php">Reader</a></li>
                    <li class="nav-item"><a class="<?= btk_nav_class('account', $activeNav) ?>" href="account.php">Account</a></li>
                    <?php if (btk_is_staff($currentUser)): ?>
                        <li class="nav-item"><a class="<?= btk_nav_class('dashboard', $activeNav) ?>" href="dashboard.php">Dashboard Autor/Admin</a></li>
                    <?php endif; ?>
                <?php endif; ?>
            </ul>
            <ul class="navbar-nav align-items-lg-center">
                <?php if ($currentUser === null): ?>
                    <li class="nav-item"><a class="<?= btk_nav_class('login', $activeNav) ?>" href="login.php">Login</a></li>
                    <li class="nav-item"><a class="btn btn-copper btn-sm ms-lg-2" href="register.php">Register</a></li>
                <?php else: ?>
                    <li class="nav-item">
                        <span class="navbar-text me-lg-3">
                            <?= h((string) $currentUser['first_name'] . ' ' . (string) $currentUser['last_name']) ?>
                            <span class="role-pill"><?= h(btk_role_label((string) $currentUser['role_name'])) ?></span>
                        </span>
                    </li>
                    <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
<?php if ($flash !== null): ?>
    <div class="container mt-3">
        <div class="alert alert-<?= h($flashType) ?> mb-0" role="status"><?= h((string) $flash['message']) ?></div>
    </div>
<?php endif; ?>
<main id="content">
