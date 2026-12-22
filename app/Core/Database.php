<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

/**
 * Conexión singleton PDO a MariaDB/MySQL leyendo /config/db.local.php.
 */
final class Database
{
    private static ?PDO $instance = null;

    public static function rootPath(): string
    {
        return dirname(__DIR__, 2);
    }

    public static function isInstalled(): bool
    {
        $root = self::rootPath();
        return is_file($root . '/config/db.local.php') && is_file($root . '/config/installed.lock');
    }

    /**
     * Redirige al instalador web si faltan db.local.php o installed.lock.
     */
    public static function ensureInstalled(): void
    {
        $requestUri    = (string) ($_SERVER['REQUEST_URI'] ?? '');
        $scriptName    = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
        $isInInstaller = str_contains($requestUri, '/install/') || str_contains($scriptName, '/install/');

        if (!self::isInstalled() && !$isInInstaller) {
            if (PHP_SAPI !== 'cli') {
                header('Location: ' . Url::file('install/index.php'));
                exit;
            }
            throw new RuntimeException('Aplicación no instalada. Ejecuta /install/index.php desde el navegador.');
        }
    }

    /**
     * Retorna la instancia única de PDO configurada con consultas preparadas nativas.
     */
    public static function getConnection(): PDO
    {
        if (self::$instance instanceof PDO) {
            return self::$instance;
        }

        self::ensureInstalled();

        $localFile = self::rootPath() . '/config/db.local.php';
        $cfg       = is_file($localFile) ? require $localFile : [];

        $host    = getenv('DB_HOST') ?: (string) ($cfg['host'] ?? '127.0.0.1');
        $port    = getenv('DB_PORT') ?: (string) ($cfg['port'] ?? '3306');
        $name    = getenv('DB_NAME') ?: (string) ($cfg['name'] ?? 'control_monedas');
        $user    = getenv('DB_USER') ?: (string) ($cfg['user'] ?? 'root');
        $pass    = getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : (string) ($cfg['pass'] ?? '');
        $charset = (string) ($cfg['charset'] ?? 'utf8mb4');

        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $host, $port, $name, $charset);

        try {
            self::$instance = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            return self::$instance;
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
                . '<p class="text-muted mb-0">No fue posible conectar con MariaDB. Verifica <code>config/db.local.php</code>.</p>'
                . '</div></div></div></div></div></body></html>'
            );
        }
    }
}
