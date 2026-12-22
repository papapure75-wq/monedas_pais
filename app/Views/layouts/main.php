<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Url;

$pageTitle   = $pageTitle ?? APP_NAME;
$activePage  = $activePage ?? 'dashboard';
$currentUser = Auth::currentUser();
$assetVer    = APP_ASSET_VERSION;

$renderSidebarNav = static function (string $activePage) use ($assetVer): void {
    ?>
    <div class="sidebar-brand d-flex align-items-center gap-2 px-3 py-3 border-bottom border-white border-opacity-10">
        <a href="<?= Url::e(Url::to('/dashboard')) ?>" class="d-flex align-items-center gap-2 text-decoration-none w-100">
            <img
                src="<?= Url::e(Url::asset('img/emblema-currensearch.png?v=' . $assetVer)) ?>"
                alt="<?= Url::e(APP_NAME) ?>"
                class="sidebar-emblem rounded-3 flex-shrink-0"
            >
            <img
                src="<?= Url::e(Url::asset('img/logo-currensearch.png?v=' . $assetVer)) ?>"
                alt="<?= Url::e(APP_NAME) ?>"
                class="sidebar-logo"
            >
        </a>
    </div>

    <nav class="sidebar-nav flex-grow-1 p-3" aria-label="Navegación principal">
        <div class="sidebar-section-label text-uppercase small mb-2 px-2">Principal</div>
        <ul class="nav flex-column gap-1 mb-4">
            <li class="nav-item">
                <a href="<?= Url::e(Url::to('/dashboard')) ?>" class="nav-link sidebar-link d-flex align-items-center gap-2 <?= $activePage === 'dashboard' ? 'active' : '' ?>">
                    <i class="bi bi-speedometer2"></i><span>Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= Url::e(Url::to('/perfil')) ?>" class="nav-link sidebar-link d-flex align-items-center gap-2 <?= $activePage === 'perfil' ? 'active' : '' ?>">
                    <i class="bi bi-person-circle"></i><span>Mi Perfil</span>
                </a>
            </li>
        </ul>

        <div class="sidebar-section-label text-uppercase small mb-2 px-2">Módulos</div>
        <ul class="nav flex-column gap-1 mb-4">
            <?php if (Auth::can('monedas.ver')): ?>
            <li class="nav-item">
                <a href="<?= Url::e(Url::to('/monedas')) ?>" class="nav-link sidebar-link d-flex align-items-center gap-2 <?= $activePage === 'monedas' ? 'active' : '' ?>">
                    <i class="bi bi-collection"></i><span>Inventario de Monedas</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= Url::e(Url::to('/albumes')) ?>" class="nav-link sidebar-link d-flex align-items-center gap-2 <?= $activePage === 'albumes' ? 'active' : '' ?>">
                    <i class="bi bi-journal-bookmark"></i><span>Álbumes</span>
                </a>
            </li>
            <?php endif; ?>

            <?php if (Auth::can('planillas.ver')): ?>
            <li class="nav-item">
                <a href="<?= Url::e(Url::to('/planillas')) ?>" class="nav-link sidebar-link d-flex align-items-center gap-2 <?= $activePage === 'planillas' ? 'active' : '' ?>">
                    <i class="bi bi-file-earmark-spreadsheet"></i><span>Planillas y Reportes</span>
                </a>
            </li>
            <?php endif; ?>

            <?php if (Auth::can('catalogos.gestionar')): ?>
            <li class="nav-item">
                <a href="<?= Url::e(Url::to('/paises')) ?>" class="nav-link sidebar-link d-flex align-items-center gap-2 <?= $activePage === 'paises' ? 'active' : '' ?>">
                    <i class="bi bi-globe-americas"></i><span>Países</span>
                </a>
            </li>
            <?php endif; ?>
        </ul>

        <?php if (Auth::isAdmin()): ?>
        <div class="sidebar-section-label text-uppercase small mb-2 px-2">Administración</div>
        <ul class="nav flex-column gap-1 mb-4">
            <li class="nav-item">
                <a href="<?= Url::e(Url::to('/usuarios')) ?>" class="nav-link sidebar-link d-flex align-items-center gap-2 <?= $activePage === 'usuarios' ? 'active' : '' ?>">
                    <i class="bi bi-people"></i><span>Usuarios</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= Url::e(Url::to('/register-admin')) ?>" class="nav-link sidebar-link d-flex align-items-center gap-2 <?= $activePage === 'register_admin' ? 'active' : '' ?>">
                    <i class="bi bi-shield-plus"></i><span>Registrar Admin</span>
                </a>
            </li>
        </ul>
        <?php endif; ?>
    </nav>

    <div class="sidebar-footer p-3 border-top border-secondary border-opacity-25">
        <form method="POST" action="<?= Url::e(Url::to('/logout')) ?>" class="m-0">
            <?= Auth::csrfField() ?>
            <button type="submit" class="nav-link sidebar-link sidebar-logout w-100 border-0 bg-transparent d-flex align-items-center gap-2 text-start">
                <i class="bi bi-box-arrow-left"></i><span>Cerrar Sesión</span>
            </button>
        </form>
    </div>
    <?php
};
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= Url::e($pageTitle) ?> | <?= Url::e(APP_NAME) ?></title>
    <link rel="icon" href="<?= Url::e(Url::file('favicon.ico?v=' . $assetVer)) ?>" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= Url::e(Url::asset('img/favicon-32x32.png?v=' . $assetVer)) ?>">
    <link rel="icon" type="image/png" sizes="16x16" href="<?= Url::e(Url::asset('img/favicon-16x16.png?v=' . $assetVer)) ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= Url::e(Url::asset('img/apple-touch-icon.png?v=' . $assetVer)) ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= Url::e(Url::asset('css/styles.css?v=' . $assetVer)) ?>" rel="stylesheet">
</head>
<body class="app-body">
<div class="app-wrapper d-flex">
    <aside class="app-sidebar d-none d-lg-flex flex-column flex-shrink-0">
        <?php $renderSidebarNav($activePage); ?>
    </aside>

    <div class="offcanvas offcanvas-start app-sidebar-offcanvas d-lg-none" tabindex="-1" id="mobileSidebar" aria-labelledby="mobileSidebarLabel">
        <div class="offcanvas-header border-bottom border-secondary border-opacity-25 py-2 px-3">
            <span class="offcanvas-title text-white fw-semibold small" id="mobileSidebarLabel">Menú</span>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Cerrar"></button>
        </div>
        <div class="offcanvas-body p-0 d-flex flex-column">
            <?php $renderSidebarNav($activePage); ?>
        </div>
    </div>

    <div class="app-main flex-grow-1 d-flex flex-column min-vh-100">
        <header class="app-topbar navbar navbar-expand bg-white border-bottom sticky-top px-3 px-lg-4">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar" aria-controls="mobileSidebar" aria-label="Abrir menú">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <a href="<?= Url::e(Url::to('/dashboard')) ?>" class="mobile-brand-pill d-inline-flex d-lg-none align-items-center gap-2 text-decoration-none px-2 py-1 rounded-3">
                    <img src="<?= Url::e(Url::asset('img/emblema-currensearch.png?v=' . $assetVer)) ?>" alt="<?= Url::e(APP_NAME) ?>" width="24" height="24" class="rounded-2">
                    <img src="<?= Url::e(Url::asset('img/logo-currensearch.png?v=' . $assetVer)) ?>" alt="<?= Url::e(APP_NAME) ?>" style="height: 18px; width: auto; object-fit: contain;">
                </a>
                <span class="topbar-title fw-semibold text-dark d-none d-lg-inline"><?= Url::e($pageTitle) ?></span>
            </div>

            <?php if ($currentUser !== null): ?>
            <div class="ms-auto d-flex align-items-center gap-3">
                <?php if (Auth::isAdmin()): ?>
                    <a href="<?= Url::e(Url::to('/register-admin')) ?>" class="btn btn-sm btn-outline-primary d-none d-sm-inline-flex align-items-center gap-1">
                        <i class="bi bi-person-plus"></i><span>Nuevo Admin</span>
                    </a>
                <?php endif; ?>
                <a href="<?= Url::e(Url::to('/perfil')) ?>" class="d-flex align-items-center gap-2 text-decoration-none" title="Ir a Mi Perfil">
                    <div class="user-avatar"><?= Url::e(mb_strtoupper(mb_substr($currentUser['name'], 0, 1))) ?></div>
                    <div class="d-none d-md-block lh-sm">
                        <div class="fw-semibold small text-dark"><?= Url::e($currentUser['name']) ?></div>
                        <div class="text-muted text-uppercase" style="font-size: 0.7rem;"><?= Url::e($currentUser['role']) ?></div>
                    </div>
                </a>
            </div>
            <?php endif; ?>
        </header>

        <main class="app-content flex-grow-1 p-3 p-lg-4">
            <?php foreach (Auth::getFlashes() as $flash): ?>
                <div class="alert alert-<?= Url::e($flash['type']) ?> alert-dismissible fade show shadow-sm" role="alert">
                    <?= Url::e($flash['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                </div>
            <?php endforeach; ?>

            <?= $content ?>
        </main>

        <footer class="app-footer bg-white border-top py-3 px-3 px-lg-4 text-muted small d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span>&copy; <?= date('Y') ?> <?= Url::e(APP_NAME) ?> &mdash; <?= Url::e(APP_TAGLINE) ?></span>
            <span class="badge text-bg-light border"><?= Url::e(APP_NAME) ?> &middot; MVC PHP 8</span>
        </footer>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<script src="<?= Url::e(Url::asset('js/app.js')) ?>"></script>
</body>
</html>
