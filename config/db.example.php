<?php
declare(strict_types=1);

/**
 * Plantilla de configuración local de base de datos (MariaDB / MySQL).
 *
 * En instalaciones nuevas, el instalador web (/install/index.php) genera
 * automáticamente /config/db.local.php a partir de los datos ingresados.
 * También puedes copiar este archivo manualmente como db.local.php.
 */

return [
    'host'    => '127.0.0.1',
    'port'    => '3306',
    'name'    => 'control_monedas',
    'user'    => 'root',
    'pass'    => '',
    'charset' => 'utf8mb4',
];
