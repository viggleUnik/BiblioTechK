<?php
/**
 * Încheie sesiunea utilizatorului și redirecționează la catalog.
 * Tabele SQLite: niciunul accesat direct.
 * Dependențe: bootstrap și sesiunea PHP.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

// Elimină datele sesiunii și expiră cookie-ul înainte de distrugerea sesiunii.
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();
header('Location: index.php');
exit;
