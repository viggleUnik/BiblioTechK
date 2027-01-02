<?php
/**
 * Șterge progresul unei cărți din istoricul utilizatorului autentificat.
 * Tabele SQLite: reading_history; validează books prin btk_book().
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

$deleted = btk_delete_reading_history($pdo, (int) $user['id'], $bookId);
btk_json(['ok' => true, 'deleted' => $deleted]);