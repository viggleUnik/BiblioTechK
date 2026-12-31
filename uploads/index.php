<?php
/**
 * Blochează accesul direct la directorul de încărcări.
 * Tabele SQLite: niciunul.
 * Dependențe: serverul PHP și codul HTTP 403.
 */
declare(strict_types=1);

http_response_code(403);
header('Content-Type: text/plain; charset=utf-8');
exit('Acces interzis.');
