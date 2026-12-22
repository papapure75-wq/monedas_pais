<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

$pdo         = getDB();
$hasUsers    = has_any_users($pdo);
$hasAdmin    = has_any_admin($pdo);
$isFirstBoot = !$hasUsers;

/**
 * Regla de seguridad:
 * - Si la tabla usuarios está vacía (primer arranque), permite registrar el primer Administrador libremente.
 * - Si ya existe al menos un administrador (o usuarios), bloquea el acceso público y exige sesión activa con rol 'admin'.
 */
if (!$isFirstBoot) {
    if (!is_logged_in()) {
        set_flash('warning', 'El registro público está deshabilitado. Inicia sesión como administrador para crear nuevas cuentas.');
        redirect('auth/login.php');
    }

    if (!is_admin()) {
        set_flash('danger', 'No tienes permisos para registrar nuevos administradores.');
        redirect('dashboard.php');
    }
}

$errors = [];
$nombre = '';
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken       = $_POST['csrf_token'] ?? null;
    $nombre          = trim((string) ($_POST['nombre'] ?? ''));
    $email           = trim((string) ($_POST['email'] ?? ''));
    $password        = (string) ($_POST['password'] ?? '');
    $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');

    // Revalidar condición de acceso en el POST
    $hasUsersNow = has_any_users($pdo);
    if ($hasUsersNow && !is_admin()) {
        set_flash('danger', 'Acceso denegado: ya existe un administrador registrado.');
        redirect('auth/login.php');
    }

    if (!verify_csrf_token(is_string($csrfToken) ? $csrfToken : null)) {
        $errors[] = 'Token de seguridad inválido o expirado. Recarga la página e inténtalo nuevamente.';
    } else {
        if (mb_strlen($nombre) < 3 || mb_strlen($nombre) > 120) {
            $errors[] = 'El nombre debe tener entre 3 y 120 caracteres.';
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 180) {
            $errors[] = 'Ingresa un correo electrónico válido.';
        }

        if (mb_strlen($password) < 8) {
            $errors[] = 'La contraseña debe tener al menos 8 caracteres.';
        }

        if ($password !== $passwordConfirm) {
            $errors[] = 'Las contraseñas no coinciden.';
        }

        if ($errors === []) {
            $normalizedEmail = mb_strtolower($email);

            // Verificar que el correo no esté registrado
            $checkStmt = $pdo->prepare('SELECT id FROM usuarios WHERE email = :email LIMIT 1');
            $checkStmt->execute([':email' => $normalizedEmail]);

            if ($checkStmt->fetch()) {
                $errors[] = 'Ya existe un usuario registrado con ese correo electrónico.';
            } else {
                // Obtener ID del rol 'admin'
                $roleStmt = $pdo->prepare('SELECT id FROM roles WHERE nombre = :role LIMIT 1');
                $roleStmt->execute([':role' => 'admin']);
                $adminRoleId = $roleStmt->fetchColumn();

                if ($adminRoleId === false) {
                    $errors[] = 'No se encontró el rol "admin" en la tabla roles. Verifica la importación de schema.sql.';
                } else {
                    $insertStmt = $pdo->prepare(
                        'INSERT INTO usuarios (rol_id, nombre, email, password_hash, activo)
                         VALUES (:rol_id, :nombre, :email, :password_hash, 1)'
                    );

                    $insertStmt->execute([
                        ':rol_id'        => (int) $adminRoleId,
                        ':nombre'        => $nombre,
                        ':email'         => $normalizedEmail,
                        ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
                    ]);

                    if ($isFirstBoot) {
                        set_flash('success', 'Primer administrador registrado correctamente. Ahora puedes iniciar sesión.');
                        redirect('auth/login.php');
                    }

                    set_flash('success', 'Nuevo administrador "' . $nombre . '" registrado correctamente.');
                    redirect('auth/register_admin.php');
                }
            }
        }
    }
}

$pageTitle    = $isFirstBoot ? 'Registro de Primer Administrador' : 'Registrar Nuevo Administrador';
$isAuthLayout = $isFirstBoot;
$activePage   = 'register_admin';

require __DIR__ . '/../includes/header.php';
?>

<?php if ($isFirstBoot): ?>
<div class="container py-5 min-vh-100 d-flex align-items-center justify-content-center">
    <div class="row justify-content-center w-100">
        <div class="col-12 col-sm-10 col-md-8 col-lg-5">
            <div class="card auth-card">
                <div class="card-body p-4 p-sm-5">
                    <div class="text-center mb-4">
                        <div class="auth-brand-badge mb-3">
                            <i class="bi bi-shield-lock"></i>
                        </div>
                        <h1 class="h4 fw-bold text-dark mb-1">Configuración Inicial</h1>
                        <p class="text-muted small mb-0">Crea la primera cuenta de Administrador del sistema</p>
                    </div>
<?php else: ?>
<div class="row justify-content-center">
    <div class="col-12 col-lg-7 col-xl-6">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
                <h1 class="h4 fw-bold mb-1">Registrar Nuevo Administrador</h1>
                <p class="text-muted small mb-0">Solo disponible para administradores con sesión activa.</p>
            </div>
            <a href="<?= e(url('dashboard.php')) ?>" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Volver
            </a>
        </div>

        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
<?php endif; ?>

                    <?php if ($errors !== []): ?>
                        <div class="alert alert-danger alert-dismissible fade show small" role="alert">
                            <ul class="mb-0 ps-3">
                                <?php foreach ($errors as $error): ?>
                                    <li><?= e($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="<?= e(url('auth/register_admin.php')) ?>" data-validate-form="register-admin" novalidate>
                        <?= csrf_field() ?>
                        <div data-form-alert></div>

                        <div class="mb-3">
                            <label for="nombre" class="form-label small fw-semibold">Nombre completo</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-person text-muted"></i></span>
                                <input
                                    type="text"
                                    class="form-control"
                                    id="nombre"
                                    name="nombre"
                                    value="<?= e($nombre) ?>"
                                    placeholder="Ej. Carlos Mendoza"
                                    maxlength="120"
                                    required
                                >
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label small fw-semibold">Correo electrónico</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-envelope text-muted"></i></span>
                                <input
                                    type="email"
                                    class="form-control"
                                    id="email"
                                    name="email"
                                    value="<?= e($email) ?>"
                                    placeholder="admin@ejemplo.com"
                                    maxlength="180"
                                    autocomplete="email"
                                    required
                                >
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label small fw-semibold">Contraseña</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-lock text-muted"></i></span>
                                <input
                                    type="password"
                                    class="form-control"
                                    id="password"
                                    name="password"
                                    placeholder="Mínimo 8 caracteres"
                                    autocomplete="new-password"
                                    required
                                >
                                <button
                                    type="button"
                                    class="btn btn-outline-secondary"
                                    data-toggle-password="password"
                                    aria-label="Mostrar u ocultar contraseña"
                                >
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="password_confirm" class="form-label small fw-semibold">Confirmar contraseña</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-lock-fill text-muted"></i></span>
                                <input
                                    type="password"
                                    class="form-control"
                                    id="password_confirm"
                                    name="password_confirm"
                                    placeholder="Repite la contraseña"
                                    autocomplete="new-password"
                                    required
                                >
                                <button
                                    type="button"
                                    class="btn btn-outline-secondary"
                                    data-toggle-password="password_confirm"
                                    aria-label="Mostrar u ocultar confirmación"
                                >
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-dark w-100 py-2 fw-semibold">
                            <i class="bi bi-shield-check me-1"></i>
                            <?= $isFirstBoot ? 'Crear Administrador Inicial' : 'Registrar Administrador' ?>
                        </button>
                    </form>

                    <?php if ($isFirstBoot): ?>
                        <div class="text-center mt-3">
                            <a href="<?= e(url('auth/login.php')) ?>" class="small text-decoration-none text-muted">
                                <i class="bi bi-arrow-left me-1"></i>Volver al inicio de sesión
                            </a>
                        </div>
                    <?php endif; ?>

<?php if ($isFirstBoot): ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php else: ?>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
