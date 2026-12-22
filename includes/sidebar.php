<?php
declare(strict_types=1);

/**
 * Barra lateral de navegación (fija en escritorio, offcanvas en móvil).
 * Adapta los enlaces visibles según los permisos del usuario autenticado.
 */

$activePage = $activePage ?? 'dashboard';

$renderSidebarNav = static function (string $activePage): void {
    ?>
    <div class="sidebar-brand d-flex align-items-center gap-2 px-3 py-3 border-bottom border-secondary border-opacity-25">
        <div class="brand-icon d-flex align-items-center justify-content-center rounded-3">
            <i class="bi bi-coin fs-5"></i>
        </div>
        <div class="lh-sm">
            <div class="fw-bold text-white">NumisControl</div>
            <small class="text-secondary" style="font-size: 0.72rem;">Gestión Numismática</small>
        </div>
    </div>

    <nav class="sidebar-nav flex-grow-1 p-3" aria-label="Navegación principal">
        <div class="sidebar-section-label text-uppercase small mb-2 px-2">Principal</div>
        <ul class="nav flex-column gap-1 mb-4">
            <li class="nav-item">
                <a
                    href="<?= e(url('dashboard.php')) ?>"
                    class="nav-link sidebar-link d-flex align-items-center gap-2 <?= $activePage === 'dashboard' ? 'active' : '' ?>"
                >
                    <i class="bi bi-speedometer2"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a
                    href="<?= e(url('modules/usuarios/perfil.php')) ?>"
                    class="nav-link sidebar-link d-flex align-items-center gap-2 <?= $activePage === 'perfil' ? 'active' : '' ?>"
                >
                    <i class="bi bi-person-circle"></i>
                    <span>Mi Perfil</span>
                </a>
            </li>
        </ul>

        <div class="sidebar-section-label text-uppercase small mb-2 px-2">Módulos</div>
        <ul class="nav flex-column gap-1 mb-4">
            <?php if (can('monedas.ver')): ?>
            <li class="nav-item">
                <a
                    href="<?= e(url('modules/monedas/index.php')) ?>"
                    class="nav-link sidebar-link d-flex align-items-center gap-2 <?= $activePage === 'monedas' ? 'active' : '' ?>"
                >
                    <i class="bi bi-collection"></i>
                    <span>Inventario de Monedas</span>
                </a>
            </li>
            <?php endif; ?>

            <?php if (can('planillas.ver')): ?>
            <li class="nav-item">
                <a
                    href="<?= e(url('modules/planillas/index.php')) ?>"
                    class="nav-link sidebar-link d-flex align-items-center gap-2 <?= $activePage === 'planillas' ? 'active' : '' ?>"
                >
                    <i class="bi bi-file-earmark-spreadsheet"></i>
                    <span>Planillas y Reportes</span>
                </a>
            </li>
            <?php endif; ?>

            <?php if (can('catalogos.gestionar')): ?>
            <li class="nav-item">
                <a
                    href="<?= e(url('modules/ubicaciones/index.php')) ?>"
                    class="nav-link sidebar-link d-flex align-items-center gap-2 <?= $activePage === 'ubicaciones' ? 'active' : '' ?>"
                >
                    <i class="bi bi-box-seam"></i>
                    <span>Ubicaciones</span>
                </a>
            </li>
            <li class="nav-item">
                <a
                    href="<?= e(url('modules/paises/index.php')) ?>"
                    class="nav-link sidebar-link d-flex align-items-center gap-2 <?= $activePage === 'paises' ? 'active' : '' ?>"
                >
                    <i class="bi bi-globe-americas"></i>
                    <span>Países</span>
                </a>
            </li>
            <?php endif; ?>
        </ul>

        <?php if (is_admin()): ?>
        <div class="sidebar-section-label text-uppercase small mb-2 px-2">Administración</div>
        <ul class="nav flex-column gap-1 mb-4">
            <li class="nav-item">
                <a
                    href="<?= e(url('modules/usuarios/index.php')) ?>"
                    class="nav-link sidebar-link d-flex align-items-center gap-2 <?= $activePage === 'usuarios' ? 'active' : '' ?>"
                >
                    <i class="bi bi-people"></i>
                    <span>Usuarios</span>
                </a>
            </li>
            <li class="nav-item">
                <a
                    href="<?= e(url('auth/register_admin.php')) ?>"
                    class="nav-link sidebar-link d-flex align-items-center gap-2 <?= $activePage === 'register_admin' ? 'active' : '' ?>"
                >
                    <i class="bi bi-shield-plus"></i>
                    <span>Registrar Admin</span>
                </a>
            </li>
        </ul>
        <?php endif; ?>
    </nav>

    <div class="sidebar-footer p-3 border-top border-secondary border-opacity-25">
        <form method="POST" action="<?= e(url('auth/logout.php')) ?>" class="m-0">
            <?= csrf_field() ?>
            <button type="submit" class="nav-link sidebar-link sidebar-logout w-100 border-0 bg-transparent d-flex align-items-center gap-2 text-start">
                <i class="bi bi-box-arrow-left"></i>
                <span>Cerrar Sesión</span>
            </button>
        </form>
    </div>
    <?php
};
?>

<!-- Sidebar escritorio -->
<aside class="app-sidebar d-none d-lg-flex flex-column flex-shrink-0">
    <?php $renderSidebarNav($activePage); ?>
</aside>

<!-- Sidebar móvil (Offcanvas) -->
<div class="offcanvas offcanvas-start app-sidebar-offcanvas d-lg-none" tabindex="-1" id="mobileSidebar" aria-labelledby="mobileSidebarLabel">
    <div class="offcanvas-header border-bottom border-secondary border-opacity-25 py-2 px-3">
        <span class="offcanvas-title text-white fw-semibold small" id="mobileSidebarLabel">Menú</span>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Cerrar"></button>
    </div>
    <div class="offcanvas-body p-0 d-flex flex-column">
        <?php $renderSidebarNav($activePage); ?>
    </div>
</div>
