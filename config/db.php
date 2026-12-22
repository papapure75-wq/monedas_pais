<?php
declare(strict_types=1);

/**
 * Capa de compatibilidad temporal hacia App\Core\Database.
 */

require_once __DIR__ . '/auth.php';

use App\Core\Database;

function getDB(): PDO
{
    return Database::getConnection();
}
