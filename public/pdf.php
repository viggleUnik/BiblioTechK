<?php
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
if ($relative === '' || str_contains($relative, '..')) {
    http_response_code(404);
    exit('Fișierul nu este disponibil.');
}

$projectRoot = dirname(__DIR__);
$uploadsRoot = realpath($projectRoot . DIRECTORY_SEPARATOR . 'uploads');
$candidate = realpath($projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative));
$prefix = $uploadsRoot === false ? '' : rtrim($uploadsRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
if (
    $uploadsRoot === false
    || $candidate === false
    || !is_file($candidate)
    || !str_starts_with($candidate, $prefix)
) {
    http_response_code(404);
    exit('Fișierul nu este disponibil.');
}

header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="bibliotech-' . (int) $book['id'] . '.pdf"');
header('Content-Length: ' . (string) filesize($candidate));
header('Cache-Control: private, max-age=0');
readfile($candidate);
exit;
