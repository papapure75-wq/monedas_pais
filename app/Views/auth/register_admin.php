<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Url;
?>
<?php if ($isFirstBoot): ?>
<div class="container py-5 min-vh-100 d-flex align-items-center justify-content-center">
    <div class="row justify-content-center w-100">
        <div class="col-12 col-sm-10 col-md-8 col-lg-5">
            <div class="card auth-card overflow-hidden">
                <div class="auth-brand-header text-center px-4 py-4">
                    <img src="<?= Url::e(Url::asset('img/emblema-currensearch.png?v=' . APP_ASSET_VERSION)) ?>" alt="<?= Url::e(APP_NAME) ?>" class="auth-emblem rounded-4 shadow-sm mb-3">
                    <div>
                        <img src="<?= Url::e(Url::asset('img/logo-currensearch.png?v=' . APP_ASSET_VERSION)) ?>" alt="<?= Url::e(APP_NAME) ?>" class="auth-logo">
                    </div>
                    <p class="text-white-50 small mt-2 mb-0">Configuración inicial &middot; Primer Administrador</p>
                </div>
                <div class="card-body p-4 p-sm-5">
<?php else: ?>
<div class="row justify-content-center">
    <div class="col-12 col-lg-7 col-xl-6">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
                <h1 class="h4 fw-bold mb-1">Registrar Nuevo Administrador</h1>
                <p class="text-muted small mb-0">Solo disponible para administradores con sesión activa.</p>
            </div>
            <a href="<?= Url::e(Url::to('/dashboard')) ?>" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i>Volver
            </a>
        </div>
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
<?php endif; ?>

                    <?php if ($errors !== []): ?>
                        <div class="alert alert-danger alert-dismissible fade show small" role="alert">
                            <ul class="mb-0 ps-3">
                                <?php foreach ($errors as $error): ?>
                                    <li><?= Url::e($error) ?></li>
                                <?php endforeach; ?>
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

                        <button type="submit" class="btn btn-dark w-100 py-2 fw-semibold">
                            <i class="bi bi-shield-check me-1"></i>
                            <?= $isFirstBoot ? 'Crear Administrador Inicial' : 'Registrar Administrador' ?>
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
</div>
<?php endif; ?>
