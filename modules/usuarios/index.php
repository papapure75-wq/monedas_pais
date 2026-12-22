<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';

require_admin();

$pdo         = getDB();
$currentUser = current_user();

/**
 * Cuenta cuántos administradores activos existen, excluyendo opcionalmente un ID.
 */
$countActiveAdmins = static function (PDO $pdo, ?int $excludeId = null): int {
    $sql = "SELECT COUNT(*)
            FROM usuarios u
            INNER JOIN roles r ON r.id = u.rol_id
            WHERE r.nombre = 'admin' AND u.activo = 1";
    $params = [];
    if ($excludeId !== null) {
        $sql .= ' AND u.id <> :exclude_id';
        $params[':exclude_id'] = $excludeId;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
};

// Cargar roles disponibles
$roles = $pdo->query('SELECT id, nombre, descripcion FROM roles ORDER BY id ASC')->fetchAll();
$rolesById = [];
foreach ($roles as $r) {
    $rolesById[(int) $r['id']] = $r['nombre'];
}

// Procesar acciones POST con CSRF
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? null;
    $action    = (string) ($_POST['action'] ?? '');

    if (!verify_csrf_token(is_string($csrfToken) ? $csrfToken : null)) {
        set_flash('danger', 'Token de seguridad inválido o expirado. Inténtalo nuevamente.');
        redirect('modules/usuarios/index.php');
    }

    // 1. CREAR USUARIO
    if ($action === 'create') {
        $nombre          = trim((string) ($_POST['nombre'] ?? ''));
        $email           = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $rolId           = isset($_POST['rol_id']) && ctype_digit((string) $_POST['rol_id']) ? (int) $_POST['rol_id'] : 0;
        $password        = (string) ($_POST['password'] ?? '');
        $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');

        if (mb_strlen($nombre) < 3 || mb_strlen($nombre) > 120) {
            set_flash('danger', 'El nombre debe tener entre 3 y 120 caracteres.');
            redirect('modules/usuarios/index.php');
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 180) {
            set_flash('danger', 'Ingresa un correo electrónico válido.');
            redirect('modules/usuarios/index.php');
        }
        if (!isset($rolesById[$rolId])) {
            set_flash('danger', 'Selecciona un rol válido.');
            redirect('modules/usuarios/index.php');
        }
        if (mb_strlen($password) < 8) {
            set_flash('danger', 'La contraseña debe tener al menos 8 caracteres.');
            redirect('modules/usuarios/index.php');
        }
        if ($password !== $passwordConfirm) {
            set_flash('danger', 'Las contraseñas no coinciden.');
            redirect('modules/usuarios/index.php');
        }

        $dupStmt = $pdo->prepare('SELECT id FROM usuarios WHERE email = :email LIMIT 1');
        $dupStmt->execute([':email' => $email]);
        if ($dupStmt->fetch()) {
            set_flash('danger', 'Ya existe un usuario registrado con el correo "' . $email . '".');
            redirect('modules/usuarios/index.php');
        }

        $insStmt = $pdo->prepare(
            'INSERT INTO usuarios (rol_id, nombre, email, password_hash, activo)
             VALUES (:rol_id, :nombre, :email, :password_hash, 1)'
        );
        $insStmt->execute([
            ':rol_id'        => $rolId,
            ':nombre'        => $nombre,
            ':email'         => $email,
            ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);

        set_flash('success', 'Usuario "' . $nombre . '" (' . $rolesById[$rolId] . ') creado correctamente.');
        redirect('modules/usuarios/index.php');
    }

    // 2. EDITAR USUARIO
    if ($action === 'update') {
        $id     = isset($_POST['id']) && ctype_digit((string) $_POST['id']) ? (int) $_POST['id'] : 0;
        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        $email  = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $rolId  = isset($_POST['rol_id']) && ctype_digit((string) $_POST['rol_id']) ? (int) $_POST['rol_id'] : 0;

        if ($id <= 0) {
            set_flash('danger', 'Identificador de usuario inválido.');
            redirect('modules/usuarios/index.php');
        }
        if (mb_strlen($nombre) < 3 || mb_strlen($nombre) > 120) {
            set_flash('danger', 'El nombre debe tener entre 3 y 120 caracteres.');
            redirect('modules/usuarios/index.php');
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 180) {
            set_flash('danger', 'Ingresa un correo electrónico válido.');
            redirect('modules/usuarios/index.php');
        }
        if (!isset($rolesById[$rolId])) {
            set_flash('danger', 'Selecciona un rol válido.');
            redirect('modules/usuarios/index.php');
        }

        $targetStmt = $pdo->prepare(
            'SELECT u.id, u.activo, r.nombre AS rol_nombre
             FROM usuarios u
             INNER JOIN roles r ON r.id = u.rol_id
             WHERE u.id = :id LIMIT 1'
        );
        $targetStmt->execute([':id' => $id]);
        $target = $targetStmt->fetch();

        if (!$target) {
            set_flash('danger', 'El usuario seleccionado no existe.');
            redirect('modules/usuarios/index.php');
        }

        $newRoleName = $rolesById[$rolId];

        // Regla: el admin conectado no puede quitarse su propio rol admin
        if ($id === $currentUser['id'] && $newRoleName !== 'admin') {
            set_flash('danger', 'No puedes cambiar tu propio rol de Administrador.');
            redirect('modules/usuarios/index.php');
        }

        // Regla: el sistema nunca puede quedarse sin al menos un admin activo
        if ($target['rol_nombre'] === 'admin' && (int) $target['activo'] === 1 && $newRoleName !== 'admin') {
            if ($countActiveAdmins($pdo, $id) < 1) {
                set_flash('danger', 'No se puede cambiar el rol: debe existir al menos un administrador activo en el sistema.');
                redirect('modules/usuarios/index.php');
            }
        }

        $dupStmt = $pdo->prepare('SELECT id FROM usuarios WHERE email = :email AND id <> :id LIMIT 1');
        $dupStmt->execute([':email' => $email, ':id' => $id]);
        if ($dupStmt->fetch()) {
            set_flash('danger', 'El correo "' . $email . '" ya está registrado por otro usuario.');
            redirect('modules/usuarios/index.php');
        }

        $updStmt = $pdo->prepare(
            'UPDATE usuarios SET nombre = :nombre, email = :email, rol_id = :rol_id WHERE id = :id'
        );
        $updStmt->execute([
            ':nombre' => $nombre,
            ':email'  => $email,
            ':rol_id' => $rolId,
            ':id'     => $id,
        ]);

        if ($id === $currentUser['id']) {
            $_SESSION['user_name'] = $nombre;
        }

        set_flash('success', 'Usuario "' . $nombre . '" actualizado correctamente.');
        redirect('modules/usuarios/index.php');
    }

    // 3. RESTABLECER CONTRASEÑA
    if ($action === 'reset_password') {
        $id              = isset($_POST['id']) && ctype_digit((string) $_POST['id']) ? (int) $_POST['id'] : 0;
        $password        = (string) ($_POST['password'] ?? '');
        $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');

        if ($id <= 0) {
            set_flash('danger', 'Identificador de usuario inválido.');
            redirect('modules/usuarios/index.php');
        }
        if (mb_strlen($password) < 8) {
            set_flash('danger', 'La nueva contraseña debe tener al menos 8 caracteres.');
            redirect('modules/usuarios/index.php');
        }
        if ($password !== $passwordConfirm) {
            set_flash('danger', 'Las contraseñas no coinciden.');
            redirect('modules/usuarios/index.php');
        }

        $uStmt = $pdo->prepare('SELECT id, nombre FROM usuarios WHERE id = :id LIMIT 1');
        $uStmt->execute([':id' => $id]);
        $target = $uStmt->fetch();

        if (!$target) {
            set_flash('danger', 'El usuario seleccionado no existe.');
            redirect('modules/usuarios/index.php');
        }

        $updStmt = $pdo->prepare('UPDATE usuarios SET password_hash = :hash WHERE id = :id');
        $updStmt->execute([
            ':hash' => password_hash($password, PASSWORD_DEFAULT),
            ':id'   => $id,
        ]);

        set_flash('success', 'Contraseña restablecida correctamente para "' . $target['nombre'] . '".');
        redirect('modules/usuarios/index.php');
    }

    // 4. ACTIVAR / DESACTIVAR USUARIO
    if ($action === 'toggle_active') {
        $id = isset($_POST['id']) && ctype_digit((string) $_POST['id']) ? (int) $_POST['id'] : 0;

        if ($id <= 0) {
            set_flash('danger', 'Identificador de usuario inválido.');
            redirect('modules/usuarios/index.php');
        }

        if ($id === $currentUser['id']) {
            set_flash('danger', 'No puedes desactivar tu propia cuenta.');
            redirect('modules/usuarios/index.php');
        }

        $targetStmt = $pdo->prepare(
            'SELECT u.id, u.nombre, u.activo, r.nombre AS rol_nombre
             FROM usuarios u
             INNER JOIN roles r ON r.id = u.rol_id
             WHERE u.id = :id LIMIT 1'
        );
        $targetStmt->execute([':id' => $id]);
        $target = $targetStmt->fetch();

        if (!$target) {
            set_flash('danger', 'El usuario seleccionado no existe.');
            redirect('modules/usuarios/index.php');
        }

        $nuevoEstado = ((int) $target['activo'] === 1) ? 0 : 1;

        // Regla: nunca dejar el sistema sin al menos un admin activo
        if ($nuevoEstado === 0 && $target['rol_nombre'] === 'admin') {
            if ($countActiveAdmins($pdo, $id) < 1) {
                set_flash('danger', 'No se puede desactivar: debe quedar al menos un administrador activo.');
                redirect('modules/usuarios/index.php');
            }
        }

        $updStmt = $pdo->prepare('UPDATE usuarios SET activo = :activo WHERE id = :id');
        $updStmt->execute([
            ':activo' => $nuevoEstado,
            ':id'     => $id,
        ]);

        $estadoTexto = $nuevoEstado === 1 ? 'activada' : 'desactivada';
        set_flash('success', 'La cuenta de "' . $target['nombre'] . '" ha sido ' . $estadoTexto . '.');
        redirect('modules/usuarios/index.php');
    }

    set_flash('danger', 'Acción no reconocida.');
    redirect('modules/usuarios/index.php');
}

// Listado de usuarios con conteo de monedas registradas
$sql = 'SELECT
            u.id,
            u.rol_id,
            u.nombre,
            u.email,
            u.activo,
            u.creado_en,
            r.nombre AS rol_nombre,
            COUNT(m.id) AS total_monedas
        FROM usuarios u
        INNER JOIN roles r ON r.id = u.rol_id
        LEFT JOIN monedas m ON m.usuario_id = u.id
        GROUP BY u.id, u.rol_id, u.nombre, u.email, u.activo, u.creado_en, r.nombre
        ORDER BY u.activo DESC, u.nombre ASC';
$usuarios = $pdo->query($sql)->fetchAll();

$pageTitle  = 'Gestión de Usuarios';
$activePage = 'usuarios';

require __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold text-dark mb-1">Gestión de Usuarios</h1>
        <p class="text-muted mb-0">Administra cuentas, roles de acceso y estado de los usuarios del sistema.</p>
    </div>
    <button
        type="button"
        class="btn btn-dark d-inline-flex align-items-center gap-2"
        data-bs-toggle="modal"
        data-bs-target="#createUserModal"
    >
        <i class="bi bi-person-plus"></i>
        <span>Nuevo Usuario</span>
    </button>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white border-bottom py-3 px-4">
        <div class="row g-2 align-items-center">
            <div class="col-12 col-md-5 col-lg-4">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light border-end-0">
                        <i class="bi bi-search text-muted"></i>
                    </span>
                    <input
                        type="search"
                        id="searchUsuarios"
                        class="form-control border-start-0"
                        placeholder="Buscar por nombre o email..."
                        data-users-search
                    >
                </div>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <select id="filterRolUsuario" class="form-select form-select-sm" data-users-role-filter>
                    <option value="">Todos los roles</option>
                    <?php foreach ($roles as $r): ?>
                        <option value="<?= e($r['nombre']) ?>"><?= e(ucfirst($r['nombre'])) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2 col-lg-2">
                <select id="filterEstadoUsuario" class="form-select form-select-sm" data-users-status-filter>
                    <option value="">Todos los estados</option>
                    <option value="activo">Activos</option>
                    <option value="inactivo">Inactivos</option>
                </select>
            </div>
            <div class="col-12 col-md-2 col-lg-4 text-md-end">
                <span class="text-muted small">
                    Mostrando <strong id="usuariosCount"><?= count($usuarios) ?></strong> de <?= count($usuarios) ?> usuario(s)
                </span>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="usuariosTable">
            <thead class="table-light">
                <tr>
                    <th class="ps-4">Nombre</th>
                    <th>Email</th>
                    <th class="text-center">Rol</th>
                    <th class="text-center">Estado</th>
                    <th>Registro</th>
                    <th class="text-center">Monedas</th>
                    <th class="text-end pe-4" style="width: 195px;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($usuarios as $u): ?>
                    <?php
                    $isSelf   = ((int) $u['id'] === $currentUser['id']);
                    $isActivo = ((int) $u['activo'] === 1);
                    $statusKey = $isActivo ? 'activo' : 'inactivo';
                    $filterText = mb_strtolower($u['nombre'] . ' ' . $u['email']);
                    ?>
                    <tr
                        data-user-row
                        data-filter-text="<?= e($filterText) ?>"
                        data-filter-role="<?= e($u['rol_nombre']) ?>"
                        data-filter-status="<?= e($statusKey) ?>"
                    >
                        <td class="ps-4">
                            <div class="fw-semibold text-dark">
                                <?= e($u['nombre']) ?>
                                <?php if ($isSelf): ?>
                                    <span class="badge rounded-pill text-bg-light border text-muted ms-1" style="font-size: 0.68rem;">Tú</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="small text-muted"><?= e($u['email']) ?></td>
                        <td class="text-center">
                            <?php if ($u['rol_nombre'] === 'admin'): ?>
                                <span class="badge rounded-pill text-bg-dark">
                                    <i class="bi bi-shield-fill me-1 text-warning"></i>Admin
                                </span>
                            <?php else: ?>
                                <span class="badge rounded-pill text-bg-secondary">
                                    <i class="bi bi-person-fill me-1"></i>Usuario
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php if ($isActivo): ?>
                                <span class="badge rounded-pill text-bg-success bg-opacity-10 text-success border border-success border-opacity-25">
                                    Activo
                                </span>
                            <?php else: ?>
                                <span class="badge rounded-pill text-bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25">
                                    Inactivo
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="small text-muted text-nowrap">
                            <?= e(date('d/m/Y', strtotime((string) $u['creado_en']))) ?>
                        </td>
                        <td class="text-center">
                            <span class="badge rounded-pill text-bg-light border text-dark">
                                <?= number_format((int) $u['total_monedas'], 0, ',', '.') ?>
                            </span>
                        </td>
                        <td class="text-end pe-4">
                            <div class="btn-group btn-group-sm" role="group">
                                <button
                                    type="button"
                                    class="btn btn-outline-primary"
                                    data-bs-toggle="modal"
                                    data-bs-target="#editUserModal"
                                    data-id="<?= (int) $u['id'] ?>"
                                    data-nombre="<?= e($u['nombre']) ?>"
                                    data-email="<?= e($u['email']) ?>"
                                    data-rol-id="<?= (int) $u['rol_id'] ?>"
                                    data-is-self="<?= $isSelf ? '1' : '0' ?>"
                                    title="Editar usuario"
                                >
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                                <button
                                    type="button"
                                    class="btn btn-outline-secondary"
                                    data-bs-toggle="modal"
                                    data-bs-target="#resetPassModal"
                                    data-id="<?= (int) $u['id'] ?>"
                                    data-nombre="<?= e($u['nombre']) ?>"
                                    title="Restablecer contraseña"
                                >
                                    <i class="bi bi-key"></i>
                                </button>
                                <form method="POST" action="<?= e(url('modules/usuarios/index.php')) ?>" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle_active">
                                    <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                    <button
                                        type="submit"
                                        class="btn <?= $isActivo ? 'btn-outline-danger' : 'btn-outline-success' ?>"
                                        <?= $isSelf ? 'disabled' : '' ?>
                                        title="<?= $isSelf ? 'No puedes desactivar tu propia cuenta' : ($isActivo ? 'Desactivar cuenta' : 'Activar cuenta') ?>"
                                        onclick="<?= $isSelf ? '' : 'return confirm(\'¿Confirmas ' . ($isActivo ? 'desactivar' : 'activar') . ' la cuenta de ' . e($u['nombre']) . '?\');' ?>"
                                    >
                                        <i class="bi <?= $isActivo ? 'bi-person-slash' : 'bi-person-check' ?>"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <tr class="d-none" id="usuariosEmptyRow">
                    <td colspan="7" class="text-center py-4 text-muted">
                        No se encontraron usuarios con los filtros seleccionados.
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Crear Usuario -->
<div class="modal fade" id="createUserModal" tabindex="-1" aria-labelledby="createUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <form method="POST" action="<?= e(url('modules/usuarios/index.php')) ?>" data-validate-form="user-create" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="create">

                <div class="modal-header border-bottom">
                    <h2 class="modal-title h5 fw-bold" id="createUserModalLabel">Nuevo Usuario</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body p-4">
                    <div data-form-alert></div>

                    <div class="mb-3">
                        <label for="newUserName" class="form-label small fw-semibold">Nombre completo <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="newUserName" name="nombre" maxlength="120" required>
                    </div>

                    <div class="mb-3">
                        <label for="newUserEmail" class="form-label small fw-semibold">Correo electrónico <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" id="newUserEmail" name="email" maxlength="180" required>
                    </div>

                    <div class="mb-3">
                        <label for="newUserRole" class="form-label small fw-semibold">Rol <span class="text-danger">*</span></label>
                        <select class="form-select" id="newUserRole" name="rol_id" required>
                            <?php foreach ($roles as $r): ?>
                                <option value="<?= (int) $r['id'] ?>" <?= $r['nombre'] === 'usuario' ? 'selected' : '' ?>>
                                    <?= e(ucfirst($r['nombre'])) ?> &mdash; <?= e($r['descripcion'] ?? '') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="newUserPass" class="form-label small fw-semibold">Contraseña <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" id="newUserPass" name="password" placeholder="Mínimo 8 caracteres" required>
                    </div>

                    <div class="mb-0">
                        <label for="newUserPassConfirm" class="form-label small fw-semibold">Confirmar contraseña <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" id="newUserPassConfirm" name="password_confirm" required>
                    </div>
                </div>

                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-dark"><i class="bi bi-check-lg me-1"></i>Crear Usuario</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Editar Usuario -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <form method="POST" action="<?= e(url('modules/usuarios/index.php')) ?>" data-validate-form="user-edit" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" id="editUserId" value="">

                <div class="modal-header border-bottom">
                    <h2 class="modal-title h5 fw-bold" id="editUserModalLabel">Editar Usuario</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body p-4">
                    <div data-form-alert></div>

                    <div class="mb-3">
                        <label for="editUserName" class="form-label small fw-semibold">Nombre completo <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="editUserName" name="nombre" maxlength="120" required>
                    </div>

                    <div class="mb-3">
                        <label for="editUserEmail" class="form-label small fw-semibold">Correo electrónico <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" id="editUserEmail" name="email" maxlength="180" required>
                    </div>

                    <div class="mb-0">
                        <label for="editUserRole" class="form-label small fw-semibold">Rol <span class="text-danger">*</span></label>
                        <select class="form-select" id="editUserRole" name="rol_id" required>
                            <?php foreach ($roles as $r): ?>
                                <option value="<?= (int) $r['id'] ?>"><?= e(ucfirst($r['nombre'])) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text d-none text-warning" id="editUserSelfRoleNote">
                            No puedes cambiar tu propio rol de Administrador.
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-dark"><i class="bi bi-check-lg me-1"></i>Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Restablecer Contraseña -->
<div class="modal fade" id="resetPassModal" tabindex="-1" aria-labelledby="resetPassModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <form method="POST" action="<?= e(url('modules/usuarios/index.php')) ?>" data-validate-form="user-reset-pass" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="id" id="resetPassUserId" value="">

                <div class="modal-header border-bottom">
                    <h2 class="modal-title h5 fw-bold" id="resetPassModalLabel">Restablecer Contraseña</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body p-4">
                    <p class="small text-muted mb-3">
                        Define una nueva contraseña para <strong class="text-dark" id="resetPassUserName"></strong>.
                    </p>
                    <div data-form-alert></div>

                    <div class="mb-3">
                        <label for="resetNewPass" class="form-label small fw-semibold">Nueva contraseña <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" id="resetNewPass" name="password" placeholder="Mínimo 8 caracteres" required>
                    </div>

                    <div class="mb-0">
                        <label for="resetNewPassConfirm" class="form-label small fw-semibold">Confirmar contraseña <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" id="resetNewPassConfirm" name="password_confirm" required>
                    </div>
                </div>

                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-dark"><i class="bi bi-key me-1"></i>Actualizar Contraseña</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
