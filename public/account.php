<?php
/**
 * Gestionează profilul, abonamentul și parola utilizatorului autentificat.
 * Tabele SQLite: users, subscriptions.
 * Dependențe: bootstrap, sesiune, PDO, CSRF și helper-ele pentru abonamente.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$user = btk_require_login();
$userId = (int) $user['id'];

// Încarcă profilul și cel mai recent abonament al utilizatorului curent.
$accountStmt = $pdo->prepare(
    'SELECT first_name, last_name, email, phone, password_hash
     FROM users
     WHERE id = :user_id'
);
$accountStmt->execute(['user_id' => $userId]);
$account = $accountStmt->fetch();

if (!$account) {
    http_response_code(404);
    exit('Contul nu a fost găsit.');
}

$tab = (string) ($_GET['tab'] ?? 'profile');
if (!in_array($tab, ['profile', 'subscription', 'password'], true)) {
    $tab = 'profile';
}
$currentSubscription = btk_latest_subscription($pdo, $userId);

$profile = [
    'first_name' => (string) ($account['first_name'] ?? ''),
    'last_name' => (string) ($account['last_name'] ?? ''),
    'email' => (string) ($account['email'] ?? ''),
    'phone' => (string) ($account['phone'] ?? ''),
];
$profileErrors = [];
$passwordErrors = [];
$subscriptionErrors = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $tab = match ($action) {
        'update_profile' => 'profile',
        'renew_subscription' => 'subscription',
        'change_password' => 'password',
        default => $tab,
    };

    if (!btk_verify_csrf()) {
        if ($action === 'change_password') {
            $passwordErrors[] = 'Sesiune invalidă. Reîncarcă pagina și încearcă din nou.';
        } elseif ($action === 'renew_subscription') {
            $subscriptionErrors[] = 'Sesiune invalidă. Reîncarcă pagina și încearcă din nou.';
        } else {
            $profileErrors[] = 'Sesiune invalidă. Reîncarcă pagina și încearcă din nou.';
        }
    } elseif ($action === 'update_profile') {
        $profile = [
            'first_name' => btk_clip((string) ($_POST['first_name'] ?? ''), 80),
            'last_name' => btk_clip((string) ($_POST['last_name'] ?? ''), 80),
            'email' => strtolower(btk_clip((string) ($_POST['email'] ?? ''), 120)),
            'phone' => btk_clip((string) ($_POST['phone'] ?? ''), 40),
        ];

        if (!preg_match("/^[\\p{L}\\p{M}\\s.'-]{2,80}$/u", $profile['first_name'])) {
            $profileErrors[] = 'Prenumele trebuie să aibă între 2 și 80 de caractere.';
        }
        if (!preg_match("/^[\\p{L}\\p{M}\\s.'-]{2,80}$/u", $profile['last_name'])) {
            $profileErrors[] = 'Numele trebuie să aibă între 2 și 80 de caractere.';
        }
        if (!filter_var($profile['email'], FILTER_VALIDATE_EMAIL)) {
            $profileErrors[] = 'Emailul nu este valid.';
        }
        if ($profile['phone'] !== '' && !preg_match('/^[0-9+().\\-\\s]{6,40}$/', $profile['phone'])) {
            $profileErrors[] = 'Telefonul trebuie să aibă între 6 și 40 de caractere.';
        }

        // Emailul este unic între celelalte conturi, excluzând utilizatorul curent.
        if ($profileErrors === []) {
            $duplicateStmt = $pdo->prepare(
                'SELECT 1 FROM users
                 WHERE email = :email COLLATE NOCASE AND id <> :user_id
                 LIMIT 1'
            );
            $duplicateStmt->execute([
                'email' => $profile['email'],
                'user_id' => $userId,
            ]);
            if ($duplicateStmt->fetchColumn()) {
                $profileErrors[] = 'Există deja un cont cu acest email.';
            }
        }

        if ($profileErrors === []) {
            try {
                $updateStmt = $pdo->prepare(
                    'UPDATE users
                     SET first_name = :first_name,
                         last_name = :last_name,
                         email = :email,
                         phone = :phone
                     WHERE id = :user_id'
                );
                $updateStmt->execute([
                    'first_name' => $profile['first_name'],
                    'last_name' => $profile['last_name'],
                    'email' => $profile['email'],
                    'phone' => $profile['phone'],
                    'user_id' => $userId,
                ]);

                $_SESSION['user']['first_name'] = $profile['first_name'];
                $_SESSION['user']['last_name'] = $profile['last_name'];
                $_SESSION['user']['email'] = $profile['email'];
                btk_flash('success', 'Datele contului au fost actualizate.');
                header('Location: account.php?tab=profile');
                exit;
            } catch (PDOException $e) {
                error_log('BiblioTechK account profile: ' . $e->getMessage());
                $profileErrors[] = str_contains(strtolower($e->getMessage()), 'unique')
                    ? 'Există deja un cont cu acest email.'
                    : 'Datele contului nu au putut fi salvate.';
            }
        }
    } elseif ($action === 'renew_subscription') {
        $durationDays = (int) ($_POST['duration_days'] ?? 0);
        if (!in_array($durationDays, [30, 365], true)) {
            $subscriptionErrors[] = 'Alege o durată validă pentru abonament.';
        } else {
            try {
                $renewed = btk_renew_subscription($pdo, $userId, $durationDays);
                btk_flash('success', 'Abonamentul a fost reînnoit până la ' . $renewed['end_date'] . '.');
                header('Location: account.php?tab=subscription');
                exit;
            } catch (Throwable $e) {
                error_log('BiblioTechK account subscription: ' . $e->getMessage());
                $subscriptionErrors[] = 'Abonamentul nu a putut fi reînnoit.';
            }
        }
    } elseif ($action === 'change_password') {
        $currentPassword = (string) ($_POST['current_password'] ?? '');
        $newPassword = (string) ($_POST['new_password'] ?? '');
        $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');

        if ($currentPassword === '' || $newPassword === '' || $passwordConfirm === '') {
            $passwordErrors[] = 'Completează parola curentă, parola nouă și confirmarea.';
        } elseif (!password_verify($currentPassword, (string) ($account['password_hash'] ?? ''))) {
            $passwordErrors[] = 'Parola curentă este incorectă.';
        }
        if (strlen($newPassword) < 8 || strlen($newPassword) > 200) {
            $passwordErrors[] = 'Parola nouă trebuie să aibă între 8 și 200 de caractere.';
        }
        if (!hash_equals($newPassword, $passwordConfirm)) {
            $passwordErrors[] = 'Parola nouă și confirmarea nu coincid.';
        }

        // Parola se schimbă doar după verificarea celei curente și a confirmării.
        if ($passwordErrors === []) {
            try {
                $passwordStmt = $pdo->prepare(
                    'UPDATE users SET password_hash = :password_hash WHERE id = :user_id'
                );
                $passwordStmt->execute([
                    'password_hash' => password_hash($newPassword, PASSWORD_DEFAULT),
                    'user_id' => $userId,
                ]);
                btk_flash('success', 'Parola a fost schimbată.');
                header('Location: account.php?tab=password');
                exit;
            } catch (PDOException $e) {
                error_log('BiblioTechK account password: ' . $e->getMessage());
                $passwordErrors[] = 'Parola nu a putut fi actualizată.';
            }
        }
    } else {
        $profileErrors[] = 'Acțiunea solicitată nu este validă.';
    }
}

$pageTitle = 'Account';
$activeNav = 'account';
require __DIR__ . '/../includes/header.php';
?>
<section class="container py-4">
    <p class="eyebrow">Account</p>
    <h1 class="h3">Account</h1>
    <div class="row g-4 mt-2">
        <aside class="col-md-3">
            <nav class="nav nav-pills flex-column gap-2" aria-label="Account sections">
                <a class="<?= btk_nav_class('profile', $tab) ?>" href="account.php?tab=profile">Personal Data</a>
                <a class="<?= btk_nav_class('subscription', $tab) ?>" href="account.php?tab=subscription">Subscription</a>
                <a class="<?= btk_nav_class('password', $tab) ?>" href="account.php?tab=password">Change Password</a>
            </nav>
        </aside>
        <div class="col-md-9">
            <?php if ($tab === 'profile'): ?>
                <!-- Editarea datelor personale și verificarea unicității emailului. -->
                <section class="auth-card" aria-labelledby="profile-heading">
                    <h2 class="h4" id="profile-heading">Personal Data</h2>
                    <?php if ($profileErrors !== []): ?>
                        <div class="alert alert-danger" role="alert">
                            <?php foreach ($profileErrors as $message): ?>
                                <div><?= h($message) ?></div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <form method="post" action="account.php?tab=profile">
                        <?= btk_csrf_field() ?>
                        <input type="hidden" name="action" value="update_profile">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="first_name">First name</label>
                                <input class="form-control" id="first_name" name="first_name" required maxlength="80" value="<?= h($profile['first_name']) ?>" autocomplete="given-name">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="last_name">Last name</label>
                                <input class="form-control" id="last_name" name="last_name" required maxlength="80" value="<?= h($profile['last_name']) ?>" autocomplete="family-name">
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="email">Email</label>
                                <input class="form-control" id="email" name="email" type="email" required maxlength="120" value="<?= h($profile['email']) ?>" autocomplete="email">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="phone">Phone</label>
                                <input class="form-control" id="phone" name="phone" maxlength="40" value="<?= h($profile['phone']) ?>" autocomplete="tel">
                            </div>
                        </div>
                        <button class="btn btn-ink mt-4" type="submit">Save data</button>
                    </form>
                </section>
            <?php elseif ($tab === 'subscription'): ?>
                <!-- Afișează și reînnoiește abonamentul cel mai recent. -->
                <section class="auth-card" aria-labelledby="subscription-heading">
                    <h2 class="h4" id="subscription-heading">Subscription</h2>
                    <?php if ($subscriptionErrors !== []): ?>
                        <div class="alert alert-danger" role="alert">
                            <?php foreach ($subscriptionErrors as $message): ?>
                                <div><?= h($message) ?></div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($currentSubscription !== null): ?>
                        <dl class="pub-meta">
                            <div><dt>Status</dt><dd><?= h((string) ($currentSubscription['status'] ?? '—')) ?></dd></div>
                            <div><dt>Start date</dt><dd><?= h((string) ($currentSubscription['start_date'] ?? '—')) ?></dd></div>
                            <div><dt>End date</dt><dd><?= h((string) ($currentSubscription['end_date'] ?? '—')) ?></dd></div>
                        </dl>
                    <?php else: ?>
                        <p class="text-secondary">Nu există încă un abonament pentru acest cont.</p>
                    <?php endif; ?>
                    <form method="post" action="account.php?tab=subscription">
                        <?= btk_csrf_field() ?>
                        <input type="hidden" name="action" value="renew_subscription">
                        <div class="mb-3">
                            <label class="form-label" for="duration_days">Renewal period</label>
                            <select class="form-select" id="duration_days" name="duration_days" required>
                                <option value="30">30 days</option>
                                <option value="365">365 days</option>
                            </select>
                        </div>
                        <button class="btn btn-copper" type="submit">Reînnoiește abonamentul</button>
                    </form>
                </section>
            <?php else: ?>
                <!-- Schimbarea parolei necesită confirmarea parolei curente. -->
                <section class="auth-card" aria-labelledby="password-heading">
                    <h2 class="h4" id="password-heading">Change Password</h2>
                    <?php if ($passwordErrors !== []): ?>
                        <div class="alert alert-danger" role="alert">
                            <?php foreach ($passwordErrors as $message): ?>
                                <div><?= h($message) ?></div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <form method="post" action="account.php?tab=password">
                        <?= btk_csrf_field() ?>
                        <input type="hidden" name="action" value="change_password">
                        <div class="mb-3">
                            <label class="form-label" for="current_password">Current password</label>
                            <input class="form-control" id="current_password" name="current_password" type="password" required autocomplete="current-password">
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="new_password">New password</label>
                                <input class="form-control" id="new_password" name="new_password" type="password" required minlength="8" maxlength="200" autocomplete="new-password">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="password_confirm">Confirm new password</label>
                                <input class="form-control" id="password_confirm" name="password_confirm" type="password" required minlength="8" maxlength="200" autocomplete="new-password">
                            </div>
                        </div>
                        <button class="btn btn-copper mt-4" type="submit">Change password</button>
                    </form>
                </section>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
