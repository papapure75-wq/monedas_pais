<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Url;
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold text-navy mb-1">Mi Perfil</h1>
        <p class="text-muted mb-0">Consulta tu actividad y actualiza tus datos personales o contraseña.</p>
    </div>
    <span class="badge rounded-pill badge-cs-navy px-3 py-2">
        <i class="bi bi-shield-check me-1 text-gold"></i>Rol: <?= Url::e(ucfirst($perfil['rol_nombre'])) ?>
    </span>
</div>

<div class="row g-4">
    <div class="col-12 col-lg-4">
        <div class="cs-card h-100">
            <div class="card-body p-4 text-center">
                <div class="user-avatar mx-auto mb-3" style="width: 72px; height: 72px; font-size: 1.7rem;">
                    <?= Url::e(mb_strtoupper(mb_substr($perfil['nombre'], 0, 1))) ?>
                </div>
                <h2 class="h5 fw-bold text-navy mb-1"><?= Url::e($perfil['nombre']) ?></h2>
                <p class="text-muted small mb-3"><?= Url::e($perfil['email']) ?></p>
                <div class="small text-muted mb-4">Miembro desde el <strong class="text-navy"><?= Url::e(date('d/m/Y', strtotime((string) $perfil['creado_en']))) ?></strong></div>
                <div class="row g-2 text-center">
                    <div class="col-6">
                        <div class="p-3 rounded-4 border" style="background: var(--cs-navy-tint);">
                            <div class="h4 fw-bold text-navy mb-0"><?= number_format($misMonedas, 0, ',', '.') ?></div>
                            <div class="small text-muted">Monedas creadas</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 rounded-4 border" style="background: var(--cs-gold-tint);">
                            <div class="h4 fw-bold text-navy mb-0"><?= number_format($misPiezas, 0, ',', '.') ?></div>
                            <div class="small text-muted">Piezas totales</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-8">
        <div class="cs-card mb-4">
            <div class="card-header bg-transparent border-bottom py-3 px-4">
                <h2 class="h6 fw-bold text-navy mb-0"><i class="bi bi-person-lines-fill me-2 text-gold"></i>Datos Personales</h2>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="<?= Url::e(Url::to('/perfil/actualizar')) ?>" data-validate-form="profile-update" novalidate>
                    <?= Auth::csrfField() ?>
                    <div data-form-alert></div>
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <label for="perfilNombre" class="form-label small fw-semibold text-navy">Nombre completo</label>
                            <input type="text" class="form-control" id="perfilNombre" name="nombre" maxlength="120" value="<?= Url::e($perfil['nombre']) ?>" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="perfilEmail" class="form-label small fw-semibold text-navy">Correo electrónico</label>
                            <input type="email" class="form-control" id="perfilEmail" name="email" maxlength="180" value="<?= Url::e($perfil['email']) ?>" required>
                        </div>
                    </div>
                    <div class="text-end"><button type="submit" class="btn btn-cs-navy btn-sm px-4"><i class="bi bi-check-lg me-1"></i>Guardar Datos</button></div>
                </form>
            </div>
        </div>

        <div class="cs-card">
            <div class="card-header bg-transparent border-bottom py-3 px-4">
                <h2 class="h6 fw-bold text-navy mb-0"><i class="bi bi-shield-lock me-2 text-gold"></i>Cambiar Contraseña</h2>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="<?= Url::e(Url::to('/perfil/password')) ?>" data-validate-form="profile-password" novalidate>
                    <?= Auth::csrfField() ?>
                    <div data-form-alert></div>
                    <div class="mb-3">
                        <label for="currentPassword" class="form-label small fw-semibold text-navy">Contraseña actual</label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="currentPassword" name="current_password" required>
                            <button class="btn btn-outline-secondary" type="button" data-toggle-password="currentPassword" aria-label="Mostrar contraseña"><i class="bi bi-eye"></i></button>
                        </div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <label for="newPassword" class="form-label small fw-semibold text-navy">Nueva contraseña</label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="newPassword" name="new_password" placeholder="Mínimo 8 caracteres" required>
                                <button class="btn btn-outline-secondary" type="button" data-toggle-password="newPassword" aria-label="Mostrar contraseña"><i class="bi bi-eye"></i></button>
                            </div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="confirmPassword" class="form-label small fw-semibold text-navy">Confirmar nueva contraseña</label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="confirmPassword" name="confirm_password" required>
                                <button class="btn btn-outline-secondary" type="button" data-toggle-password="confirmPassword" aria-label="Mostrar contraseña"><i class="bi bi-eye"></i></button>
                            </div>
                        </div>
                    </div>
                    <div class="text-end"><button type="submit" class="btn btn-cs-gold btn-sm px-4"><i class="bi bi-key me-1"></i>Actualizar Contraseña</button></div>
                </form>
            </div>
        </div>
    </div>
</div>
