<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Url;
?>
<div class="container py-4 py-md-5 min-vh-100 d-flex align-items-center justify-content-center">
    <div class="row justify-content-center w-100">
        <div class="col-12 col-lg-10 col-xl-9">
            <div class="auth-split-card row g-0 cs-fade-up">
                <!-- Panel izquierdo azul marino -->
                <div class="col-12 col-md-5 auth-split-brand p-4 p-md-5 d-flex flex-column justify-content-center align-items-center text-center">
                    <img src="<?= Url::e(Url::asset('img/emblema-currensearch.png?v=' . APP_ASSET_VERSION)) ?>" alt="<?= Url::e(APP_NAME) ?>" class="auth-emblem shadow mb-3">
                    <img src="<?= Url::e(Url::asset('img/logo-currensearch.png?v=' . APP_ASSET_VERSION)) ?>" alt="<?= Url::e(APP_NAME) ?>" class="auth-logo mb-3">
                    <hr class="cs-gold-divider w-75 my-2">
                    <p class="small text-white-50 mt-2 mb-0">
                        Organiza tu colección personal de monedas del mundo por álbumes, países y fotografías con precisión.
                    </p>
                </div>

                <!-- Panel derecho blanco -->
                <div class="col-12 col-md-7 p-4 p-sm-5 bg-white">
                    <h1 class="h3 fw-bold mb-1" style="color: var(--cs-navy);">Bienvenido</h1>
                    <p class="text-muted small mb-4">Inicia sesión para gestionar tu colección numismática.</p>

                    <?php foreach ($flashes as $flash): ?>
                        <div class="alert alert-<?= Url::e($flash['type']) ?> alert-dismissible fade show small" role="alert">
                            <?= Url::e($flash['message']) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                        </div>
                    <?php endforeach; ?>

                    <?php if ($isFirstBoot): ?>
                        <div class="alert alert-info small" role="alert">
                            <div class="fw-semibold mb-1"><i class="bi bi-info-circle-fill me-1"></i>Primer arranque detectado</div>
                            <p class="mb-2">Aún no existen usuarios registrados en el sistema.</p>
                            <a href="<?= Url::e(Url::to('/register-admin')) ?>" class="btn btn-sm btn-cs-gold w-100">
                                <i class="bi bi-shield-plus me-1"></i>Registrar Primer Administrador
                            </a>
                        </div>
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

                    <form method="POST" action="<?= Url::e(Url::to('/login')) ?>" data-validate-form="login" novalidate>
                        <?= Auth::csrfField() ?>
                        <div data-form-alert></div>

                        <div class="mb-3">
                            <label for="email" class="form-label small fw-semibold">Correo electrónico</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-envelope text-muted"></i></span>
                                <input type="email" class="form-control" id="email" name="email" value="<?= Url::e($email) ?>" placeholder="tu@correo.com" autocomplete="email" required>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="password" class="form-label small fw-semibold">Contraseña</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-lock text-muted"></i></span>
                                <input type="password" class="form-control" id="password" name="password" placeholder="••••••••" autocomplete="current-password" required>
                                <button type="button" class="btn btn-outline-secondary" data-toggle-password="password" aria-label="Mostrar u ocultar contraseña">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-cs-navy w-100 py-2">
                            <i class="bi bi-box-arrow-in-right me-1"></i>Iniciar Sesión
                        </button>
                    </form>
                </div>
            </div>
            <p class="text-center text-white-50 small mt-4 mb-0">&copy; <?= date('Y') ?> <?= Url::e(APP_NAME) ?> &middot; <?= Url::e(APP_TAGLINE) ?></p>
        </div>
    </div>
</div>
