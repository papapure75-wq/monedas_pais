<?php
declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\MonedaController;
use App\Controllers\PaisController;
use App\Controllers\PlanillaController;
use App\Controllers\UbicacionController;
use App\Controllers\UsuarioController;
use App\Core\Router;

/** @var Router $router */

// Raíz y Dashboard
$router->get('/', [DashboardController::class, 'index']);
$router->get('/dashboard', [DashboardController::class, 'index']);

// Autenticación
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->post('/logout', [AuthController::class, 'logout']);
$router->get('/register-admin', [AuthController::class, 'showRegisterAdmin']);
$router->post('/register-admin', [AuthController::class, 'registerAdmin']);

// Países / Emisores
$router->get('/paises', [PaisController::class, 'index']);
$router->post('/paises/crear', [PaisController::class, 'store']);
$router->post('/paises/editar', [PaisController::class, 'update']);
$router->post('/paises/eliminar', [PaisController::class, 'delete']);

// Ubicaciones Físicas
$router->get('/ubicaciones', [UbicacionController::class, 'index']);
$router->post('/ubicaciones/crear', [UbicacionController::class, 'store']);
$router->post('/ubicaciones/editar', [UbicacionController::class, 'update']);
$router->post('/ubicaciones/eliminar', [UbicacionController::class, 'delete']);

// Inventario de Monedas y Movimientos
$router->get('/monedas', [MonedaController::class, 'index']);
$router->get('/monedas/crear', [MonedaController::class, 'create']);
$router->post('/monedas/crear', [MonedaController::class, 'store']);
$router->get('/monedas/editar/{id}', [MonedaController::class, 'edit']);
$router->post('/monedas/editar/{id}', [MonedaController::class, 'update']);
$router->get('/monedas/ver/{id}', [MonedaController::class, 'show']);
$router->post('/monedas/eliminar/{id}', [MonedaController::class, 'delete']);
$router->post('/monedas/movimiento/{id}', [MonedaController::class, 'registerMovement']);

// Planillas y Reportes
$router->get('/planillas', [PlanillaController::class, 'index']);
$router->get('/planillas/variedades', [PlanillaController::class, 'variedades']);
$router->get('/planillas/repetidas', [PlanillaController::class, 'repetidas']);
$router->get('/planillas/movimientos', [PlanillaController::class, 'movimientos']);
$router->get('/planillas/exportar', [PlanillaController::class, 'exportar']);

// Gestión de Usuarios (solo admin) y Mi Perfil
$router->get('/usuarios', [UsuarioController::class, 'index']);
$router->post('/usuarios/crear', [UsuarioController::class, 'store']);
$router->post('/usuarios/editar', [UsuarioController::class, 'update']);
$router->post('/usuarios/password', [UsuarioController::class, 'resetPassword']);
$router->post('/usuarios/estado', [UsuarioController::class, 'toggleStatus']);

$router->get('/perfil', [UsuarioController::class, 'profile']);
$router->post('/perfil/actualizar', [UsuarioController::class, 'updateProfile']);
$router->post('/perfil/password', [UsuarioController::class, 'updateOwnPassword']);
