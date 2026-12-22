<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$pdo = getDB();
$isFirstBoot = !has_any_users($pdo);
$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? null;
    $email     = trim((string) ($_POST['email'] ?? ''));
    $password  = (string) ($_POST['password'] ?? '');

    if (!verify_csrf_token(is_string($csrfToken) ? $csrfToken : null)) {
        $errors[] = 'Token de seguridad inválido o expirado. Recarga la página e inténtalo nuevamente.';
    } else {
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Ingresa un correo electrónico válido.';
        }

        if ($password === '') {
            $errors[] = 'Ingresa tu contraseña.';
        }

        if ($errors === []) {
            $sql = 'SELECT u.id, u.nombre, u.email, u.password_hash, u.activo, r.nombre AS rol_nombre
                    FROM usuarios u
                    INNER JOIN roles r ON r.id = u.rol_id
                    WHERE u.email = :email
                    LIMIT 1';
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':email' => mb_strtolower($email)]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($password, (string) $user['password_hash'])) {
                $errors[] = 'Correo electrónico o contraseña incorrectos.';
            } elseif ((int) $user['activo'] !== 1) {
                $errors[] = 'Tu cuenta se encuentra suspendida o inactiva. Contacta a un administrador.';
            } else {
                login_user($user);
                set_flash('success', 'Bienvenido de nuevo, ' . $user['nombre'] . '.');
                redirect('dashboard.php');
            }
        }
    }
}

$pageTitle    = 'Iniciar Sesión';
$isAuthLayout = true;
require __DIR__ . '/../includes/header.php';
?>

<div class="container py-5 min-vh-100 d-flex align-items-center justify-content-center">
    <div class="row justify-content-center w-100">
        <div class="col-12 col-sm-10 col-md-7 col-lg-5 col-xl-4">
            <div class="card auth-card">
                <div class="card-body p-4 p-sm-5">
                    <div class="text-center mb-4">
                        <div class="auth-brand-badge mb-3">
                            <i class="bi bi-coin"></i>
                        </div>
                        <h1 class="h4 fw-bold text-dark mb-1">NumisControl</h1>
                        <p class="text-muted small mb-0">Sistema de Administración y Control Numismático</p>
                    </div>

                    <?php foreach (get_flashes() as $flash): ?>
                        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show small" role="alert">
                            <?= e($flash['message']) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                        </div>
                    <?php endforeach; ?>

                    <?php if ($isFirstBoot): ?>
                        <div class="alert alert-info small" role="alert">
                            <div class="fw-semibold mb-1">
                                <i class="bi bi-info-circle-fill me-1"></i>
                                Primer arranque detectado
                            </div>
                            <p class="mb-2">Aún no existen usuarios registrados en el sistema.</p>
                            <a href="<?= e(url('auth/register_admin.php')) ?>" class="btn btn-sm btn-primary w-100">
                                <i class="bi bi-shield-plus me-1"></i>
                                Registrar Primer Administrador
                            </a>
                        </div>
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

                    <form method="POST" action="<?= e(url('auth/login.php')) ?>" data-validate-form="login" novalidate>
                        <?= csrf_field() ?>
                        <div data-form-alert></div>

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
                                    autocomplete="email"
                                    required
                                >
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="password" class="form-label small fw-semibold">Contraseña</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-lock text-muted"></i></span>
                                <input
                                    type="password"
                                    class="form-control"
                                    id="password"
                                    name="password"
                                    placeholder="••••••••"
                                    autocomplete="current-password"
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

                        <button type="submit" class="btn btn-dark w-100 py-2 fw-semibold">
                            <i class="bi bi-box-arrow-in-right me-1"></i>
                            Iniciar Sesión
                        </button>
                    </form>
                </div>
            </div>

            <p class="text-center text-secondary small mt-4 mb-0">
                &copy; <?= date('Y') ?> NumisControl &middot; Fase 1
            </p>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
