<?php
declare(strict_types=1);

/**
 * Front Controller MVC de CurrenSearch.
 */

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/app/Core/Autoloader.php';

use App\Core\Auth;
use App\Core\Autoloader;
use App\Core\Database;
use App\Core\Router;

Autoloader::register();
Auth::startSession();

// Redirigir automáticamente al instalador si el sistema no ha sido instalado
Database::ensureInstalled();

$router = new Router();
require __DIR__ . '/routes/web.php';
$router->dispatch();
