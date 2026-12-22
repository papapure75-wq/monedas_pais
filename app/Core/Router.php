<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Enrutador HTTP (GET y POST) con soporte de parámetros dinámicos ({id})
 * y compatibilidad automática con subcarpetas y fallback ?route=...
 */
final class Router
{
    /** @var array<string, array<int, array{pattern: string, regex: string, handler: array{0: class-string, 1: string}}>> */
    private array $routes = [
        'GET'  => [],
        'POST' => [],
    ];

    public function get(string $pattern, array $handler): void
    {
        $this->add('GET', $pattern, $handler);
    }

    public function post(string $pattern, array $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    private function add(string $method, string $pattern, array $handler): void
    {
        $normalized = '/' . trim($pattern, '/');
        if ($normalized !== '/') {
            $normalized = rtrim($normalized, '/');
        }

        $regex = preg_replace('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', '(?P<$1>[^/]+)', $normalized);
        $regex = '#^' . $regex . '$#';

        $this->routes[$method][] = [
            'pattern' => $normalized,
            'regex'   => $regex,
            'handler' => $handler,
        ];
    }

    /**
     * Resuelve la ruta actual (desde ?route=... o desde REQUEST_URI) y ejecuta el controlador.
     */
    public function dispatch(): void
    {
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if ($method === 'HEAD') {
            $method = 'GET';
        }

        $path = $this->resolveCurrentPath();

        foreach ($this->routes[$method] ?? [] as $route) {
            if (preg_match($route['regex'], $path, $matches) === 1) {
                $params = [];
                foreach ($matches as $key => $value) {
                    if (is_string($key)) {
                        $params[$key] = $value;
                    }
                }

                [$controllerClass, $action] = $route['handler'];
                $controller = new $controllerClass();
                call_user_func_array([$controller, $action], array_values($params));
                return;
            }
        }

        $this->renderNotFound($path);
    }

    private function resolveCurrentPath(): string
    {
        if (isset($_GET['route']) && is_string($_GET['route']) && $_GET['route'] !== '') {
            $raw = $_GET['route'];
        } else {
            $uri  = (string) ($_SERVER['REQUEST_URI'] ?? '/');
            $raw  = (string) parse_url($uri, PHP_URL_PATH);
            $base = Url::baseUrl();

            if ($base !== '' && str_starts_with($raw, $base)) {
                $raw = substr($raw, strlen($base));
            }

            if (str_starts_with($raw, '/index.php')) {
                $raw = substr($raw, strlen('/index.php'));
            }
        }

        $normalized = '/' . trim($raw, '/');
        return $normalized === '' ? '/' : $normalized;
    }

    private function renderNotFound(string $path): void
    {
        http_response_code(404);
        echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
            . '<title>404 | Página no encontrada</title>'
            . '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">'
            . '</head><body class="bg-light d-flex align-items-center min-vh-100">'
            . '<div class="container"><div class="row justify-content-center"><div class="col-md-6 text-center">'
            . '<div class="card border-0 shadow-sm rounded-4 p-5">'
            . '<h1 class="display-5 fw-bold text-dark mb-2">404</h1>'
            . '<p class="text-muted mb-4">La ruta <code>' . Url::e($path) . '</code> no existe.</p>'
            . '<a href="' . Url::e(Url::to('/dashboard')) . '" class="btn btn-dark">Volver al inicio</a>'
            . '</div></div></div></div></body></html>';
    }
}
