<?php
/**
 * Salvează manual pagina curentă în istoricul de lectură al utilizatorului.
 * Tabele SQLite: reading_history; citește cărțile și verifică subscriptions prin helpers.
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
$lastPage = (int) ($data['last_page'] ?? 0);
$book = $bookId > 0 ? btk_book($pdo, $bookId) : null;
if ($book === null) {
    btk_json(['ok' => false, 'error' => 'Publicația nu există.'], 404);
}

$access = btk_access($pdo, (int) $user['id']);
// Progresul se persistă numai după verificarea abonamentului și a limitelor paginii.
if (!$access['active']) {
    btk_json(['ok' => false, 'error' => 'Abonamentul nu este activ.'], 403);
}

$pages = max(1, (int) $book['pages']);
if ($lastPage < 1 || $lastPage > $pages) {
    btk_json(['ok' => false, 'error' => 'Pagina trebuie să fie între 1 și ' . $pages . '.'], 422);
}

// Cheia (user_id, book_id) actualizează progresul existent fără a crea duplicate.
$stmt = $pdo->prepare(
    'INSERT INTO reading_history (user_id, book_id, last_page, updated_at)
     VALUES (?, ?, ?, CURRENT_TIMESTAMP)
     ON CONFLICT(user_id, book_id) DO UPDATE SET
        last_page = excluded.last_page,
        updated_at = CURRENT_TIMESTAMP'
);
$stmt->execute([(int) $user['id'], $bookId, $lastPage]);

btk_json(['ok' => true, 'last_page' => $lastPage]);
