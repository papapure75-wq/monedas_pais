<?php
declare(strict_types=1);

/**
 * Cargador portable de configuración y conexión PDO a MariaDB/MySQL.
 * Si falta config/db.local.php o config/installed.lock, redirige al instalador web.
 */

require_once __DIR__ . '/auth.php';

$localConfigFile = __DIR__ . '/db.local.php';
$lockFile        = __DIR__ . '/installed.lock';
$requestUri      = (string) ($_SERVER['REQUEST_URI'] ?? '');
$scriptName      = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
$isInInstaller   = str_contains($requestUri, '/install/') || str_contains($scriptName, '/install/');

if ((!is_file($localConfigFile) || !is_file($lockFile)) && !$isInInstaller) {
    if (PHP_SAPI !== 'cli') {
        redirect('install/index.php');
    }
    throw new RuntimeException('Aplicación no instalada. Ejecuta /install/index.php desde el navegador.');
}

$dbConfig = is_file($localConfigFile) ? require $localConfigFile : [];

if (!defined('DB_HOST')) {
    define('DB_HOST', getenv('DB_HOST') ?: (string) ($dbConfig['host'] ?? '127.0.0.1'));
}
if (!defined('DB_PORT')) {
    define('DB_PORT', getenv('DB_PORT') ?: (string) ($dbConfig['port'] ?? '3306'));
}
if (!defined('DB_NAME')) {
    define('DB_NAME', getenv('DB_NAME') ?: (string) ($dbConfig['name'] ?? 'control_monedas'));
}
if (!defined('DB_USER')) {
    define('DB_USER', getenv('DB_USER') ?: (string) ($dbConfig['user'] ?? 'root'));
}
if (!defined('DB_PASS')) {
    define('DB_PASS', getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : (string) ($dbConfig['pass'] ?? ''));
}
if (!defined('DB_CHARSET')) {
    define('DB_CHARSET', (string) ($dbConfig['charset'] ?? 'utf8mb4'));
}

/**
 * Retorna una instancia única (singleton) de PDO configurada de forma segura.
 */
function getDB(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $pdo;
    } catch (PDOException $e) {
        error_log('[Control Monedas] Error de conexión PDO: ' . $e->getMessage());

        http_response_code(500);
        exit(
            '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
            . '<title>Error de conexión</title>'
            . '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">'
            . '</head><body class="bg-light d-flex align-items-center min-vh-100">'
            . '<div class="container"><div class="row justify-content-center"><div class="col-md-6">'
            . '<div class="card border-danger shadow-sm"><div class="card-body p-4">'
            . '<h5 class="card-title text-danger mb-2">Error de conexión con la base de datos</h5>'
            . '<p class="text-muted mb-0">No fue posible conectar con MariaDB. Verifica las credenciales en '
            . '<code>config/db.local.php</code> y el estado del servidor de base de datos.</p>'
            . '</div></div></div></div></div></body></html>'
        );
    }
}
