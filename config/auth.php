<?php
declare(strict_types=1);

/**
 * Capa de compatibilidad temporal hacia App\Core\Auth y App\Core\Url
 * para los módulos heredados (/modules/*, /install/*) durante la Etapa 1 MVC.
 */

require_once __DIR__ . '/app.php';
require_once __DIR__ . '/../app/Core/Autoloader.php';

use App\Core\Auth;
use App\Core\Autoloader;
use App\Core\Database;
use App\Core\Url;

Autoloader::register();
Auth::startSession();

if (!defined('BASE_URL')) {
    define('BASE_URL', Url::baseUrl());
}

function role_permissions_matrix(): array { return Auth::rolePermissionsMatrix(); }
function app_base_url(): string { return Url::baseUrl(); }
function is_app_installed(): bool { return Database::isInstalled(); }

function url(string $path = ''): string
{
    $trimmed = ltrim($path, '/');
    if ($trimmed === '' || $trimmed === 'dashboard.php') {
        return Url::to('/dashboard');
    }
    if ($trimmed === 'auth/login.php') {
        return Url::to('/login');
    }
    if ($trimmed === 'auth/logout.php') {
        return Url::to('/logout');
    }
    if ($trimmed === 'auth/register_admin.php') {
        return Url::to('/register-admin');
    }
    if (str_starts_with($trimmed, 'assets/') || str_starts_with($trimmed, 'uploads/') || str_contains($trimmed, '.php')) {
        return Url::file($trimmed);
    }
    return Url::to('/' . $trimmed);
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function e(?string $value): string { return Url::e($value); }
function is_logged_in(): bool { return Auth::isLoggedIn(); }
function sync_active_session_user(): void { Auth::syncActiveSessionUser(); }
function current_user(): ?array { return Auth::currentUser(); }
function has_role(string $role): bool { return Auth::hasRole($role); }
function is_admin(): bool { return Auth::isAdmin(); }
function can(string $permiso): bool { return Auth::can($permiso); }
function require_login(): void { Auth::requireLogin(); }
function require_role(string $role): void { Auth::requireRole($role); }
function require_admin(): void { Auth::requireAdmin(); }
function require_permission(string $permiso): void { Auth::requirePermission($permiso); }
function login_user(array $user): void { Auth::login($user); }
function logout_user(): void { Auth::logout(); }
function csrf_token(): string { return Auth::csrfToken(); }
function csrf_field(): string { return Auth::csrfField(); }
function verify_csrf_token(?string $token): bool { return Auth::verifyCsrf($token); }
function set_flash(string $type, string $message): void { Auth::setFlash($type, $message); }
function get_flashes(): array { return Auth::getFlashes(); }

function has_any_users(PDO $pdo): bool
{
    return (int) $pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn() > 0;
}

function has_any_admin(PDO $pdo): bool
{
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM usuarios u INNER JOIN roles r ON r.id = u.rol_id WHERE r.nombre = 'admin'");
    $stmt->execute();
    return (int) $stmt->fetchColumn() > 0;
}
