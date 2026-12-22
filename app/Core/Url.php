<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Helper centralizado de URLs, assets y detección automática de BASE_URL y mod_rewrite.
 */
final class Url
{
    private static ?string $baseUrl = null;

    /**
     * Detecta la ruta base del proyecto respecto a DOCUMENT_ROOT (Linux y Windows).
     */
    public static function baseUrl(): string
    {
        if (self::$baseUrl !== null) {
            return self::$baseUrl;
        }

        $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath((string) $_SERVER['DOCUMENT_ROOT']) : false;
        $appRoot = realpath(dirname(__DIR__, 2));

        if ($docRoot !== false && $appRoot !== false) {
            $docNorm = rtrim(str_replace('\\', '/', $docRoot), '/');
            $appNorm = rtrim(str_replace('\\', '/', $appRoot), '/');

            $matches = (DIRECTORY_SEPARATOR === '\\')
                ? (stripos($appNorm, $docNorm) === 0)
                : str_starts_with($appNorm, $docNorm);

            if ($matches) {
                $relative = substr($appNorm, strlen($docNorm));
                self::$baseUrl = rtrim($relative, '/');
                return self::$baseUrl;
            }
        }

        self::$baseUrl = '';
        return self::$baseUrl;
    }

    /**
     * Detecta si Apache procesó .htaccess con mod_rewrite (SetEnv APP_REWRITE_ENABLED 1).
     */
    public static function usePrettyUrls(): bool
    {
        return getenv('APP_REWRITE_ENABLED') === '1'
            || ($_SERVER['APP_REWRITE_ENABLED'] ?? '') === '1'
            || ($_SERVER['REDIRECT_APP_REWRITE_ENABLED'] ?? '') === '1';
    }

    /**
     * Genera una URL para una ruta MVC (ej. '/login', '/dashboard', '/monedas/ver/5')
     * usando URLs limpias si mod_rewrite está activo o fallback ?route=... si no lo está.
     */
    public static function to(string $route = '/'): string
    {
        // Si apunta a un archivo PHP físico existente (ej. legacy modules/... o install/index.php)
        $trimmed = ltrim($route, '/');
        if (str_contains($trimmed, '.php')) {
            return self::baseUrl() . '/' . $trimmed;
        }

        $parts = explode('?', $route, 2);
        $path  = '/' . ltrim($parts[0], '/');
        $query = $parts[1] ?? '';

        if (self::usePrettyUrls()) {
            $url = self::baseUrl() . ($path === '/' ? '/' : $path);
            return $query !== '' ? $url . '?' . $query : $url;
        }

        $params = ['route' => $path];
        if ($query !== '') {
            parse_str($query, $extra);
            $params = array_merge($params, $extra);
        }

        return self::baseUrl() . '/index.php?' . http_build_query($params);
    }

    /**
     * Genera la URL de un recurso estático dentro de /assets/.
     */
    public static function asset(string $path): string
    {
        return self::baseUrl() . '/assets/' . ltrim($path, '/');
    }

    /**
     * Genera la URL de un archivo público relativo a la raíz (ej. uploads/monedas/...).
     */
    public static function file(string $path): string
    {
        return self::baseUrl() . '/' . ltrim($path, '/');
    }

    /**
     * Escapa texto para impresión segura en HTML.
     */
    public static function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
