<?php
/**
 * Păstrează ruta veche către favorite prin redirecționarea la pagina Reader unificată.
 * Tabele SQLite: niciunul.
 * Dependențe: header-ul HTTP al rutei de destinație.
 */
declare(strict_types=1);

header('Location: reader.php', true, 302);
exit;
