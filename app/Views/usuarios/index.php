<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Url;
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold text-dark mb-1">Gestión de Usuarios</h1>
        <p class="text-muted mb-0">Administra cuentas, roles de acceso y estado de los usuarios del sistema.</p>
    </div>
    <button type="button" class="btn btn-dark d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#createUserModal">
        <i class="bi bi-person-plus"></i><span>Nuevo Usuario</span>
    </button>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white border-bottom py-3 px-4">
        <div class="row g-2 align-items-center">
            <div class="col-12 col-md-5 col-lg-4">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="search" id="searchUsuarios" class="form-control border-start-0" placeholder="Buscar por nombre o email..." data-users-search>
                </div>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <select id="filterRolUsuario" class="form-select form-select-sm" data-users-role-filter>
                    <option value="">Todos los roles</option>
                    <?php foreach ($roles as $r): ?>
                        <option value="<?= Url::e($r['nombre']) ?>"><?= Url::e(ucfirst($r['nombre'])) ?></option>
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
                <span class="text-muted small">Mostrando <strong id="usuariosCount"><?= count($usuarios) ?></strong> de <?= count($usuarios) ?> usuario(s)</span>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="usuariosTable">
            <thead class="table-light">
                <tr>
                    <th class="ps-4">Nombre</th><th>Email</th><th class="text-center">Rol</th>
                    <th class="text-center">Estado</th><th>Registro</th><th class="text-center">Monedas</th>
                    <th class="text-end pe-4" style="width: 195px;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($usuarios as $u): ?>
                    <?php
                    $isSelf     = ((int) $u['id'] === $currentUser['id']);
                    $isActivo   = ((int) $u['activo'] === 1);
                    $statusKey  = $isActivo ? 'activo' : 'inactivo';
                    $filterText = mb_strtolower($u['nombre'] . ' ' . $u['email']);
                    ?>
                    <tr data-user-row data-filter-text="<?= Url::e($filterText) ?>" data-filter-role="<?= Url::e($u['rol_nombre']) ?>" data-filter-status="<?= Url::e($statusKey) ?>">
                        <td class="ps-4">
                            <div class="fw-semibold text-dark">
                                <?= Url::e($u['nombre']) ?>
                                <?php if ($isSelf): ?><span class="badge rounded-pill text-bg-light border text-muted ms-1" style="font-size: 0.68rem;">Tú</span><?php endif; ?>
                            </div>
                        </td>
                        <td class="small text-muted"><?= Url::e($u['email']) ?></td>
                        <td class="text-center">
                            <?php if ($u['rol_nombre'] === 'admin'): ?>
                                <span class="badge rounded-pill text-bg-dark"><i class="bi bi-shield-fill me-1 text-warning"></i>Admin</span>
                            <?php else: ?>
                                <span class="badge rounded-pill text-bg-secondary"><i class="bi bi-person-fill me-1"></i>Usuario</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php if ($isActivo): ?>
                                <span class="badge rounded-pill text-bg-success bg-opacity-10 text-success border border-success border-opacity-25">Activo</span>
                            <?php else: ?>
                                <span class="badge rounded-pill text-bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25">Inactivo</span>
                            <?php endif; ?>
                        </td>
                        <td class="small text-muted text-nowrap"><?= Url::e(date('d/m/Y', strtotime((string) $u['creado_en']))) ?></td>
                        <td class="text-center"><span class="badge rounded-pill text-bg-light border text-dark"><?= number_format((int) $u['total_monedas'], 0, ',', '.') ?></span></td>
                        <td class="text-end pe-4">
                            <div class="btn-group btn-group-sm" role="group">
                                <button
                                    type="button" class="btn btn-outline-primary"
                                    data-bs-toggle="modal" data-bs-target="#editUserModal"
                                    data-id="<?= (int) $u['id'] ?>" data-nombre="<?= Url::e($u['nombre']) ?>"
                                    data-email="<?= Url::e($u['email']) ?>" data-rol-id="<?= (int) $u['rol_id'] ?>"
                                    data-is-self="<?= $isSelf ? '1' : '0' ?>" title="Editar usuario"
                                ><i class="bi bi-pencil-square"></i></button>
                                <button
                                    type="button" class="btn btn-outline-secondary"
                                    data-bs-toggle="modal" data-bs-target="#resetPassModal"
                                    data-id="<?= (int) $u['id'] ?>" data-nombre="<?= Url::e($u['nombre']) ?>"
                                    title="Restablecer contraseña"
                                ><i class="bi bi-key"></i></button>
                                <form method="POST" action="<?= Url::e(Url::to('/usuarios/estado')) ?>" class="d-inline">
                                    <?= Auth::csrfField() ?>
                                    <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                    <button
                                        type="submit"
                                        class="btn <?= $isActivo ? 'btn-outline-danger' : 'btn-outline-success' ?>"
                                        <?= $isSelf ? 'disabled' : '' ?>
                                        title="<?= $isSelf ? 'No puedes desactivar tu propia cuenta' : ($isActivo ? 'Desactivar cuenta' : 'Activar cuenta') ?>"
                                        onclick="<?= $isSelf ? '' : 'return confirm(\'¿Confirmas ' . ($isActivo ? 'desactivar' : 'activar') . ' la cuenta de ' . Url::e($u['nombre']) . '?\');' ?>"
                                    ><i class="bi <?= $isActivo ? 'bi-person-slash' : 'bi-person-check' ?>"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <tr class="d-none" id="usuariosEmptyRow"><td colspan="7" class="text-center py-4 text-muted">No se encontraron usuarios.</td></tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Crear Usuario -->
<div class="modal fade" id="createUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <form method="POST" action="<?= Url::e(Url::to('/usuarios/crear')) ?>" data-validate-form="user-create" novalidate>
                <?= Auth::csrfField() ?>
                <div class="modal-header border-bottom">
                    <h2 class="modal-title h5 fw-bold">Nuevo Usuario</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-4">
                    <div data-form-alert></div>
                    <div class="mb-3"><label for="newUserName" class="form-label small fw-semibold">Nombre completo *</label><input type="text" class="form-control" id="newUserName" name="nombre" maxlength="120" required></div>
                    <div class="mb-3"><label for="newUserEmail" class="form-label small fw-semibold">Correo electrónico *</label><input type="email" class="form-control" id="newUserEmail" name="email" maxlength="180" required></div>
                    <div class="mb-3">
                        <label for="newUserRole" class="form-label small fw-semibold">Rol *</label>
                        <select class="form-select" id="newUserRole" name="rol_id" required>
                            <?php foreach ($roles as $r): ?>
                                <option value="<?= (int) $r['id'] ?>" <?= $r['nombre'] === 'usuario' ? 'selected' : '' ?>><?= Url::e(ucfirst($r['nombre'])) ?> &mdash; <?= Url::e($r['descripcion'] ?? '') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3"><label for="newUserPass" class="form-label small fw-semibold">Contraseña *</label><input type="password" class="form-control" id="newUserPass" name="password" placeholder="Mínimo 8 caracteres" required></div>
                    <div class="mb-0"><label for="newUserPassConfirm" class="form-label small fw-semibold">Confirmar contraseña *</label><input type="password" class="form-control" id="newUserPassConfirm" name="password_confirm" required></div>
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
<div class="modal fade" id="editUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <form method="POST" action="<?= Url::e(Url::to('/usuarios/editar')) ?>" data-validate-form="user-edit" novalidate>
                <?= Auth::csrfField() ?>
                <input type="hidden" name="id" id="editUserId" value="">
                <div class="modal-header border-bottom">
                    <h2 class="modal-title h5 fw-bold">Editar Usuario</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-4">
                    <div data-form-alert></div>
                    <div class="mb-3"><label for="editUserName" class="form-label small fw-semibold">Nombre completo *</label><input type="text" class="form-control" id="editUserName" name="nombre" maxlength="120" required></div>
                    <div class="mb-3"><label for="editUserEmail" class="form-label small fw-semibold">Correo electrónico *</label><input type="email" class="form-control" id="editUserEmail" name="email" maxlength="180" required></div>
                    <div class="mb-0">
                        <label for="editUserRole" class="form-label small fw-semibold">Rol *</label>
                        <select class="form-select" id="editUserRole" name="rol_id" required>
                            <?php foreach ($roles as $r): ?><option value="<?= (int) $r['id'] ?>"><?= Url::e(ucfirst($r['nombre'])) ?></option><?php endforeach; ?>
                        </select>
                        <div class="form-text d-none text-warning" id="editUserSelfRoleNote">No puedes cambiar tu propio rol de Administrador.</div>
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
<div class="modal fade" id="resetPassModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <form method="POST" action="<?= Url::e(Url::to('/usuarios/password')) ?>" data-validate-form="user-reset-pass" novalidate>
                <?= Auth::csrfField() ?>
                <input type="hidden" name="id" id="resetPassUserId" value="">
                <div class="modal-header border-bottom">
                    <h2 class="modal-title h5 fw-bold">Restablecer Contraseña</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="small text-muted mb-3">Define una nueva contraseña para <strong class="text-dark" id="resetPassUserName"></strong>.</p>
                    <div data-form-alert></div>
                    <div class="mb-3"><label for="resetNewPass" class="form-label small fw-semibold">Nueva contraseña *</label><input type="password" class="form-control" id="resetNewPass" name="password" placeholder="Mínimo 8 caracteres" required></div>
                    <div class="mb-0"><label for="resetNewPassConfirm" class="form-label small fw-semibold">Confirmar contraseña *</label><input type="password" class="form-control" id="resetNewPassConfirm" name="password_confirm" required></div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-dark"><i class="bi bi-key me-1"></i>Actualizar Contraseña</button>
                </div>
            </form>
        </div>
    </div>
</div>
