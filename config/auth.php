<?php
declare(strict_types=1);

/**
 * Helpers de sesión, autenticación, matriz de roles/permisos,
 * verificación de cuenta activa, protección CSRF y rutas centralizadas.
 */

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

/**
 * Matriz centralizada de permisos por rol.
 * Para habilitar o deshabilitar una capacidad al rol 'usuario', cambia su valor booleano.
 */
function role_permissions_matrix(): array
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
            // Desactivados por defecto (listos para habilitar cambiando a true):
            'monedas.crear'       => false,
            'monedas.editar'      => false,
            'monedas.eliminar'    => false,
            'movimientos.crear'   => false,
            'catalogos.gestionar' => false,
            'usuarios.gestionar'  => false,
        ],
    ];
}

/**
 * Detecta la ruta base del proyecto respecto a DOCUMENT_ROOT (compatible con Linux y Windows).
 */
function app_base_url(): string
{
    static $base = null;

    if ($base !== null) {
        return $base;
    }

    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath((string) $_SERVER['DOCUMENT_ROOT']) : false;
    $appRoot = realpath(__DIR__ . '/..');

    if ($docRoot !== false && $appRoot !== false) {
        $docNorm = rtrim(str_replace('\\', '/', $docRoot), '/');
        $appNorm = rtrim(str_replace('\\', '/', $appRoot), '/');

        $matches = (DIRECTORY_SEPARATOR === '\\')
            ? (stripos($appNorm, $docNorm) === 0)
            : str_starts_with($appNorm, $docNorm);

        if ($matches) {
            $relative = substr($appNorm, strlen($docNorm));
            $base = rtrim($relative, '/');
            return $base;
        }
    }

    $base = '';
    return $base;
}

if (!defined('BASE_URL')) {
    define('BASE_URL', app_base_url());
}

/**
 * Indica si la aplicación ya completó el instalador web.
 */
function is_app_installed(): bool
{
    return is_file(__DIR__ . '/db.local.php') && is_file(__DIR__ . '/installed.lock');
}

/**
 * Construye una URL absoluta relativa a la raíz del proyecto.
 */
function url(string $path = ''): string
{
    $cleanPath = '/' . ltrim($path, '/');
    return BASE_URL . $cleanPath;
}

/**
 * Redirige a una ruta interna del proyecto y detiene la ejecución.
 */
function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

/**
 * Escapa texto para impresión segura en HTML.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Verifica si existe una sesión autenticada válida.
 */
function is_logged_in(): bool
{
    return isset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['user_role'])
        && is_int($_SESSION['user_id']);
}

/**
 * Sincroniza la sesión actual con MariaDB (verifica activo = 1 y actualiza rol/nombre).
 * Si la cuenta fue desactivada mientras estaba conectada, destruye la sesión y redirige al login.
 */
function sync_active_session_user(): void
{
    static $synced = false;

    if ($synced || !is_logged_in()) {
        return;
    }
    $synced = true;

    require_once __DIR__ . '/db.php';
    $pdo = getDB();

    $stmt = $pdo->prepare(
        'SELECT u.id, u.nombre, u.activo, r.nombre AS rol_nombre
         FROM usuarios u
         INNER JOIN roles r ON r.id = u.rol_id
         WHERE u.id = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $_SESSION['user_id']]);
    $row = $stmt->fetch();

    if (!$row || (int) $row['activo'] !== 1) {
        logout_user();
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        set_flash('danger', 'Tu cuenta ha sido suspendida o desactivada. Contacta a un administrador.');
        redirect('auth/login.php');
    }

    $_SESSION['user_name'] = (string) $row['nombre'];
    $_SESSION['user_role'] = (string) $row['rol_nombre'];
}

/**
 * Retorna los datos del usuario en sesión o null.
 */
function current_user(): ?array
{
    if (!is_logged_in()) {
        return null;
    }

    return [
        'id'   => $_SESSION['user_id'],
        'name' => $_SESSION['user_name'],
        'role' => $_SESSION['user_role'],
    ];
}

/**
 * Comprueba si el usuario autenticado tiene un rol específico.
 */
function has_role(string $role): bool
{
    return is_logged_in() && $_SESSION['user_role'] === $role;
}

/**
 * Comprueba si el usuario autenticado es administrador.
 */
function is_admin(): bool
{
    return has_role('admin');
}

/**
 * Verifica si el usuario autenticado posee un permiso concreto según la matriz de roles.
 */
function can(string $permiso): bool
{
    if (!is_logged_in()) {
        return false;
    }

    $role   = $_SESSION['user_role'];
    $matrix = role_permissions_matrix();

    if (!isset($matrix[$role])) {
        return false;
    }

    if (!empty($matrix[$role]['*'])) {
        return true;
    }

    return !empty($matrix[$role][$permiso]);
}

/**
 * Protege una ruta exigiendo sesión activa y cuenta habilitada en MariaDB.
 */
function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('warning', 'Debes iniciar sesión para acceder a esta sección.');
        redirect('auth/login.php');
    }

    sync_active_session_user();
}

/**
 * Protege una ruta exigiendo un rol específico.
 */
function require_role(string $role): void
{
    require_login();

    if (!has_role($role)) {
        set_flash('danger', 'Acceso denegado: no tienes permisos suficientes para acceder a esa sección.');
        redirect('dashboard.php');
    }
}

/**
 * Protege una ruta exigiendo rol de administrador.
 */
function require_admin(): void
{
    require_role('admin');
}

/**
 * Protege una ruta o acción POST exigiendo un permiso específico.
 */
function require_permission(string $permiso): void
{
    require_login();

    if (!can($permiso)) {
        set_flash('danger', 'Acceso denegado: tu rol actual no tiene permisos para realizar esta acción.');
        redirect('dashboard.php');
    }
}

/**
 * Inicia la sesión del usuario tras validar credenciales.
 */
function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id']    = (int) $user['id'];
    $_SESSION['user_name']  = (string) $user['nombre'];
    $_SESSION['user_role']  = (string) $user['rol_nombre'];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/**
 * Cierra completamente la sesión actual.
 */
function logout_user(): void
{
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
}

/**
 * Obtiene o genera el token CSRF para la sesión actual.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Retorna el campo oculto HTML con el token CSRF.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Valida un token CSRF enviado por formulario POST.
 */
function verify_csrf_token(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || !is_string($token) || $token === '') {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Almacena un mensaje flash en sesión.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flashes'][] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Obtiene y limpia los mensajes flash pendientes.
 */
function get_flashes(): array
{
    $flashes = $_SESSION['flashes'] ?? [];
    unset($_SESSION['flashes']);
    return is_array($flashes) ? $flashes : [];
}

/**
 * Indica si existen usuarios registrados en la tabla usuarios.
 */
function has_any_users(PDO $pdo): bool
{
    $stmt = $pdo->query('SELECT COUNT(*) FROM usuarios');
    return (int) $stmt->fetchColumn() > 0;
}

/**
 * Indica si existe al menos un usuario con rol 'admin'.
 */
function has_any_admin(PDO $pdo): bool
{
    $sql = 'SELECT COUNT(*)
            FROM usuarios u
            INNER JOIN roles r ON r.id = u.rol_id
            WHERE r.nombre = :role';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':role' => 'admin']);
    return (int) $stmt->fetchColumn() > 0;
}
