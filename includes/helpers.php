<?php
declare(strict_types=1);

const BTK_STAFF_ROLES = ['admin', 'librarian', 'branch_manager'];

const BTK_REGISTER_ROLES = [
    'member' => 'Student',
    'librarian' => 'Autor / bibliotecar',
];

/** Valorile permise de CHECK-ul existent pe books.description. */
const BTK_BOOK_FORMATS = ['Hardcover', 'Paperback', 'Large print', 'Library binding'];

const BTK_MAX_PDF_BYTES = 8388608;

function h(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function btk_clip(string $value, int $max): string
{
    $value = trim($value);
    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $max);
    }
    return substr($value, 0, $max);
}

function btk_csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function btk_csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . h(btk_csrf_token()) . '">';
}

function btk_verify_csrf(): bool
{
    $sent = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $known = $_SESSION['csrf_token'] ?? '';
    return is_string($sent) && is_string($known) && $known !== '' && hash_equals($known, $sent);
}

function btk_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function btk_pull_flash(): ?array
{
    if (empty($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function btk_safe_next(string $next): string
{
    $next = str_replace('\\', '/', $next);
    if (
        $next === ''
        || str_contains($next, '://')
        || str_starts_with($next, '//')
        || str_contains($next, '..')
        || !preg_match('/^[a-z0-9_?&=.\\/-]+$/i', $next)
    ) {
        return 'index.php';
    }
    return $next;
}

function btk_role_label(string $role): string
{
    return match ($role) {
        'member' => 'Student',
        'librarian' => 'Autor',
        'branch_manager' => 'Manager',
        'admin' => 'Administrator',
        default => $role,
    };
}

function btk_is_staff(array $user): bool
{
    return in_array((string) ($user['role_name'] ?? ''), BTK_STAFF_ROLES, true);
}

function btk_establish_session(array $row): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => (int) $row['id'],
        'email' => (string) $row['email'],
        'first_name' => (string) $row['first_name'],
        'last_name' => (string) $row['last_name'],
        'role_id' => (int) $row['role_id'],
        'role_name' => (string) $row['role_name'],
    ];
}

function btk_require_login(): array
{
    if (empty($_SESSION['user']) || !is_array($_SESSION['user'])) {
        $next = basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'index.php'));
        $query = (string) ($_SERVER['QUERY_STRING'] ?? '');
        if ($query !== '') {
            $next .= '?' . $query;
        }
        header('Location: login.php?next=' . rawurlencode($next));
        exit;
    }
    return $_SESSION['user'];
}

function btk_require_staff(): array
{
    $user = btk_require_login();
    if (!btk_is_staff($user)) {
        btk_flash('warning', 'Publicarea este disponibilă conturilor de autor și administrator.');
        header('Location: index.php');
        exit;
    }
    return $user;
}

function btk_json(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

function btk_json_input(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function btk_require_user_json(): array
{
    if (empty($_SESSION['user']) || !is_array($_SESSION['user'])) {
        btk_json(['ok' => false, 'error' => 'Autentificare necesară.'], 401);
    }
    return $_SESSION['user'];
}

function btk_require_csrf_json(): void
{
    if (!btk_verify_csrf()) {
        btk_json(['ok' => false, 'error' => 'Sesiune invalidă. Reîncarcă pagina.'], 419);
    }
}

function btk_like(string $value): string
{
    return '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value) . '%';
}

function btk_authors_label(string $raw): string
{
    if ($raw === '') {
        return 'Autor necunoscut';
    }
    $seen = [];
    foreach (explode('|', $raw) as $part) {
        $name = trim($part);
        if ($name !== '') {
            $seen[$name] = $name;
        }
    }
    return $seen === [] ? 'Autor necunoscut' : implode(', ', $seen);
}

function btk_access(PDO $pdo, int $userId): array
{
    $flagStmt = $pdo->prepare('SELECT subscription_active FROM users WHERE id = ?');
    $flagStmt->execute([$userId]);
    $flag = (int) $flagStmt->fetchColumn() === 1;

    $subStmt = $pdo->prepare(
        "SELECT end_date FROM subscriptions
         WHERE user_id = ? AND status = 'active' AND date(end_date) >= date('now')
         ORDER BY end_date DESC LIMIT 1"
    );
    $subStmt->execute([$userId]);
    $subEnd = $subStmt->fetchColumn();

    $memStmt = $pdo->prepare(
        "SELECT expiration_date FROM memberships
         WHERE user_id = ? AND status = 'active' AND date(expiration_date) >= date('now')
         ORDER BY expiration_date DESC LIMIT 1"
    );
    $memStmt->execute([$userId]);
    $memEnd = $memStmt->fetchColumn();

    if (is_string($subEnd) && $subEnd !== '') {
        return ['active' => true, 'until' => $subEnd, 'source' => 'subscriptions'];
    }
    if (is_string($memEnd) && $memEnd !== '') {
        return ['active' => true, 'until' => $memEnd, 'source' => 'memberships'];
    }
    if ($flag) {
        return ['active' => true, 'until' => null, 'source' => 'users'];
    }
    return ['active' => false, 'until' => null, 'source' => null];
}

function btk_activate_subscription(PDO $pdo, int $userId): string
{
    $start = date('Y-m-d');
    $end = date('Y-m-d', strtotime('+30 days'));

    $pdo->beginTransaction();
    try {
        $update = $pdo->prepare('UPDATE users SET subscription_active = 1 WHERE id = ?');
        $update->execute([$userId]);

        $insert = $pdo->prepare(
            'INSERT INTO subscriptions (user_id, start_date, end_date, status) VALUES (?, ?, ?, ?)'
        );
        $insert->execute([$userId, $start, $end, 'active']);

        $libraryId = $pdo->query('SELECT id FROM libraries ORDER BY id LIMIT 1')->fetchColumn();
        if ($libraryId !== false) {
            $card = 'BTK-' . $userId . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(2));
            $membership = $pdo->prepare(
                'INSERT INTO memberships (card_number, expiration_date, library_id, registration_date, status, user_id)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $membership->execute([$card, $end, (int) $libraryId, $start, 'active', $userId]);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    return $end;
}
