<?php
/**
 * Livrează un PDF doar utilizatorilor autentificați cu abonament activ.
 * Tabele SQLite: books, categories, book_authors, authors și subscriptions.
 * Dependențe: bootstrap, sesiune, PDO și fișiere din uploads/ sau storage/books/.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$user = $_SESSION['user'] ?? null;
if (!is_array($user)) {
    http_response_code(401);
    exit('Autentificare necesară.');
}

$bookId = (int) ($_GET['book_id'] ?? 0);
$book = $bookId > 0 ? btk_book($pdo, $bookId) : null;
if ($book === null) {
    http_response_code(404);
    exit('Publicația nu există.');
}

$access = btk_access($pdo, (int) $user['id']);
if (!$access['active']) {
    http_response_code(403);
    exit('Abonament inactiv.');
}

$relative = str_replace('\\', '/', (string) ($book['file_path'] ?? ''));
// Respinge segmentele de traversare și permite fișiere doar în directoarele private aprobate.
if ($relative === '' || str_contains($relative, '..')) {
    http_response_code(404);
    exit('Fișierul nu este disponibil.');
}

$projectRoot = dirname(__DIR__);
$candidate = realpath($projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative));
$privateRoots = [];
foreach (['uploads', 'storage' . DIRECTORY_SEPARATOR . 'books'] as $directory) {
    $root = realpath($projectRoot . DIRECTORY_SEPARATOR . $directory);
    if ($root !== false) {
        $privateRoots[] = rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
    }
}

// realpath și prefixul rădăcinilor împiedică servirea fișierelor din afara directoarelor private.
$isPrivateFile = false;
if ($candidate !== false && is_file($candidate)) {
    foreach ($privateRoots as $root) {
        if (str_starts_with($candidate, $root)) {
            $isPrivateFile = true;
            break;
        }
    }
}

if (!$isPrivateFile) {
    http_response_code(404);
    exit('Fișierul nu este disponibil.');
}

header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="bibliotech-' . (int) $book['id'] . '.pdf"');
header('Content-Length: ' . (string) filesize($candidate));
header('Cache-Control: private, max-age=0');
readfile($candidate);
exit;
