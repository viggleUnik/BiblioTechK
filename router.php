<?php
declare(strict_types=1);

// Routerul expune doar fișierele din public/, deși serverul pornește din rădăcina repo-ului.
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
// Păstrează doar calea URL-ului; query string-ul nu face parte din numele fișierului.
$urlPath = parse_url($requestUri, PHP_URL_PATH);
if (!is_string($urlPath)) {
    // 400 indică o cerere cu URL invalid.
    http_response_code(400);
    exit('Cerere invalidă.');
}

// Decodează caracterele URL pentru ca verificările de securitate să vadă calea reală.
$requestPath = rawurldecode($urlPath);
// NUL și separatorul Windows pot altera calea interpretată de sistemul de fișiere.
if (str_contains($requestPath, "\0") || str_contains($requestPath, '\\')) {
    http_response_code(400);
    exit('Cerere invalidă.');
}

// Normalizează calea astfel încât să înceapă cu un singur slash.
$requestPath = '/' . ltrim($requestPath, '/');
// Ascunde fișierele bazei de date/SQL și PDF-urile stocate în afara public/.
if (
    preg_match('/\.(?:sqlite|sql)(?:\/|$)/i', $requestPath) === 1
    || preg_match('/^\/storage\/books\/.+\.pdf(?:\/|$)/i', $requestPath) === 1
) {
    http_response_code(404);
    exit('Resursa nu există.');
}

// Respinge traversarea directoarelor înainte de a construi o cale pe disc.
$segments = explode('/', $requestPath);
if (in_array('..', $segments, true) || in_array('.', $segments, true)) {
    http_response_code(404);
    exit('Resursa nu există.');
}

// realpath() obține calea fizică, eliminând componente relative și legături simbolice.
$publicRoot = realpath(__DIR__ . DIRECTORY_SEPARATOR . 'public');
if ($publicRoot === false) {
    http_response_code(500);
    exit('Directorul public nu este disponibil.');
}

// Rădăcina URL-ului deschide catalogul; celelalte URL-uri corespund fișierelor din public/.
$relativePath = $requestPath === '/'
    ? 'index.php'
    : ltrim($requestPath, '/');
$target = realpath($publicRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath));
$publicPrefix = rtrim($publicRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

// Verifică existența fișierului și că realpath() nu a dus în afara public/.
if (
    $target === false
    || !is_file($target)
    || strncmp($target, $publicPrefix, strlen($publicPrefix)) !== 0
) {
    http_response_code(404);
    exit('Resursa nu există.');
}

// PHP este executat de router; variabilele serverului descriu scriptul solicitat.
if (strtolower(pathinfo($target, PATHINFO_EXTENSION)) === 'php') {
    $_SERVER['SCRIPT_NAME'] = $requestPath === '/' ? '/index.php' : $requestPath;
    $_SERVER['SCRIPT_FILENAME'] = $target;
    $_SERVER['PHP_SELF'] = $_SERVER['SCRIPT_NAME'];
    require $target;
    // Indică serverului built-in că routerul a gestionat cererea.
    return true;
}

// Tipuri MIME pentru resurse statice uzuale din public/assets/.
$contentTypes = [
    'css' => 'text/css; charset=utf-8',
    'gif' => 'image/gif',
    'html' => 'text/html; charset=utf-8',
    'ico' => 'image/x-icon',
    'jpeg' => 'image/jpeg',
    'jpg' => 'image/jpeg',
    'js' => 'application/javascript; charset=utf-8',
    'json' => 'application/json; charset=utf-8',
    'png' => 'image/png',
    'svg' => 'image/svg+xml',
    'webp' => 'image/webp',
    'woff' => 'font/woff',
    'woff2' => 'font/woff2',
];
// pathinfo() extrage extensia, iar strtolower() permite extensii cu majuscule.
$extension = strtolower(pathinfo($target, PATHINFO_EXTENSION));
// Trimite tipul corect și împiedică browserul să ghicească un alt tip de conținut.
header('Content-Type: ' . ($contentTypes[$extension] ?? 'application/octet-stream'));
header('X-Content-Type-Options: nosniff');
// readfile() transmite conținutul resursei către răspunsul HTTP.
readfile($target);
return true;
