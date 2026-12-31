<?php
declare(strict_types=1);

if (!extension_loaded('pdo_sqlite')) {
    fwrite(STDERR, "FAIL: extensia pdo_sqlite nu este activă.\n");
    exit(1);
}

$root = dirname(__DIR__);
require_once $root . '/includes/helpers.php';
require_once $root . '/includes/books.php';

$pdo = new PDO('sqlite::memory:', null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$pdo->exec('PRAGMA foreign_keys = ON');

foreach ([
    $root . '/db/db_schema.sql',
    $root . '/db/scripts/seed_tables.sql',
] as $sqlFile) {
    $sql = file_get_contents($sqlFile);
    if ($sql === false || trim($sql) === '') {
        fwrite(STDERR, 'FAIL: nu s-a putut citi ' . $sqlFile . "\n");
        exit(1);
    }
    $pdo->exec($sql);
}

$tests = [
    'schema păstrează inventarul MVP de 10 tabele' => static function () use ($pdo): void {
        $tables = $pdo->query(
            "SELECT name FROM sqlite_master
             WHERE type = 'table' AND name NOT LIKE 'sqlite_%'
             ORDER BY name"
        )->fetchAll(PDO::FETCH_COLUMN);
        sort($tables);
        $expected = [
            'authors',
            'book_authors',
            'books',
            'categories',
            'favorites',
            'loans',
            'reading_history',
            'roles',
            'subscriptions',
            'users',
        ];
        if ($tables !== $expected) {
            throw new RuntimeException('Lista tabelelor nu corespunde schemei MVP.');
        }
    },
    'favoritele sunt filtrate după utilizator' => static function () use ($pdo): void {
        $userTwoFavorites = array_map(
            static fn (array $book): int => (int) $book['id'],
            btk_favorites($pdo, 2)
        );
        $userThreeFavorites = array_map(
            static fn (array $book): int => (int) $book['id'],
            btk_favorites($pdo, 3)
        );
        sort($userTwoFavorites);
        sort($userThreeFavorites);
        if ($userTwoFavorites !== [1, 2] || $userThreeFavorites !== [5]) {
            throw new RuntimeException('Rezultatele favorite au scăpat de filtrul user_id.');
        }
    },
    'istoricul de lectură este filtrat după utilizator' => static function () use ($pdo): void {
        $userTwoHistory = array_map(
            static fn (array $book): int => (int) $book['id'],
            btk_reading_history($pdo, 2)
        );
        $userThreeHistory = array_map(
            static fn (array $book): int => (int) $book['id'],
            btk_reading_history($pdo, 3)
        );
        sort($userTwoHistory);
        sort($userThreeHistory);
        if ($userTwoHistory !== [1, 2] || $userThreeHistory !== [5]) {
            throw new RuntimeException('Rezultatele reading_history au scăpat de filtrul user_id.');
        }
    },
    'procentul progresului gestionează zero și este plafonat' => static function (): void {
        if (
            btk_reading_progress_percent(20, 0) !== 0
            || btk_reading_progress_percent(-1, 100) !== 0
            || btk_reading_progress_percent(50, 200) !== 25
            || btk_reading_progress_percent(120, 100) !== 100
        ) {
            throw new RuntimeException('Calculul procentului de lectură este incorect.');
        }
    },
    'upsert-ul progresului actualizează perechea utilizator-carte' => static function () use ($pdo): void {
        $stmt = $pdo->prepare(
            'INSERT INTO reading_history (user_id, book_id, last_page, updated_at)
             VALUES (?, ?, ?, CURRENT_TIMESTAMP)
             ON CONFLICT(user_id, book_id) DO UPDATE SET
                last_page = excluded.last_page,
                updated_at = CURRENT_TIMESTAMP'
        );
        $stmt->execute([2, 1, 130]);
        $stmt->execute([2, 1, 131]);

        $check = $pdo->prepare(
            'SELECT last_page FROM reading_history WHERE user_id = ? AND book_id = ?'
        );
        $check->execute([2, 1]);
        if ((int) $check->fetchColumn() !== 131) {
            throw new RuntimeException('Upsert-ul nu a actualizat progresul.');
        }

        $count = $pdo->prepare(
            'SELECT COUNT(*) FROM reading_history WHERE user_id = ? AND book_id = ?'
        );
        $count->execute([2, 1]);
        if ((int) $count->fetchColumn() !== 1) {
            throw new RuntimeException('Upsert-ul a creat duplicate pentru perechea utilizator-carte.');
        }
    },
    'reînnoirea abonamentului expirat începe astăzi' => static function () use ($pdo): void {
        $renewed = btk_renew_subscription($pdo, 3, 30);
        $expected = $pdo->query(
            "SELECT date('now'), date('now', '+30 days')"
        )->fetch(PDO::FETCH_NUM);
        if ($renewed['start_date'] !== $expected[0] || $renewed['end_date'] !== $expected[1]) {
            throw new RuntimeException('Abonamentul expirat nu a fost reînnoit pornind de astăzi.');
        }
    },
    'reînnoirea abonamentului activ pornește de la end_date' => static function () use ($pdo): void {
        $latest = btk_latest_subscription($pdo, 2);
        if ($latest === null) {
            throw new RuntimeException('Abonamentul seed pentru utilizatorul 2 lipsește.');
        }
        $renewed = btk_renew_subscription($pdo, 2, 365);
        $expectedEnd = $pdo->prepare("SELECT date(:end_date, '+365 days')");
        $expectedEnd->execute(['end_date' => $latest['end_date']]);
        if (
            $renewed['start_date'] !== $latest['end_date']
            || $renewed['end_date'] !== $expectedEnd->fetchColumn()
        ) {
            throw new RuntimeException('Abonamentul activ nu a fost extins pornind de la end_date.');
        }
    },
    'reînnoirea respinge duratele nepermise' => static function () use ($pdo): void {
        try {
            btk_renew_subscription($pdo, 4, 31);
        } catch (InvalidArgumentException) {
            return;
        }
        throw new RuntimeException('A fost acceptată o durată diferită de 30 sau 365 de zile.');
    },
];

$failed = 0;
foreach ($tests as $name => $test) {
    try {
        $test();
        echo "PASS: {$name}\n";
    } catch (Throwable $e) {
        $failed++;
        fwrite(STDERR, "FAIL: {$name} — {$e->getMessage()}\n");
    }
}

echo count($tests) - $failed . '/' . count($tests) . " teste au trecut.\n";
exit($failed === 0 ? 0 : 1);
