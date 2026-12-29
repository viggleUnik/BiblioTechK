<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (!empty($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$errors = [];
$old = [
    'first_name' => '',
    'last_name' => '',
    'email' => '',
    'phone' => '',
    'role' => 'member',
];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $old['first_name'] = btk_clip((string) ($_POST['first_name'] ?? ''), 80);
    $old['last_name'] = btk_clip((string) ($_POST['last_name'] ?? ''), 80);
    $old['email'] = strtolower(btk_clip((string) ($_POST['email'] ?? ''), 120));
    $old['phone'] = btk_clip((string) ($_POST['phone'] ?? ''), 40);
    $old['role'] = (string) ($_POST['role'] ?? 'member');
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password_confirm'] ?? '');

    if (!btk_verify_csrf()) {
        $errors[] = 'Sesiune invalidă. Reîncarcă pagina și încearcă din nou.';
    }
    if (!preg_match("/^[\\p{L}\\p{M}\\s.'-]{2,80}$/u", $old['first_name'])) {
        $errors[] = 'Prenumele trebuie să aibă între 2 și 80 de caractere.';
    }
    if (!preg_match("/^[\\p{L}\\p{M}\\s.'-]{2,80}$/u", $old['last_name'])) {
        $errors[] = 'Numele trebuie să aibă între 2 și 80 de caractere.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Emailul nu este valid.';
    }
    if (!preg_match('/^[0-9+().\\-\\s]{6,40}$/', $old['phone'])) {
        $errors[] = 'Telefonul trebuie să aibă între 6 și 40 de caractere.';
    }
    if (!isset(BTK_REGISTER_ROLES[$old['role']])) {
        $errors[] = 'Tipul de cont nu este permis.';
    }
    if (strlen($password) < 8 || strlen($password) > 200) {
        $errors[] = 'Parola trebuie să aibă între 8 și 200 de caractere.';
    }
    if (!hash_equals($password, $confirm)) {
        $errors[] = 'Parolele nu coincid.';
    }

    if ($errors === []) {
        try {
            $pdo->beginTransaction();
            $address = $pdo->prepare(
                'INSERT INTO addresses (city, country, postal_code, state, street) VALUES (?, ?, ?, ?, ?)'
            );
            $address->execute(['Chișinău', 'Moldova', 'MD-2000', 'Chișinău', 'Cont online BiblioTechK']);
            $addressId = (int) $pdo->lastInsertId();

            $roleStmt = $pdo->prepare('SELECT id, name FROM roles WHERE name = ?');
            $roleStmt->execute([$old['role']]);
            $role = $roleStmt->fetch();
            if (!$role) {
                throw new RuntimeException('Rolul selectat nu există în tabela roles.');
            }

            $insert = $pdo->prepare(
                'INSERT INTO users (address_id, email, first_name, last_name, password_hash, phone, role_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $insert->execute([
                $addressId,
                $old['email'],
                $old['first_name'],
                $old['last_name'],
                password_hash($password, PASSWORD_DEFAULT),
                $old['phone'],
                (int) $role['id'],
            ]);
            $userId = (int) $pdo->lastInsertId();
            $pdo->commit();

            btk_establish_session([
                'id' => $userId,
                'email' => $old['email'],
                'first_name' => $old['first_name'],
                'last_name' => $old['last_name'],
                'role_id' => (int) $role['id'],
                'role_name' => (string) $role['name'],
            ]);
            btk_flash('success', 'Contul a fost creat. Poți folosi catalogul, favoritele și reader-ul.');
            header('Location: index.php');
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('BiblioTechK register: ' . $e->getMessage());
            $message = strtolower($e->getMessage());
            if (str_contains($message, 'unique')) {
                $errors[] = 'Există deja un cont cu acest email.';
            } else {
                $errors[] = 'Contul nu a putut fi creat. Verifică datele și încearcă din nou.';
            }
        }
    }
}

$pageTitle = 'Register';
$activeNav = 'register';
require __DIR__ . '/includes/header.php';
?>
<section class="container py-5">
    <div class="auth-card mx-auto">
        <p class="eyebrow">Cont nou</p>
        <h1 class="h3">Înregistrare</h1>
        <p class="text-secondary">Se salvează emailul, telefonul, rolul și o adresă implicită, toate obligatorii în schemă.</p>
        <?php if ($errors !== []): ?>
            <div class="alert alert-danger" role="alert">
                <?php foreach ($errors as $message): ?>
                    <div><?= h($message) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <form method="post" action="register.php" data-validate="register" novalidate>
            <?= btk_csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="first_name">Prenume</label>
                    <input class="form-control" id="first_name" name="first_name" required maxlength="80" value="<?= h($old['first_name']) ?>" autocomplete="given-name">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="last_name">Nume</label>
                    <input class="form-control" id="last_name" name="last_name" required maxlength="80" value="<?= h($old['last_name']) ?>" autocomplete="family-name">
                </div>
                <div class="col-12">
                    <label class="form-label" for="email">Email</label>
                    <input class="form-control" id="email" name="email" type="email" required maxlength="120" value="<?= h($old['email']) ?>" autocomplete="username">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="phone">Telefon</label>
                    <input class="form-control" id="phone" name="phone" required maxlength="40" value="<?= h($old['phone']) ?>" autocomplete="tel" placeholder="+373 600 00000">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="role">Tip cont</label>
                    <select class="form-select" id="role" name="role" required>
                        <?php foreach (BTK_REGISTER_ROLES as $roleName => $label): ?>
                            <option value="<?= h($roleName) ?>" <?= $old['role'] === $roleName ? 'selected' : '' ?>><?= h($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="password">Parolă</label>
                    <input class="form-control" id="password" name="password" type="password" required minlength="8" maxlength="200" autocomplete="new-password">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="password_confirm">Confirmă parola</label>
                    <input class="form-control" id="password_confirm" name="password_confirm" type="password" required minlength="8" maxlength="200" autocomplete="new-password">
                </div>
            </div>
            <button class="btn btn-ink w-100 mt-4" type="submit">Creează contul</button>
        </form>
        <p class="mt-3 mb-0 small">Ai deja cont? <a href="login.php">Login</a></p>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
