<?php
declare(strict_types=1);

/**
 * Cabecera HTML compartida.
 * Variables esperadas (opcionales):
 * - $pageTitle (string): título de la página
 * - $isAuthLayout (bool): true para páginas de login/registro sin sidebar
 */

$pageTitle    = $pageTitle ?? 'Control Numismático';
$isAuthLayout = $isAuthLayout ?? false;
$currentUser  = current_user();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | Control Numismático</title>
    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Estilos personalizados -->
    <link href="<?= e(url('assets/css/styles.css')) ?>" rel="stylesheet">
</head>
<body class="<?= $isAuthLayout ? 'auth-body' : 'app-body' ?>">
<?php if (!$isAuthLayout): ?>
<div class="app-wrapper d-flex">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <div class="app-main flex-grow-1 d-flex flex-column min-vh-100">
        <!-- Barra superior -->
        <header class="app-topbar navbar navbar-expand bg-white border-bottom sticky-top px-3 px-lg-4">
            <div class="d-flex align-items-center gap-2">
                <button
                    class="btn btn-outline-secondary btn-sm d-lg-none"
                    type="button"
                    data-bs-toggle="offcanvas"
                    data-bs-target="#mobileSidebar"
                    aria-controls="mobileSidebar"
                    aria-label="Abrir menú de navegación"
                >
                    <i class="bi bi-list fs-5"></i>
                </button>
                <span class="topbar-title fw-semibold text-dark"><?= e($pageTitle) ?></span>
            </div>

            <?php if ($currentUser !== null): ?>
            <div class="ms-auto d-flex align-items-center gap-3">
                <?php if (is_admin()): ?>
                    <a href="<?= e(url('auth/register_admin.php')) ?>" class="btn btn-sm btn-outline-primary d-none d-sm-inline-flex align-items-center gap-1">
                        <i class="bi bi-person-plus"></i>
                        <span>Nuevo Admin</span>
                    </a>
                <?php endif; ?>
                <a href="<?= e(url('modules/usuarios/perfil.php')) ?>" class="d-flex align-items-center gap-2 text-decoration-none" title="Ir a Mi Perfil">
                    <div class="user-avatar">
                        <?= e(mb_strtoupper(mb_substr($currentUser['name'], 0, 1))) ?>
                    </div>
                    <div class="d-none d-md-block lh-sm">
                        <div class="fw-semibold small text-dark"><?= e($currentUser['name']) ?></div>
                        <div class="text-muted text-uppercase" style="font-size: 0.7rem;">
                            <?= e($currentUser['role']) ?>
                        </div>
                    </div>
                </a>
            </div>
            <?php endif; ?>
        </header>

        <!-- Contenido principal -->
        <main class="app-content flex-grow-1 p-3 p-lg-4">
            <?php foreach (get_flashes() as $flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show shadow-sm" role="alert">
                    <?= e($flash['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                </div>
            <?php endforeach; ?>
<?php endif; ?>
