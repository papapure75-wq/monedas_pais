<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Url;
?>
<?php if ($isFirstBoot): ?>
<div class="container py-4 py-md-5 min-vh-100 d-flex align-items-center justify-content-center">
    <div class="row justify-content-center w-100">
        <div class="col-12 col-lg-10 col-xl-9">
            <div class="auth-split-card row g-0 cs-fade-up">
                <div class="col-12 col-md-5 auth-split-brand p-4 p-md-5 d-flex flex-column justify-content-center align-items-center text-center">
                    <img src="<?= Url::e(Url::asset('img/emblema-currensearch.png?v=' . APP_ASSET_VERSION)) ?>" alt="<?= Url::e(APP_NAME) ?>" class="auth-emblem shadow mb-3">
                    <img src="<?= Url::e(Url::asset('img/logo-currensearch.png?v=' . APP_ASSET_VERSION)) ?>" alt="<?= Url::e(APP_NAME) ?>" class="auth-logo mb-3">
                    <hr class="cs-gold-divider w-75 my-2">
                    <p class="small text-white-50 mt-2 mb-0">Configuración inicial: crea la cuenta de Administrador principal.</p>
                </div>
                <div class="col-12 col-md-7 p-4 p-sm-5 bg-white">
                    <h1 class="h3 fw-bold mb-1" style="color: var(--cs-navy);">Primer Administrador</h1>
                    <p class="text-muted small mb-4">Esta cuenta tendrá control total de tu colección y usuarios.</p>
<?php else: ?>
<div class="row justify-content-center">
    <div class="col-12 col-lg-7 col-xl-6">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
                <h1 class="h3 fw-bold mb-1" style="color: var(--cs-navy);">Registrar Nuevo Administrador</h1>
                <p class="text-muted small mb-0">Solo disponible para administradores con sesión activa.</p>
            </div>
            <a href="<?= Url::e(Url::to('/dashboard')) ?>" class="btn btn-sm btn-cs-outline-navy"><i class="bi bi-arrow-left me-1"></i>Volver</a>
        </div>
        <div class="cs-card p-4">
<?php endif; ?>

                    <?php if ($errors !== []): ?>
                        <div class="alert alert-danger alert-dismissible fade show small" role="alert">
                            <ul class="mb-0 ps-3">
                                <?php foreach ($errors as $error): ?><li><?= Url::e($error) ?></li><?php endforeach; ?>
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="<?= Url::e(Url::to('/register-admin')) ?>" data-validate-form="register-admin" novalidate>
                        <?= Auth::csrfField() ?>
                        <div data-form-alert></div>

                        <div class="mb-3">
                            <label for="nombre" class="form-label small fw-semibold">Nombre completo</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-person text-muted"></i></span>
                                <input type="text" class="form-control" id="nombre" name="nombre" value="<?= Url::e($nombre) ?>" maxlength="120" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label small fw-semibold">Correo electrónico</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-envelope text-muted"></i></span>
                                <input type="email" class="form-control" id="email" name="email" value="<?= Url::e($email) ?>" maxlength="180" autocomplete="email" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label small fw-semibold">Contraseña</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-lock text-muted"></i></span>
                                <input type="password" class="form-control" id="password" name="password" placeholder="Mínimo 8 caracteres" autocomplete="new-password" required>
                                <button type="button" class="btn btn-outline-secondary" data-toggle-password="password"><i class="bi bi-eye"></i></button>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="password_confirm" class="form-label small fw-semibold">Confirmar contraseña</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-lock-fill text-muted"></i></span>
                                <input type="password" class="form-control" id="password_confirm" name="password_confirm" placeholder="Repite la contraseña" autocomplete="new-password" required>
                                <button type="button" class="btn btn-outline-secondary" data-toggle-password="password_confirm"><i class="bi bi-eye"></i></button>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-cs-navy w-100 py-2">
                            <i class="bi bi-shield-check me-1"></i><?= $isFirstBoot ? 'Crear Administrador Inicial' : 'Registrar Administrador' ?>
                        </button>
                    </form>

                    <?php if ($isFirstBoot): ?>
                        <div class="text-center mt-3">
                            <a href="<?= Url::e(Url::to('/login')) ?>" class="small text-decoration-none text-muted">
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
<?php endif; ?>
