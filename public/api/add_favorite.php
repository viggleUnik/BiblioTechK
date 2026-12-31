<?php
/**
 * Comută starea favorite pentru cartea transmisă prin POST.
 * Tabele SQLite: favorites; validează books prin btk_book() și JOIN-urile sale.
 * Dependențe: bootstrap, sesiune autentificată, PDO, JSON și CSRF.
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    btk_json(['ok' => false, 'error' => 'Metodă neacceptată.'], 405);
}

$user = btk_require_user_json();
btk_require_csrf_json();

$data = btk_json_input();
$bookId = (int) ($data['book_id'] ?? 0);
if ($bookId < 1 || btk_book($pdo, $bookId) === null) {
    btk_json(['ok' => false, 'error' => 'Publicația nu există.'], 404);
}

$userId = (int) $user['id'];
// Căutarea și modificarea sunt ambele limitate la proprietarul din sesiune.
$find = $pdo->prepare('SELECT 1 FROM favorites WHERE user_id = ? AND book_id = ?');
$find->execute([$userId, $bookId]);
$existing = $find->fetchColumn();

if ($existing !== false) {
    $delete = $pdo->prepare('DELETE FROM favorites WHERE user_id = ? AND book_id = ?');
    $delete->execute([$userId, $bookId]);
    btk_json(['ok' => true, 'favorite' => false]);
}

$insert = $pdo->prepare('INSERT INTO favorites (user_id, book_id) VALUES (?, ?)');
try {
    $insert->execute([$userId, $bookId]);
} catch (PDOException $e) {
    $message = strtolower($e->getMessage());
    if (!str_contains($message, 'unique')) {
        error_log('BiblioTechK favorite: ' . $e->getMessage());
        btk_json(['ok' => false, 'error' => 'Publicația nu a putut fi salvată.'], 500);
    }
}

btk_json(['ok' => true, 'favorite' => true]);
