<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? null;

    if (!verify_csrf_token(is_string($csrfToken) ? $csrfToken : null)) {
        set_flash('danger', 'No se pudo validar la solicitud de cierre de sesión.');
        redirect('dashboard.php');
    }

    logout_user();

    // Iniciar sesión limpia solo para enviar el mensaje flash al login
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    set_flash('info', 'Has cerrado sesión correctamente.');
    redirect('auth/login.php');
}

if (is_logged_in()) {
    set_flash('warning', 'Usa el botón "Cerrar Sesión" del menú para salir de forma segura.');
    redirect('dashboard.php');
}

redirect('auth/login.php');
