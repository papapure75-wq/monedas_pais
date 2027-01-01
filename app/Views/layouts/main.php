<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Url;

$pageTitle   = $pageTitle ?? APP_NAME;
$activePage  = $activePage ?? 'dashboard';
$currentUser = Auth::currentUser();
$assetVer    = APP_ASSET_VERSION;
$flashes     = Auth::getFlashes();

$sectionLabels = [
    'dashboard'      => 'Principal',
    'monedas'        => 'Colección',
    'albumes'        => 'Colección',
    'mapa_mundi'     => 'Colección',
    'planillas'      => 'Reportes',
    'paises'         => 'Catálogo',
    'usuarios'       => 'Administración',
    'register_admin' => 'Administración',
    'perfil'         => 'Cuenta',
];
$breadcrumbGroup = $sectionLabels[$activePage] ?? APP_NAME;

$renderSidebarNav = static function (string $activePage) use ($assetVer, $currentUser): void {
    ?>
    <div class="sidebar-brand px-3 pt-3 pb-2">
        <a href="<?= Url::e(Url::to('/dashboard')) ?>" class="d-flex align-items-center gap-2 text-decoration-none">
            <img src="<?= Url::e(Url::asset('img/emblema-currensearch.png?v=' . $assetVer)) ?>" alt="<?= Url::e(APP_NAME) ?>" class="sidebar-emblem flex-shrink-0">
            <img src="<?= Url::e(Url::asset('img/logo-currensearch.png?v=' . $assetVer)) ?>" alt="<?= Url::e(APP_NAME) ?>" class="sidebar-logo">
        </a>
        <hr class="cs-gold-divider my-3">
    </div>

    <nav class="sidebar-nav flex-grow-1 px-3 pb-3" aria-label="Navegación principal">
        <div class="sidebar-section-label text-uppercase mb-2 px-2">Principal</div>
        <ul class="nav flex-column gap-1 mb-4">
            <li class="nav-item">
                <a href="<?= Url::e(Url::to('/dashboard')) ?>" class="nav-link sidebar-link d-flex align-items-center gap-2 <?= $activePage === 'dashboard' ? 'active' : '' ?>" title="Inicio">
                    <i class="bi bi-house-door"></i><span class="sidebar-text">Inicio</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= Url::e(Url::to('/perfil')) ?>" class="nav-link sidebar-link d-flex align-items-center gap-2 <?= $activePage === 'perfil' ? 'active' : '' ?>" title="Mi Perfil">
                    <i class="bi bi-person-circle"></i><span class="sidebar-text">Mi Perfil</span>
                </a>
            </li>
        </ul>

        <div class="sidebar-section-label text-uppercase mb-2 px-2">Colección</div>
        <ul class="nav flex-column gap-1 mb-4">
            <?php if (Auth::can('monedas.ver')): ?>
            <li class="nav-item">
                <a href="<?= Url::e(Url::to('/monedas')) ?>" class="nav-link sidebar-link d-flex align-items-center gap-2 <?= $activePage === 'monedas' ? 'active' : '' ?>" title="Inventario de Monedas">
                    <i class="bi bi-collection"></i><span class="sidebar-text">Inventario de Monedas</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= Url::e(Url::to('/albumes')) ?>" class="nav-link sidebar-link d-flex align-items-center gap-2 <?= $activePage === 'albumes' ? 'active' : '' ?>" title="Álbumes">
                    <i class="bi bi-journal-bookmark"></i><span class="sidebar-text">Álbumes</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= Url::e(Url::to('/mapa-mundi')) ?>" class="nav-link sidebar-link d-flex align-items-center gap-2 <?= $activePage === 'mapa_mundi' ? 'active' : '' ?>" title="Mapa Mundi">
                    <i class="bi bi-globe-americas"></i><span class="sidebar-text">Mapa Mundi</span>
                </a>
            </li>
            <?php endif; ?>

            <?php if (Auth::can('planillas.ver')): ?>
            <li class="nav-item">
                <a href="<?= Url::e(Url::to('/planillas')) ?>" class="nav-link sidebar-link d-flex align-items-center gap-2 <?= $activePage === 'planillas' ? 'active' : '' ?>" title="Planillas y Reportes">
                    <i class="bi bi-file-earmark-spreadsheet"></i><span class="sidebar-text">Planillas y Reportes</span>
                </a>
            </li>
            <?php endif; ?>

            <?php if (Auth::can('catalogos.gestionar')): ?>
            <li class="nav-item">
                <a href="<?= Url::e(Url::to('/paises')) ?>" class="nav-link sidebar-link d-flex align-items-center gap-2 <?= $activePage === 'paises' ? 'active' : '' ?>" title="Países">
                    <i class="bi bi-globe-americas"></i><span class="sidebar-text">Países</span>
                </a>
            </li>
            <?php endif; ?>
        </ul>

        <?php if (Auth::isAdmin()): ?>
        <div class="sidebar-section-label text-uppercase mb-2 px-2">Administración</div>
        <ul class="nav flex-column gap-1 mb-3">
            <li class="nav-item">
                <a href="<?= Url::e(Url::to('/usuarios')) ?>" class="nav-link sidebar-link d-flex align-items-center gap-2 <?= $activePage === 'usuarios' ? 'active' : '' ?>" title="Usuarios">
                    <i class="bi bi-people"></i><span class="sidebar-text">Usuarios</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= Url::e(Url::to('/register-admin')) ?>" class="nav-link sidebar-link d-flex align-items-center gap-2 <?= $activePage === 'register_admin' ? 'active' : '' ?>" title="Registrar Admin">
                    <i class="bi bi-shield-plus"></i><span class="sidebar-text">Registrar Admin</span>
                </a>
            </li>
        </ul>
        <?php endif; ?>
    </nav>

    <div class="sidebar-footer p-3 border-top border-white border-opacity-10">
        <?php if ($currentUser !== null): ?>
        <a href="<?= Url::e(Url::to('/perfil')) ?>" class="sidebar-user-card d-flex align-items-center gap-2 p-2 mb-2 text-decoration-none">
            <div class="user-avatar"><?= Url::e(mb_strtoupper(mb_substr($currentUser['name'], 0, 1))) ?></div>
            <div class="sidebar-user-meta lh-sm overflow-hidden">
                <div class="fw-semibold small text-white text-truncate"><?= Url::e($currentUser['name']) ?></div>
                <div class="text-uppercase" style="font-size: 0.68rem; color: #C5A059;"><?= Url::e($currentUser['role']) ?></div>
            </div>
        </a>
        <?php endif; ?>
        <form method="POST" action="<?= Url::e(Url::to('/logout')) ?>" class="m-0">
            <?= Auth::csrfField() ?>
            <button type="submit" class="nav-link sidebar-link sidebar-logout w-100 border-0 bg-transparent d-flex align-items-center gap-2 text-start" title="Cerrar Sesión">
                <i class="bi bi-box-arrow-left"></i><span class="sidebar-text">Cerrar Sesión</span>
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
    <link href="<?= Url::e(Url::asset('vendor/fonts/fonts.css?v=' . $assetVer)) ?>" rel="stylesheet">
    <link href="<?= Url::e(Url::asset('vendor/bootstrap/css/bootstrap.min.css?v=' . $assetVer)) ?>" rel="stylesheet">
    <link href="<?= Url::e(Url::asset('vendor/bootstrap-icons/font/bootstrap-icons.min.css?v=' . $assetVer)) ?>" rel="stylesheet">
    <link href="<?= Url::e(Url::asset('vendor/flag-icons/css/flag-icons.min.css?v=' . $assetVer)) ?>" rel="stylesheet">
    <link href="<?= Url::e(Url::asset('vendor/tom-select/css/tom-select.bootstrap5.min.css?v=' . $assetVer)) ?>" rel="stylesheet">
    <link href="<?= Url::e(Url::asset('css/styles.css?v=' . $assetVer)) ?>" rel="stylesheet">
</head>
<body class="app-body">
<script>
if (localStorage.getItem('cs_sidebar_collapsed') === '1') {
    document.body.classList.add('sidebar-collapsed');
}
</script>

<div class="app-wrapper d-flex">
    <aside class="app-sidebar d-none d-lg-flex flex-column flex-shrink-0">
        <?php $renderSidebarNav($activePage); ?>
    </aside>

    <div class="offcanvas offcanvas-start app-sidebar-offcanvas d-lg-none" tabindex="-1" id="mobileSidebar" aria-labelledby="mobileSidebarLabel">
        <div class="offcanvas-header border-bottom border-white border-opacity-10 py-2 px-3">
            <span class="offcanvas-title text-white fw-semibold small" id="mobileSidebarLabel"><?= Url::e(APP_NAME) ?></span>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Cerrar"></button>
        </div>
        <div class="offcanvas-body p-0 d-flex flex-column">
            <?php $renderSidebarNav($activePage); ?>
        </div>
    </div>

    <div class="app-main flex-grow-1 d-flex flex-column min-vh-100">
        <!-- Topbar glassmorphic -->
        <header class="app-topbar navbar navbar-expand sticky-top px-3 px-lg-4 gap-3">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar" aria-controls="mobileSidebar" aria-label="Abrir menú">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <button class="btn btn-sm btn-light border d-none d-lg-inline-flex align-items-center justify-content-center" type="button" id="btnToggleSidebar" title="Colapsar o expandir menú">
                    <i class="bi bi-layout-sidebar-inset"></i>
                </button>
                <a href="<?= Url::e(Url::to('/dashboard')) ?>" class="mobile-brand-pill d-inline-flex d-lg-none align-items-center gap-2 text-decoration-none px-2 py-1 rounded-3">
                    <img src="<?= Url::e(Url::asset('img/emblema-currensearch.png?v=' . $assetVer)) ?>" alt="<?= Url::e(APP_NAME) ?>" width="24" height="24" class="rounded-2">
                    <img src="<?= Url::e(Url::asset('img/logo-currensearch.png?v=' . $assetVer)) ?>" alt="<?= Url::e(APP_NAME) ?>" style="height: 17px; width: auto;">
                </a>
                <div class="d-none d-lg-flex flex-column justify-content-center ms-2 py-1">
                    <span class="text-muted text-uppercase" style="font-size: 0.66rem; letter-spacing: 0.08em; line-height: 1.2;"><?= Url::e($breadcrumbGroup) ?></span>
                    <span class="fw-semibold text-navy" style="font-size: 0.92rem; line-height: 1.3;"><?= Url::e($pageTitle) ?></span>
                </div>
            </div>

            <!-- Buscador global rápido (command bar con atajo /) -->
            <?php if (Auth::can('monedas.ver')): ?>
            <form method="GET" action="<?= Url::e(Url::to('/monedas')) ?>" class="topbar-search position-relative d-none d-md-block mx-auto">
                <?php if (!Url::usePrettyUrls()): ?><input type="hidden" name="route" value="/monedas"><?php endif; ?>
                <i class="bi bi-search topbar-search-icon"></i>
                <input
                    type="search"
                    id="globalSearchInput"
                    name="q"
                    class="form-control form-control-sm"
                    placeholder="Buscar moneda, país, año o nota..."
                    aria-label="Buscador global de monedas"
                >
                <kbd class="topbar-search-kbd" title="Presiona / para buscar">/</kbd>
            </form>
            <?php endif; ?>

            <?php if ($currentUser !== null): ?>
            <div class="ms-auto d-flex align-items-center gap-2">
                <?php if (Auth::can('monedas.crear')): ?>
                    <a href="<?= Url::e(Url::to('/monedas/crear')) ?>" class="btn btn-cs-gold btn-sm d-none d-sm-inline-flex align-items-center gap-1 px-3">
                        <i class="bi bi-plus-lg"></i><span>Nueva Moneda</span>
                    </a>
                <?php endif; ?>

                <div class="dropdown">
                    <button class="btn btn-light btn-sm border rounded-pill d-inline-flex align-items-center gap-2 py-1 ps-1 pe-2 dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="user-avatar" style="width: 28px; height: 28px; font-size: 0.75rem;"><?= Url::e(mb_strtoupper(mb_substr($currentUser['name'], 0, 1))) ?></span>
                        <span class="d-none d-xl-inline small fw-semibold text-dark"><?= Url::e($currentUser['name']) ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3 mt-2 small">
                        <li class="px-3 py-2 border-bottom">
                            <div class="fw-semibold text-dark"><?= Url::e($currentUser['name']) ?></div>
                            <div class="text-muted text-uppercase" style="font-size: 0.7rem;"><?= Url::e($currentUser['role']) ?></div>
                        </li>
                        <li><a class="dropdown-item py-2" href="<?= Url::e(Url::to('/perfil')) ?>"><i class="bi bi-person-circle me-2 text-muted"></i>Mi Perfil</a></li>
                        <?php if (Auth::isAdmin()): ?>
                            <li><a class="dropdown-item py-2" href="<?= Url::e(Url::to('/usuarios')) ?>"><i class="bi bi-people me-2 text-muted"></i>Gestión de Usuarios</a></li>
                        <?php endif; ?>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="<?= Url::e(Url::to('/logout')) ?>" class="m-0">
                                <?= Auth::csrfField() ?>
                                <button type="submit" class="dropdown-item py-2 text-danger"><i class="bi bi-box-arrow-left me-2"></i>Cerrar Sesión</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
            <?php endif; ?>
        </header>

        <!-- Toasts flotantes para mensajes flash -->
        <?php if ($flashes !== []): ?>
        <div class="toast-container position-fixed top-0 end-0 p-3 cs-toast-container" style="margin-top: 66px;">
            <?php
            $toastIcons = [
                'success' => 'bi-check-circle-fill text-success',
                'danger'  => 'bi-exclamation-octagon-fill text-danger',
                'warning' => 'bi-exclamation-triangle-fill text-warning',
                'info'    => 'bi-info-circle-fill text-primary',
            ];
            foreach ($flashes as $flash):
                $fType = $flash['type'] ?? 'info';
                $fIcon = $toastIcons[$fType] ?? $toastIcons['info'];
            ?>
            <div class="toast cs-toast cs-toast-<?= Url::e($fType) ?> align-items-center" role="alert" aria-live="assertive" aria-atomic="true" data-bs-delay="4500" data-cs-toast>
                <div class="d-flex align-items-center p-2 px-3">
                    <i class="bi <?= Url::e($fIcon) ?> fs-5 me-2"></i>
                    <div class="toast-body p-1 small fw-medium text-dark"><?= Url::e($flash['message']) ?></div>
                    <button type="button" class="btn-close ms-2" data-bs-dismiss="toast" aria-label="Cerrar"></button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <main class="app-content flex-grow-1 p-3 p-lg-4 cs-fade-up">
            <?= $content ?>
        </main>

        <footer class="app-footer py-3 px-3 px-lg-4 text-muted small d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span>&copy; <?= date('Y') ?> <strong class="text-navy fw-semibold"><?= Url::e(APP_NAME) ?></strong> &middot; <?= Url::e(APP_TAGLINE) ?></span>
            <span class="text-uppercase" style="font-size: 0.68rem; letter-spacing: 0.1em; color: var(--cs-gold-dark);"><?= Url::e(APP_NAME) ?></span>
        </footer>
    </div>
</div>

<!-- Lightbox global para ampliar fotografías de monedas -->
<div class="modal fade" id="lightboxModal" tabindex="-1" aria-labelledby="lightboxModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content bg-dark text-white border-0 rounded-4 overflow-hidden">
            <div class="modal-header modal-header-navy">
                <h2 class="modal-title h6 fw-semibold" id="lightboxModalLabel">Vista ampliada</h2>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body text-center p-3 bg-black">
                <img id="lightboxImage" src="" alt="Vista ampliada" class="img-fluid rounded-2" style="max-height: 76vh;">
            </div>
        </div>
    </div>
</div>

<!-- Modal global de confirmación reutilizable (reemplaza confirm() nativo) -->
<div class="modal fade" id="csConfirmModal" tabindex="-1" aria-labelledby="csConfirmModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow">
            <div class="modal-header modal-header-navy">
                <h2 class="modal-title h6 fw-bold" id="csConfirmModalLabel">Confirmar acción</h2>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body p-4">
                <p class="mb-0 text-dark" id="csConfirmModalMessage"></p>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-cs-navy btn-sm px-3" id="csConfirmModalAccept">Confirmar</button>
            </div>
        </div>
    </div>
</div>

<script src="<?= Url::e(Url::asset('vendor/bootstrap/js/bootstrap.bundle.min.js?v=' . $assetVer)) ?>"></script>
<script src="<?= Url::e(Url::asset('vendor/tom-select/js/tom-select.complete.min.js?v=' . $assetVer)) ?>"></script>
<script src="<?= Url::e(Url::asset('js/app.js?v=' . $assetVer)) ?>"></script>
<?php if (!empty($extraScripts) && is_array($extraScripts)): ?>
    <?php foreach ($extraScripts as $scriptUrl): ?>
        <script src="<?= Url::e((string) $scriptUrl) ?>"></script>
    <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
