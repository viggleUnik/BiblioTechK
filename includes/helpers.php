<?php
/**
 * Conține utilitare comune pentru HTML, sesiune, CSRF, JSON și abonamente.
 * Tabele SQLite: subscriptions (doar funcțiile de acces/reînnoire).
 * Dependențe: sesiune PHP și PDO pentru operațiile asupra abonamentelor.
 */
declare(strict_types=1);

const BTK_STAFF_ROLES = ['admin', 'librarian', 'branch_manager'];

const BTK_REGISTER_ROLES = [
    'member' => 'Student',
    'librarian' => 'Autor / bibliotecar',
];

const BTK_MAX_PDF_BYTES = 8388608;

/**
 * Escapează textul pentru inserare sigură în HTML.
 *
 * @param string|null $value Valoarea de afișat; null devine șir gol.
 * @return string Text HTML-escapat în UTF-8.
 */
function h(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Elimină spațiile marginale și limitează lungimea textului.
 *
 * @param string $value Textul de curățat.
 * @param int $max Lungimea maximă în caractere (sau octeți fără mbstring).
 * @return string Textul trunchiat.
 */
function btk_clip(string $value, int $max): string
{
    $value = trim($value);
    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $max);
    }
    return substr($value, 0, $max);
}

/**
 * Creează și păstrează în sesiune un token CSRF dacă lipsește.
 *
 * @return string Tokenul hexazecimal al sesiunii curente.
 */
function btk_csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Generează câmpul HTML ascuns cu tokenul CSRF al sesiunii.
 *
 * @return string Fragmentul input HTML escap-at.
 */
function btk_csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . h(btk_csrf_token()) . '">';
}

/**
 * Compară tokenul primit prin formular sau header cu cel din sesiune.
 *
 * @return bool true doar când tokenurile sunt șiruri valide și coincid.
 */
function btk_verify_csrf(): bool
{
    $sent = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $known = $_SESSION['csrf_token'] ?? '';
    return is_string($sent) && is_string($known) && $known !== '' && hash_equals($known, $sent);
}

/**
 * Salvează un mesaj temporar pentru următoarea pagină.
 *
 * @param string $type Tipul mesajului folosit de interfață.
 * @param string $message Textul mesajului.
 * @return void
 */
function btk_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Consumă mesajul flash din sesiune, dacă este un array.
 *
 * @return array<string, string>|null Mesajul existent sau null.
 */
function btk_pull_flash(): ?array
{
    if (empty($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Acceptă o destinație internă simplă și respinge formele externe/periculoase.
 *
 * @param string $next Destinația solicitată după autentificare.
 * @return string Destinația validată sau index.php ca fallback.
 */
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

/**
 * Traduce rolurile cunoscute în etichete de interfață.
 *
 * @param string $role Numele rolului din sesiune/DB.
 * @return string Eticheta cunoscută sau valoarea originală pentru rol necunoscut.
 */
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

/**
 * Verifică dacă utilizatorul are unul dintre rolurile de staff configurate.
 *
 * @param array<string, mixed> $user Datele utilizatorului din sesiune.
 * @return bool true pentru un rol prezent în BTK_STAFF_ROLES.
 */
function btk_is_staff(array $user): bool
{
    return in_array((string) ($user['role_name'] ?? ''), BTK_STAFF_ROLES, true);
}

/**
 * Regenerează ID-ul sesiunii și păstrează câmpurile publice ale utilizatorului.
 *
 * @param array<string, mixed> $row Rând cu id, email, nume și rol.
 * @return void
 */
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

/**
 * Impune autentificarea; utilizatorii anonimi sunt trimiși la login.php.
 *
 * @return array<string, mixed> Datele utilizatorului din sesiune.
 */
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

/**
 * Impune autentificarea și un rol staff, altfel redirecționează la catalog.
 *
 * @return array<string, mixed> Datele utilizatorului staff din sesiune.
 */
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

/**
 * Trimite JSON fără cache și încheie execuția cu codul HTTP cerut.
 *
 * @param array<string, mixed> $payload Corpul JSON.
 * @param int $status Codul HTTP, implicit 200.
 * @return never Funcția încheie execuția.
 */
function btk_json(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

/**
 * Citește corpul JSON; input gol, invalid sau non-array devine array gol.
 *
 * @return array<string, mixed> Datele JSON decodate ca array asociativ.
 */
function btk_json_input(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

/**
 * Impune sesiunea autentificată pentru endpoint-uri JSON.
 *
 * @return array<string, mixed> Datele utilizatorului; răspunde 401 dacă lipsesc.
 */
function btk_require_user_json(): array
{
    if (empty($_SESSION['user']) || !is_array($_SESSION['user'])) {
        btk_json(['ok' => false, 'error' => 'Autentificare necesară.'], 401);
    }
    return $_SESSION['user'];
}

/**
 * Validează CSRF pentru API și răspunde cu 419 dacă tokenul nu corespunde.
 *
 * @return void
 */
function btk_require_csrf_json(): void
{
    if (!btk_verify_csrf()) {
        btk_json(['ok' => false, 'error' => 'Sesiune invalidă. Reîncarcă pagina.'], 419);
    }
}

/**
 * Escapează wildcard-urile LIKE și încadrează textul pentru căutare parțială.
 *
 * @param string $value Textul căutat.
 * @return string Pattern LIKE cu % în jur și ! ca escape.
 */
function btk_like(string $value): string
{
    return '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value) . '%';
}

/**
 * Formatează autorii agregați și elimină numele duplicate.
 *
 * @param string $raw Nume separate prin | din GROUP_CONCAT.
 * @return string Numele distincte sau fallback-ul „Autor necunoscut”.
 */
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

/**
 * Verifică existența unui abonament activ și neexpirat pentru utilizator.
 *
 * @param PDO $pdo Conexiunea SQLite.
 * @param int $userId Proprietarul abonamentului căutat.
 * @return array{active: bool, until: string|null, source: string|null} Starea accesului.
 */
function btk_access(PDO $pdo, int $userId): array
{
    $subStmt = $pdo->prepare(
        "SELECT end_date FROM subscriptions
         WHERE user_id = ? AND status = 'active' AND date(end_date) >= date('now')
         ORDER BY end_date DESC LIMIT 1"
    );
    $subStmt->execute([$userId]);
    $subEnd = $subStmt->fetchColumn();

    if (is_string($subEnd) && $subEnd !== '') {
        return ['active' => true, 'until' => $subEnd, 'source' => 'subscriptions'];
    }
    return ['active' => false, 'until' => null, 'source' => null];
}

/**
 * Citește abonamentul cu ID-ul cel mai mare pentru utilizatorul indicat.
 *
 * @param PDO $pdo Conexiunea SQLite.
 * @param int $userId Proprietarul filtrat prin subscriptions.user_id.
 * @return array<string, mixed>|null Abonamentul sau null dacă nu există.
 */
function btk_latest_subscription(PDO $pdo, int $userId): ?array
{
    $stmt = $pdo->prepare(
        'SELECT status, start_date, end_date
         FROM subscriptions
         WHERE user_id = :user_id
         ORDER BY id DESC
         LIMIT 1'
    );
    $stmt->execute(['user_id' => $userId]);
    $subscription = $stmt->fetch();
    return $subscription ?: null;
}

/**
 * Adaugă un abonament nou pentru 30 sau 365 de zile într-o tranzacție.
 *
 * @param PDO $pdo Conexiunea SQLite.
 * @param int $userId Proprietarul abonamentului nou.
 * @param int $durationDays Durata acceptată: 30 sau 365; alte valori aruncă excepție.
 * @return array{start_date: string, end_date: string} Intervalul salvat.
 */
function btk_renew_subscription(PDO $pdo, int $userId, int $durationDays): array
{
    if (!in_array($durationDays, [30, 365], true)) {
        throw new InvalidArgumentException('Durata abonamentului nu este validă.');
    }

    $pdo->beginTransaction();
    try {
        $latest = btk_latest_subscription($pdo, $userId);
        $datesStmt = $pdo->prepare(
            "SELECT CASE
                        WHEN :status = 'active' AND date(:end_date) >= date('now')
                        THEN date(:end_date)
                        ELSE date('now')
                    END AS start_date"
        );
        $datesStmt->execute([
            'status' => (string) ($latest['status'] ?? ''),
            'end_date' => (string) ($latest['end_date'] ?? ''),
        ]);
        $dates = $datesStmt->fetch();
        $startDate = (string) ($dates['start_date'] ?? '');

        $endDateStmt = $pdo->prepare(
            "SELECT date(:start_date, '+' || :duration_days || ' days')"
        );
        $endDateStmt->execute([
            'start_date' => $startDate,
            'duration_days' => $durationDays,
        ]);
        $endDate = $endDateStmt->fetchColumn();
        if ($startDate === '' || !is_string($endDate) || $endDate === '') {
            throw new RuntimeException('Datele abonamentului nu au putut fi calculate.');
        }

        $insert = $pdo->prepare(
            "INSERT INTO subscriptions (user_id, start_date, end_date, status)
             VALUES (:user_id, :start_date, :end_date, 'active')"
        );
        $insert->execute([
            'user_id' => $userId,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]);
        $pdo->commit();

        return ['start_date' => $startDate, 'end_date' => $endDate];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Activează un abonament de 30 de zile pornind de la data serverului.
 *
 * @param PDO $pdo Conexiunea SQLite.
 * @param int $userId Proprietarul abonamentului nou.
 * @return string Data de expirare Y-m-d.
 */
function btk_activate_subscription(PDO $pdo, int $userId): string
{
    $start = date('Y-m-d');
    $end = date('Y-m-d', strtotime('+30 days'));

    $pdo->beginTransaction();
    try {
        $insert = $pdo->prepare(
            'INSERT INTO subscriptions (user_id, start_date, end_date, status) VALUES (?, ?, ?, ?)'
        );
        $insert->execute([$userId, $start, $end, 'active']);

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    return $end;
}
