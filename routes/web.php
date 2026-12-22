<?php
declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Core\Auth;
use App\Core\Router;
use App\Core\Url;

/** @var Router $router */

// Ruta raíz
$router->get('/', [DashboardController::class, 'index']);

// Autenticación
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->post('/logout', [AuthController::class, 'logout']);
$router->get('/register-admin', [AuthController::class, 'showRegisterAdmin']);
$router->post('/register-admin', [AuthController::class, 'registerAdmin']);

// Dashboard principal
$router->get('/dashboard', [DashboardController::class, 'index']);
