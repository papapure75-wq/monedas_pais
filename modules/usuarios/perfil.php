<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';

require_login();

$pdo         = getDB();
$currentUser = current_user();
$userId      = (int) $currentUser['id'];

$stmt = $pdo->prepare(
    'SELECT u.id, u.nombre, u.email, u.password_hash, u.creado_en, r.nombre AS rol_nombre, r.descripcion AS rol_descripcion
     FROM usuarios u
     INNER JOIN roles r ON r.id = u.rol_id
     WHERE u.id = :id
     LIMIT 1'
);
$stmt->execute([':id' => $userId]);
$perfil = $stmt->fetch();

if (!$perfil) {
    logout_user();
    redirect('auth/login.php');
}

// Procesar formularios POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? null;
    $action    = (string) ($_POST['action'] ?? '');

    if (!verify_csrf_token(is_string($csrfToken) ? $csrfToken : null)) {
        set_flash('danger', 'Token de seguridad inválido o expirado. Inténtalo nuevamente.');
        redirect('modules/usuarios/perfil.php');
    }

    if ($action === 'update_profile') {
        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        $email  = mb_strtolower(trim((string) ($_POST['email'] ?? '')));

        if (mb_strlen($nombre) < 3 || mb_strlen($nombre) > 120) {
            set_flash('danger', 'El nombre debe tener entre 3 y 120 caracteres.');
            redirect('modules/usuarios/perfil.php');
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 180) {
            set_flash('danger', 'Ingresa un correo electrónico válido.');
            redirect('modules/usuarios/perfil.php');
        }

        $dupStmt = $pdo->prepare('SELECT id FROM usuarios WHERE email = :email AND id <> :id LIMIT 1');
        $dupStmt->execute([':email' => $email, ':id' => $userId]);
        if ($dupStmt->fetch()) {
            set_flash('danger', 'Ese correo electrónico ya está en uso por otra cuenta.');
            redirect('modules/usuarios/perfil.php');
        }

        $updStmt = $pdo->prepare('UPDATE usuarios SET nombre = :nombre, email = :email WHERE id = :id');
        $updStmt->execute([
            ':nombre' => $nombre,
            ':email'  => $email,
            ':id'     => $userId,
        ]);

        $_SESSION['user_name'] = $nombre;
        set_flash('success', 'Tus datos de perfil fueron actualizados correctamente.');
        redirect('modules/usuarios/perfil.php');
    }

    if ($action === 'change_password') {
        $currentPassword = (string) ($_POST['current_password'] ?? '');
        $newPassword     = (string) ($_POST['new_password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        if (!password_verify($currentPassword, (string) $perfil['password_hash'])) {
            set_flash('danger', 'La contraseña actual ingresada es incorrecta.');
            redirect('modules/usuarios/perfil.php');
        }
        if (mb_strlen($newPassword) < 8) {
            set_flash('danger', 'La nueva contraseña debe tener al menos 8 caracteres.');
            redirect('modules/usuarios/perfil.php');
        }
        if ($newPassword !== $confirmPassword) {
            set_flash('danger', 'La nueva contraseña y su confirmación no coinciden.');
            redirect('modules/usuarios/perfil.php');
        }

        $updStmt = $pdo->prepare('UPDATE usuarios SET password_hash = :hash WHERE id = :id');
        $updStmt->execute([
            ':hash' => password_hash($newPassword, PASSWORD_DEFAULT),
            ':id'   => $userId,
        ]);

        session_regenerate_id(true);
        set_flash('success', 'Tu contraseña ha sido actualizada correctamente.');
        redirect('modules/usuarios/perfil.php');
    }
}

// Estadísticas básicas del usuario
$monedasStmt = $pdo->prepare('SELECT COUNT(*) FROM monedas WHERE usuario_id = :id');
$monedasStmt->execute([':id' => $userId]);
$misMonedas = (int) $monedasStmt->fetchColumn();

$movStmt = $pdo->prepare('SELECT COUNT(*) FROM movimientos WHERE usuario_id = :id');
$movStmt->execute([':id' => $userId]);
$misMovimientos = (int) $movStmt->fetchColumn();

$pageTitle  = 'Mi Perfil';
$activePage = 'perfil';

require __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold text-dark mb-1">Mi Perfil</h1>
        <p class="text-muted mb-0">Consulta tu actividad y actualiza tus datos personales o contraseña.</p>
    </div>
    <span class="badge rounded-pill text-bg-dark px-3 py-2">
        <i class="bi bi-shield-check me-1 text-warning"></i>
        Rol: <?= e(ucfirst($perfil['rol_nombre'])) ?>
    </span>
</div>

<div class="row g-4">
    <!-- Tarjeta resumen de perfil -->
    <div class="col-12 col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-4 text-center">
                <div class="user-avatar mx-auto mb-3" style="width: 68px; height: 68px; font-size: 1.6rem;">
                    <?= e(mb_strtoupper(mb_substr($perfil['nombre'], 0, 1))) ?>
                </div>
                <h2 class="h5 fw-bold text-dark mb-1"><?= e($perfil['nombre']) ?></h2>
                <p class="text-muted small mb-3"><?= e($perfil['email']) ?></p>

                <div class="small text-muted mb-4">
                    Miembro desde el <strong><?= e(date('d/m/Y', strtotime((string) $perfil['creado_en']))) ?></strong>
                </div>

                <div class="row g-2 text-center">
                    <div class="col-6">
                        <div class="p-3 rounded-3 bg-light border">
                            <div class="h4 fw-bold text-dark mb-0"><?= number_format($misMonedas, 0, ',', '.') ?></div>
                            <div class="small text-muted">Monedas creadas</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 rounded-3 bg-light border">
                            <div class="h4 fw-bold text-dark mb-0"><?= number_format($misMovimientos, 0, ',', '.') ?></div>
                            <div class="small text-muted">Movimientos</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Formularios de edición y contraseña -->
    <div class="col-12 col-lg-8">
        <!-- Datos personales -->
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-white border-bottom py-3 px-4">
                <h2 class="h6 fw-bold mb-0">
                    <i class="bi bi-person-lines-fill me-2 text-primary"></i>Datos Personales
                </h2>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="<?= e(url('modules/usuarios/perfil.php')) ?>" data-validate-form="profile-update" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update_profile">
                    <div data-form-alert></div>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <label for="perfilNombre" class="form-label small fw-semibold">Nombre completo</label>
                            <input
                                type="text"
                                class="form-control"
                                id="perfilNombre"
                                name="nombre"
                                maxlength="120"
                                value="<?= e($perfil['nombre']) ?>"
                                required
                            >
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="perfilEmail" class="form-label small fw-semibold">Correo electrónico</label>
                            <input
                                type="email"
                                class="form-control"
                                id="perfilEmail"
                                name="email"
                                maxlength="180"
                                value="<?= e($perfil['email']) ?>"
                                required
                            >
                        </div>
                    </div>

                    <div class="text-end">
                        <button type="submit" class="btn btn-dark btn-sm px-4">
                            <i class="bi bi-check-lg me-1"></i>Guardar Datos
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Cambiar contraseña -->
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white border-bottom py-3 px-4">
                <h2 class="h6 fw-bold mb-0">
                    <i class="bi bi-shield-lock me-2 text-warning"></i>Cambiar Contraseña
                </h2>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="<?= e(url('modules/usuarios/perfil.php')) ?>" data-validate-form="profile-password" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="change_password">
                    <div data-form-alert></div>

                    <div class="mb-3">
                        <label for="currentPassword" class="form-label small fw-semibold">Contraseña actual</label>
                        <input type="password" class="form-control" id="currentPassword" name="current_password" required>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <label for="newPassword" class="form-label small fw-semibold">Nueva contraseña</label>
                            <input type="password" class="form-control" id="newPassword" name="new_password" placeholder="Mínimo 8 caracteres" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="confirmPassword" class="form-label small fw-semibold">Confirmar nueva contraseña</label>
                            <input type="password" class="form-control" id="confirmPassword" name="confirm_password" required>
                        </div>
                    </div>

                    <div class="text-end">
                        <button type="submit" class="btn btn-dark btn-sm px-4">
                            <i class="bi bi-key me-1"></i>Actualizar Contraseña
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
