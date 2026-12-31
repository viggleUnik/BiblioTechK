<?php
/**
 * Pregătește contextul comun al paginilor: sesiune, headere și servicii.
 * Tabele SQLite: indirect, prin db/db.php (schema/seed; verifică roles).
 * Dependențe: sesiunea PHP, db/db.php, helpers.php și books.php.
 */
declare(strict_types=1);

// Configurează sesiunea o singură dată și marchează cookie-ul Secure pe HTTPS.
if (session_status() !== PHP_SESSION_ACTIVE) {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
}

require_once __DIR__ . '/../db/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/books.php';

$pdo = btk_db();
