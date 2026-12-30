<?php
declare(strict_types=1);

/**
 * Conexiune PDO SQLite. Schema aplicației este definită în db/db_schema.sql.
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
        btk_apply_schema($connection);
        btk_validate_schema($connection);
        btk_seed_if_empty($connection);
        $role = $connection->prepare('INSERT OR IGNORE INTO roles (name, description) VALUES (?, ?)');
        $role->execute(['librarian', 'Gestionează catalogul și publică materiale']);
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

function btk_apply_schema(PDO $pdo): void
{
    $schema = __DIR__ . DIRECTORY_SEPARATOR . 'db' . DIRECTORY_SEPARATOR . 'db_schema.sql';
    if (!is_file($schema)) {
        throw new RuntimeException('db/db_schema.sql lipsește.');
    }

    $sql = file_get_contents($schema);
    if ($sql === false || trim($sql) === '') {
        throw new RuntimeException('db/db_schema.sql nu a putut fi citit.');
    }
    $pdo->exec($sql);
}

function btk_validate_schema(PDO $pdo): void
{
    $requiredColumns = [
        'users' => ['role_id', 'email', 'password_hash', 'first_name', 'last_name', 'phone'],
        'books' => ['category_id', 'title', 'isbn', 'description', 'pages', 'publication_year', 'language_code', 'publisher_name', 'file_path'],
        'favorites' => ['user_id', 'book_id', 'created_at'],
        'reading_history' => ['user_id', 'book_id', 'last_page', 'updated_at'],
        'subscriptions' => ['user_id', 'start_date', 'end_date', 'status'],
    ];

    foreach ($requiredColumns as $table => $required) {
        $columns = $pdo->query('PRAGMA table_info(' . $table . ')')->fetchAll(PDO::FETCH_COLUMN, 1);
        $missing = array_diff($required, $columns);
        if ($missing !== []) {
            throw new RuntimeException(
                'Tabela ' . $table . ' nu corespunde db/db_schema.sql; lipsesc coloanele: '
                . implode(', ', $missing)
            );
        }
    }
}

function btk_seed_if_empty(PDO $pdo): void
{
    if ((int) $pdo->query('SELECT COUNT(*) FROM roles')->fetchColumn() > 0) {
        return;
    }

    $seed = __DIR__ . DIRECTORY_SEPARATOR . 'db' . DIRECTORY_SEPARATOR . 'seed_tables.sql';
    if (!is_file($seed)) {
        throw new RuntimeException('db/seed_tables.sql lipsește.');
    }
    $sql = file_get_contents($seed);
    if ($sql === false || trim($sql) === '') {
        throw new RuntimeException('db/seed_tables.sql nu a putut fi citit.');
    }
    $pdo->exec($sql);
}
