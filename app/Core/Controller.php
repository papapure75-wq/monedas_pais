<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Controlador base MVC con helpers de renderizado de vistas, redirección, JSON y flash.
 */
abstract class Controller
{
    /**
     * Renderiza una vista dentro de un layout (/app/Views/layouts/{layout}.php).
     */
    protected function view(string $vista, array $data = [], string $layout = 'main'): void
    {
        $viewsRoot  = dirname(__DIR__) . '/Views';
        $viewFile   = $viewsRoot . '/' . ltrim($vista, '/') . '.php';
        $layoutFile = $viewsRoot . '/layouts/' . $layout . '.php';

        if (!is_file($viewFile)) {
            throw new RuntimeException('Vista no encontrada: ' . $viewFile);
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $viewFile;
        $content = (string) ob_get_clean();

        if ($layout !== '' && is_file($layoutFile)) {
            require $layoutFile;
            return;
        }

        echo $content;
    }

    protected function redirect(string $ruta): never
    {
        header('Location: ' . Url::to($ruta));
        exit;
    }

    protected function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    protected function flash(string $tipo, string $mensaje): void
    {
        Auth::setFlash($tipo, $mensaje);
    }
}
