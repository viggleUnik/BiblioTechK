<?php
/**
 * Expune catalogul filtrat în format JSON pentru interfața web.
 * Tabele SQLite: books, categories, book_authors, authors; favorites pentru sesiune logată.
 * Dependențe: bootstrap, PDO, helpers și books.php.
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    btk_json(['ok' => false, 'error' => 'Metodă neacceptată.'], 405);
}

$categoryId = max(0, (int) ($_GET['category_id'] ?? 0));
$q = btk_clip((string) ($_GET['q'] ?? ''), 120);
$userId = isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null;
$books = btk_fetch_books($pdo, $categoryId, $q, $userId);

btk_json([
    'ok' => true,
    'count' => count($books),
    'books' => $books,
]);
