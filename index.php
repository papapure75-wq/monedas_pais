<?php
declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';

if (!is_app_installed()) {
    redirect('install/index.php');
}

if (is_logged_in()) {
    redirect('dashboard.php');
}

redirect('auth/login.php');
