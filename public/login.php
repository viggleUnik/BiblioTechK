<?php
/**
 * Autentifică utilizatorul, verifică parola și stabilește sesiunea.
 * Tabele SQLite: users, roles.
 * Dependențe: bootstrap, PDO, CSRF și helper-ele de sesiune/redirecționare.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

if (!empty($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$email = '';
$next = btk_safe_next((string) ($_GET['next'] ?? $_POST['next'] ?? 'index.php'));

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $email = btk_clip((string) ($_POST['email'] ?? ''), 120);
    $password = (string) ($_POST['password'] ?? '');
    $next = btk_safe_next((string) ($_POST['next'] ?? 'index.php'));

    if (!btk_verify_csrf()) {
        $error = 'Sesiune invalidă. Reîncarcă pagina și încearcă din nou.';
    } elseif ($email === '' || $password === '') {
        $error = 'Completează emailul și parola.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Emailul nu este valid.';
    } else {
        // Rolul este încărcat împreună cu utilizatorul pentru autorizarea din sesiune.
        $stmt = $pdo->prepare(
            'SELECT u.id, u.email, u.first_name, u.last_name, u.password_hash, u.role_id, r.name AS role_name
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE u.email = ?'
        );
        $stmt->execute([strtolower($email)]);
        $user = $stmt->fetch();
        // Verifică parola introdusă față de hash, fără a compara parole în clar.
        if (!$user || !password_verify($password, (string) $user['password_hash'])) {
            $error = 'Email sau parolă incorectă.';
        } else {
            btk_establish_session($user);
            header('Location: ' . $next);
            exit;
        }
    }
}

$pageTitle = 'Login';
$activeNav = 'login';
require __DIR__ . '/../includes/header.php';
?>
<section class="container py-5">
    <div class="auth-card mx-auto">
        <p class="eyebrow">Sesiune</p>
        <h1 class="h3">Intră în cont</h1>
        <p class="text-secondary">Autentificarea folosește emailul și hash-ul parolei din tabela <code>users</code>.</p>
        <?php if ($error !== ''): ?>
            <div class="alert alert-danger" role="alert"><?= h($error) ?></div>
        <?php endif; ?>
        <div class="alert alert-light border" role="note">
            Conturile din setul demonstrativ nu au parole bcrypt reale. Creează un cont nou din Register.
        </div>
        <form method="post" action="login.php" data-validate="login" novalidate>
            <?= btk_csrf_field() ?>
            <input type="hidden" name="next" value="<?= h($next) ?>">
            <div class="mb-3">
                <label class="form-label" for="email">Email</label>
                <input class="form-control" id="email" name="email" type="email" required maxlength="120" autocomplete="username" value="<?= h($email) ?>">
            </div>
            <div class="mb-4">
                <label class="form-label" for="password">Parolă</label>
                <input class="form-control" id="password" name="password" type="password" required autocomplete="current-password">
            </div>
            <button class="btn btn-ink w-100" type="submit">Login</button>
        </form>
        <p class="mt-3 mb-0 small">Nu ai cont? <a href="register.php">Înregistrează-te</a></p>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
