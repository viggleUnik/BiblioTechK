<?php
declare(strict_types=1);

/**
 * Conexiune PDO SQLite. Baza existentă nu este ștearsă sau rescrisă:
 * importul din library-database.sql rulează doar dacă lipsește tabela users,
 * iar schema_sqlite.sql adaugă doar coloanele și tabelele lipsă.
 */
function btk_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $path = __DIR__ . DIRECTORY_SEPARATOR . 'database.sqlite';
    $lock = fopen(__DIR__ . DIRECTORY_SEPARATOR . 'database.lock', 'c');
    if ($lock !== false) {
        flock($lock, LOCK_EX);
    }

    try {
        $connection = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $connection->exec('PRAGMA foreign_keys = ON');
        $connection->exec('PRAGMA busy_timeout = 5000');
        btk_import_base_if_missing($connection);
        btk_apply_extensions($connection);
        $pdo = $connection;
        return $pdo;
    } catch (Throwable $e) {
        error_log('BiblioTechK DB: ' . $e->getMessage());
        if (!headers_sent()) {
            http_response_code(500);
        }
        exit('Conexiunea la baza de date nu este disponibilă.');
    } finally {
        if ($lock !== false) {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }
}

function btk_table_exists(PDO $pdo, string $table): bool
{
    $stmt = $pdo->prepare("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = ?");
    $stmt->execute([$table]);
    return (bool) $stmt->fetchColumn();
}

function btk_column_exists(PDO $pdo, string $table, string $column): bool
{
    if (!in_array($table, ['users', 'books', 'favorites', 'reading_history', 'subscriptions'], true)) {
        return false;
    }
    $stmt = $pdo->query('PRAGMA table_info(' . $table . ')');
    foreach ($stmt->fetchAll() as $row) {
        if (($row['name'] ?? '') === $column) {
            return true;
        }
    }
    return false;
}

function btk_import_base_if_missing(PDO $pdo): void
{
    if (btk_table_exists($pdo, 'users')) {
        return;
    }

    $dump = __DIR__ . DIRECTORY_SEPARATOR . 'library-database.sql';
    if (!is_file($dump)) {
        throw new RuntimeException('database.sqlite nu conține tabela users, iar library-database.sql lipsește.');
    }

    $sql = file_get_contents($dump);
    if ($sql === false || trim($sql) === '') {
        throw new RuntimeException('library-database.sql nu a putut fi citit.');
    }

    $pdo->exec($sql);
    if (!btk_table_exists($pdo, 'users') || !btk_table_exists($pdo, 'books')) {
        throw new RuntimeException('Importul schemei de bază nu a creat tabelele users și books.');
    }
}

function btk_apply_extensions(PDO $pdo): void
{
    $schema = __DIR__ . DIRECTORY_SEPARATOR . 'schema_sqlite.sql';
    if (!is_file($schema)) {
        return;
    }

    $sql = file_get_contents($schema);
    if ($sql === false) {
        return;
    }

    $stripped = preg_replace('/--[^\n]*/', '', $sql);
    if (!is_string($stripped)) {
        return;
    }

    foreach (explode(';', $stripped) as $part) {
        $statement = trim($part);
        if ($statement === '' || preg_match('/\bDROP\s+TABLE\b/i', $statement)) {
            continue;
        }

        if (preg_match('/\bALTER\s+TABLE\s+([A-Za-z_]+)\s+ADD\s+COLUMN\s+([A-Za-z_]+)/i', $statement, $match)) {
            if (btk_column_exists($pdo, strtolower($match[1]), strtolower($match[2]))) {
                continue;
            }
        }

        try {
            $pdo->exec($statement);
        } catch (PDOException $e) {
            $message = strtolower($e->getMessage());
            if (str_contains($message, 'duplicate column name')) {
                continue;
            }
            throw $e;
        }
    }
}
