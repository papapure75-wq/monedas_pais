<?php
declare(strict_types=1);

namespace App\Core;

use App\Models\Usuario;

/**
 * Gestión centralizada de sesión, CSRF, roles, permisos y validación de cuenta activa.
 */
final class Auth
{
    private static bool $synced = false;

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);

            ini_set('session.use_strict_mode', '1');
            ini_set('session.use_only_cookies', '1');

            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'domain'   => '',
                'secure'   => $isHttps,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);

            session_start();
        }
    }

    /**
     * Matriz centralizada de permisos por rol.
     */
    public static function rolePermissionsMatrix(): array
    {
        return [
            'admin' => [
                '*' => true,
            ],
            'usuario' => [
                'dashboard.ver'       => true,
                'monedas.ver'         => true,
                'planillas.ver'       => true,
                'perfil.ver'          => true,
                'monedas.crear'       => false,
                'monedas.editar'      => false,
                'monedas.eliminar'    => false,
                'movimientos.crear'   => false,
                'catalogos.gestionar' => false,
                'usuarios.gestionar'  => false,
            ],
        ];
    }

    public static function isLoggedIn(): bool
    {
        self::startSession();
        return isset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['user_role'])
            && is_int($_SESSION['user_id']);
    }

    public static function currentUser(): ?array
    {
        if (!self::isLoggedIn()) {
            return null;
        }

        return [
            'id'   => $_SESSION['user_id'],
            'name' => $_SESSION['user_name'],
            'role' => $_SESSION['user_role'],
        ];
    }

    public static function hasRole(string $role): bool
    {
        return self::isLoggedIn() && $_SESSION['user_role'] === $role;
    }

    public static function isAdmin(): bool
    {
        return self::hasRole('admin');
    }

    public static function can(string $permiso): bool
    {
        if (!self::isLoggedIn()) {
            return false;
        }

        $role   = $_SESSION['user_role'];
        $matrix = self::rolePermissionsMatrix();

        if (!isset($matrix[$role])) {
            return false;
        }

        if (!empty($matrix[$role]['*'])) {
            return true;
        }

        return !empty($matrix[$role][$permiso]);
    }

    /**
     * Verifica contra MariaDB que el usuario en sesión siga activo y sincroniza su rol/nombre.
     */
    public static function syncActiveSessionUser(): void
    {
        if (self::$synced || !self::isLoggedIn()) {
            return;
        }
        self::$synced = true;

        $usuarioModel = new Usuario();
        $row = $usuarioModel->findActiveStatusById((int) $_SESSION['user_id']);

        if (!$row || (int) $row['activo'] !== 1) {
            self::logout();
            self::startSession();
            self::setFlash('danger', 'Tu cuenta ha sido suspendida o desactivada. Contacta a un administrador.');
            header('Location: ' . Url::to('/login'));
            exit;
        }

        $_SESSION['user_name'] = (string) $row['nombre'];
        $_SESSION['user_role'] = (string) $row['rol_nombre'];
    }

    public static function requireLogin(): void
    {
        if (!self::isLoggedIn()) {
            self::setFlash('warning', 'Debes iniciar sesión para acceder a esta sección.');
            header('Location: ' . Url::to('/login'));
            exit;
        }

        self::syncActiveSessionUser();
    }

    public static function requireRole(string $role): void
    {
        self::requireLogin();

        if (!self::hasRole($role)) {
            self::setFlash('danger', 'Acceso denegado: no tienes permisos suficientes para acceder a esa sección.');
            header('Location: ' . Url::to('/dashboard'));
            exit;
        }
    }

    public static function requireAdmin(): void
    {
        self::requireRole('admin');
    }

    public static function requirePermission(string $permiso): void
    {
        self::requireLogin();

        if (!self::can($permiso)) {
            self::setFlash('danger', 'Acceso denegado: tu rol actual no tiene permisos para realizar esta acción.');
            header('Location: ' . Url::to('/dashboard'));
            exit;
        }
    }

    public static function login(array $user): void
    {
        self::startSession();
        session_regenerate_id(true);
        $_SESSION['user_id']    = (int) $user['id'];
        $_SESSION['user_name']  = (string) $user['nombre'];
        $_SESSION['user_role']  = (string) $user['rol_nombre'];
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    public static function logout(): void
    {
        self::startSession();
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
        self::$synced = false;
    }

    public static function csrfToken(): string
    {
        self::startSession();
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    public static function csrfField(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . Url::e(self::csrfToken()) . '">';
    }

    public static function verifyCsrf(?string $token): bool
    {
        self::startSession();
        if (empty($_SESSION['csrf_token']) || !is_string($token) || $token === '') {
            return false;
        }

        return hash_equals($_SESSION['csrf_token'], $token);
    }

    public static function setFlash(string $type, string $message): void
    {
        self::startSession();
        $_SESSION['flashes'][] = [
            'type'    => $type,
            'message' => $message,
        ];
    }

    public static function getFlashes(): array
    {
        self::startSession();
        $flashes = $_SESSION['flashes'] ?? [];
        unset($_SESSION['flashes']);
        return is_array($flashes) ? $flashes : [];
    }
}
