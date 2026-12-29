<?php
declare(strict_types=1);

$dbPath = __DIR__ . '/database.sqlite';

$pdo = new PDO('sqlite:' . $dbPath, null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);

// Obligatoriu în SQLite pentru cheile străine (loans, copies, book_authors etc.)
$pdo->exec('PRAGMA foreign_keys = ON;');
