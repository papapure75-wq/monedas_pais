<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';

// Bloqueo obligatorio: si ya está instalado, redirigir al login MVC
if (is_app_installed()) {
    redirect('/login');
}

$configDir       = __DIR__ . '/../config';
$uploadsDir      = __DIR__ . '/../uploads/monedas';
$localConfigFile = $configDir . '/db.local.php';
$lockFile        = $configDir . '/installed.lock';
$schemaFile      = __DIR__ . '/../database/schema.sql';

/**
 * Genera el contenido PHP seguro de config/db.local.php usando var_export().
 */
$buildLocalConfigCode = static function (array $cfg): string {
    return "<?php\n"
        . "declare(strict_types=1);\n\n"
        . "/**\n"
        . " * Configuración local de base de datos (generada por el instalador web).\n"
        . " */\n\n"
        . "return [\n"
        . "    'host'    => " . var_export($cfg['host'], true) . ",\n"
        . "    'port'    => " . var_export($cfg['port'], true) . ",\n"
        . "    'name'    => " . var_export($cfg['name'], true) . ",\n"
        . "    'user'    => " . var_export($cfg['user'], true) . ",\n"
        . "    'pass'    => " . var_export($cfg['pass'], true) . ",\n"
        . "    'charset' => 'utf8mb4',\n"
        . "];\n";
};

/**
 * Conecta directamente con los parámetros provistos o con config/db.local.php.
 */
$connectDb = static function (array $cfg, bool $withDbName = true): PDO {
    $dsn = $withDbName
        ? sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $cfg['host'], $cfg['port'], $cfg['name'])
        : sprintf('mysql:host=%s;port=%s;charset=utf8mb4', $cfg['host'], $cfg['port']);

    return new PDO($dsn, $cfg['user'], $cfg['pass'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
};

/**
 * Importa database/schema.sql omitiendo CREATE DATABASE y USE fijos para respetar la BD elegida.
 */
$importSchema = static function (PDO $pdo, string $sqlPath): void {
    if (!is_file($sqlPath)) {
        throw new RuntimeException('No se encontró el archivo database/schema.sql.');
    }

    $rawSql = (string) file_get_contents($sqlPath);
    // Eliminar comentarios de línea (-- ...)
    $lines = preg_split('/\R/', $rawSql) ?: [];
    $cleanLines = [];
    foreach ($lines as $line) {
        if (preg_match('/^\s*--/', $line)) {
            continue;
        }
        $cleanLines[] = $line;
    }
    $cleanSql = implode("\n", $cleanLines);

    // Separar sentencias por punto y coma
    $statements = array_filter(
        array_map('trim', explode(';', $cleanSql)),
        static fn(string $s): bool => $s !== ''
    );

    foreach ($statements as $stmt) {
        if (preg_match('/^CREATE\s+DATABASE\b/i', $stmt) || preg_match('/^USE\s+/i', $stmt)) {
            continue;
        }
        $pdo->exec($stmt);
    }
};

// Paso 1: Requisitos del sistema
$requisitos = [
    [
        'label'    => 'PHP >= 8.0 (actual: ' . PHP_VERSION . ')',
        'ok'       => version_compare(PHP_VERSION, '8.0.0', '>='),
        'critical' => true,
    ],
    [
        'label'    => 'Extensión PHP: pdo',
        'ok'       => extension_loaded('pdo'),
        'critical' => true,
    ],
    [
        'label'    => 'Extensión PHP: pdo_mysql',
        'ok'       => extension_loaded('pdo_mysql'),
        'critical' => true,
    ],
    [
        'label'    => 'Extensión PHP: fileinfo (validación de imágenes)',
        'ok'       => extension_loaded('fileinfo'),
        'critical' => true,
    ],
    [
        'label'    => 'Extensión PHP: mbstring (soporte UTF-8)',
        'ok'       => extension_loaded('mbstring'),
        'critical' => true,
    ],
    [
        'label'    => 'Permiso de escritura en /config/',
        'ok'       => is_dir($configDir) && is_writable($configDir),
        'critical' => false,
        'note'     => 'Si no tiene escritura, podrás copiar y pegar config/db.local.php manualmente.',
    ],
    [
        'label'    => 'Permiso de escritura en /uploads/monedas/',
        'ok'       => is_dir($uploadsDir) && is_writable($uploadsDir),
        'critical' => false,
        'note'     => 'Necesario para subir fotografías de monedas (chmod 775 / chown www-data).',
    ],
];

$criticalOk = true;
foreach ($requisitos as $req) {
    if ($req['critical'] && !$req['ok']) {
        $criticalOk = false;
        break;
    }
}

$step = isset($_GET['step']) && ctype_digit((string) $_GET['step']) ? (int) $_GET['step'] : 1;
$step = max(1, min(5, $step));

if (!$criticalOk && $step > 1) {
    $step = 1;
}

$errors           = [];
$successMessage   = '';
$manualConfigCode = '';
$manualLockHint   = false;
$hasExistingAdmin = false;

$dbForm = $_SESSION['install_db'] ?? [
    'host' => '127.0.0.1',
    'port' => '3306',
    'name' => 'control_monedas',
    'user' => 'root',
    'pass' => '',
];

$adminForm = [
    'nombre' => '',
    'email'  => '',
];

// Procesar formularios POST según el paso
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken  = $_POST['csrf_token'] ?? null;
    $postAction = (string) ($_POST['install_action'] ?? '');

    if (!verify_csrf_token(is_string($csrfToken) ? $csrfToken : null)) {
        $errors[] = 'Token de seguridad inválido o expirado. Recarga la página e inténtalo nuevamente.';
    } else {
        // PASO 2 -> PASO 3: Crear BD, importar schema.sql y generar db.local.php
        if ($postAction === 'setup_db') {
            $step = 2;
            $dbForm = [
                'host' => trim((string) ($_POST['host'] ?? '127.0.0.1')),
                'port' => trim((string) ($_POST['port'] ?? '3306')),
                'name' => trim((string) ($_POST['name'] ?? 'control_monedas')),
                'user' => trim((string) ($_POST['user'] ?? '')),
                'pass' => (string) ($_POST['pass'] ?? ''),
            ];

            if ($dbForm['host'] === '' || $dbForm['user'] === '') {
                $errors[] = 'El host y el usuario de MariaDB / MySQL son obligatorios.';
            }
            if (!ctype_digit($dbForm['port']) || (int) $dbForm['port'] < 1 || (int) $dbForm['port'] > 65535) {
                $errors[] = 'El puerto debe ser un número entre 1 y 65535.';
            }
            if ($dbForm['name'] === '' || !preg_match('/^[a-zA-Z0-9_]{1,64}$/', $dbForm['name'])) {
                $errors[] = 'El nombre de la base de datos solo admite letras, números y guion bajo (_).';
            }

            if ($errors === []) {
                try {
                    $pdoServer = $connectDb($dbForm, false);
                    $dbName    = $dbForm['name'];
                    $pdoServer->exec(
                        "CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
                    );
                    $pdoServer->exec("USE `{$dbName}`");

                    $importSchema($pdoServer, $schemaFile);

                    $_SESSION['install_db'] = $dbForm;
                    $configCode = $buildLocalConfigCode($dbForm);

                    if (is_writable($configDir) && @file_put_contents($localConfigFile, $configCode) !== false) {
                        $successMessage = 'Base de datos "' . $dbName . '" configurada y archivo config/db.local.php generado correctamente.';
                        $step = 3;
                    } else {
                        $manualConfigCode = $configCode;
                        $successMessage   = 'Base de datos "' . $dbName . '" instalada correctamente, pero la carpeta /config/ no tiene permisos de escritura.';
                        $step = 3;
                    }
                } catch (Throwable $e) {
                    $errors[] = 'Error al instalar la base de datos: ' . $e->getMessage();
                }
            }
        }

        // PASO 4: Crear administrador inicial o continuar si ya existe
        if ($postAction === 'create_admin') {
            $step = 4;
            $adminForm['nombre'] = trim((string) ($_POST['nombre'] ?? ''));
            $adminForm['email']  = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
            $password            = (string) ($_POST['password'] ?? '');
            $passwordConfirm     = (string) ($_POST['password_confirm'] ?? '');

            if (!is_file($localConfigFile)) {
                $errors[] = 'No se encontró config/db.local.php. Completa el Paso 3 primero.';
                $step = 3;
            } else {
                if (mb_strlen($adminForm['nombre']) < 3 || mb_strlen($adminForm['nombre']) > 120) {
                    $errors[] = 'El nombre debe tener entre 3 y 120 caracteres.';
                }
                if ($adminForm['email'] === '' || !filter_var($adminForm['email'], FILTER_VALIDATE_EMAIL)) {
                    $errors[] = 'Ingresa un correo electrónico válido.';
                }
                if (mb_strlen($password) < 8) {
                    $errors[] = 'La contraseña debe tener al menos 8 caracteres.';
                }
                if ($password !== $passwordConfirm) {
                    $errors[] = 'Las contraseñas no coinciden.';
                }

                if ($errors === []) {
                    try {
                        $cfg = require $localConfigFile;
                        $pdo = $connectDb($cfg, true);

                        $dupStmt = $pdo->prepare('SELECT id FROM usuarios WHERE email = :email LIMIT 1');
                        $dupStmt->execute([':email' => $adminForm['email']]);
                        if ($dupStmt->fetch()) {
                            $errors[] = 'Ya existe un usuario con ese correo electrónico.';
                        } else {
                            $roleStmt = $pdo->prepare("SELECT id FROM roles WHERE nombre = 'admin' LIMIT 1");
                            $roleStmt->execute();
                            $adminRoleId = $roleStmt->fetchColumn();

                            if ($adminRoleId === false) {
                                $errors[] = 'No se encontró el rol admin en la tabla roles.';
                            } else {
                                $insStmt = $pdo->prepare(
                                    'INSERT INTO usuarios (rol_id, nombre, email, password_hash, activo)
                                     VALUES (:rol_id, :nombre, :email, :password_hash, 1)'
                                );
                                $insStmt->execute([
                                    ':rol_id'        => (int) $adminRoleId,
                                    ':nombre'        => $adminForm['nombre'],
                                    ':email'         => $adminForm['email'],
                                    ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
                                ]);

                                redirect('install/index.php?step=5');
                            }
                        }
                    } catch (Throwable $e) {
                        $errors[] = 'Error al crear el administrador: ' . $e->getMessage();
                    }
                }
            }
        }
    }
}

// Lógica al cargar Paso 4: comprobar si ya existe un admin activo
if ($step === 4) {
    if (!is_file($localConfigFile)) {
        $errors[] = 'Aún no existe config/db.local.php. Crea el archivo o vuelve al Paso 2.';
        $step = 3;
        if (isset($_SESSION['install_db'])) {
            $manualConfigCode = $buildLocalConfigCode($_SESSION['install_db']);
        }
    } else {
        try {
            $cfg = require $localConfigFile;
            $pdo = $connectDb($cfg, true);
            $cnt = (int) $pdo->query(
                "SELECT COUNT(*) FROM usuarios u INNER JOIN roles r ON r.id = u.rol_id WHERE r.nombre = 'admin' AND u.activo = 1"
            )->fetchColumn();
            $hasExistingAdmin = ($cnt > 0);
        } catch (Throwable $e) {
            $errors[] = 'No se pudo conectar usando config/db.local.php: ' . $e->getMessage();
            $step = 2;
        }
    }
}

// Lógica al cargar Paso 5: crear installed.lock y limpiar sesión temporal
if ($step === 5) {
    if (!is_file($localConfigFile)) {
        redirect('install/index.php?step=2');
    }

    $lockContent = "installed_at=" . date('Y-m-d H:i:s') . "\nversion=1.0\n";
    if (!is_file($lockFile)) {
        if (is_writable($configDir) && @file_put_contents($lockFile, $lockContent) !== false) {
            unset($_SESSION['install_db']);
        } else {
            $manualLockHint = true;
        }
    } else {
        unset($_SESSION['install_db']);
    }
}

$stepsMeta = [
    1 => 'Requisitos',
    2 => 'Base de Datos',
    3 => 'Instalación',
    4 => 'Administrador',
    5 => 'Listo',
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instalador Web | <?= e(APP_NAME) ?></title>
    <link rel="icon" href="<?= e(url('favicon.ico?v=' . APP_ASSET_VERSION)) ?>" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= e(url('assets/img/favicon-32x32.png?v=' . APP_ASSET_VERSION)) ?>">
    <link rel="icon" type="image/png" sizes="16x16" href="<?= e(url('assets/img/favicon-16x16.png?v=' . APP_ASSET_VERSION)) ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= e(url('assets/img/apple-touch-icon.png?v=' . APP_ASSET_VERSION)) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(url('assets/css/styles.css?v=' . APP_ASSET_VERSION)) ?>" rel="stylesheet">
</head>
<body class="auth-body py-4 py-md-5">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-12 col-lg-8 col-xl-7">
            <!-- Encabezado del instalador -->
            <div class="text-center text-white mb-4">
                <img src="<?= e(url('assets/img/emblema-currensearch.png?v=' . APP_ASSET_VERSION)) ?>" alt="<?= e(APP_NAME) ?>" class="auth-emblem rounded-4 shadow mb-3">
                <div class="mb-2">
                    <img src="<?= e(url('assets/img/logo-currensearch.png?v=' . APP_ASSET_VERSION)) ?>" alt="<?= e(APP_NAME) ?>" class="auth-logo">
                </div>
                <p class="text-white-50 small mb-0">Instalador web paso a paso &middot; <?= e(APP_TAGLINE) ?></p>
            </div>

            <!-- Barra de pasos -->
            <div class="d-flex justify-content-between align-items-center mb-4 px-2 gap-1 flex-wrap">
                <?php foreach ($stepsMeta as $num => $label): ?>
                    <?php
                    $isDone    = $num < $step;
                    $isCurrent = $num === $step;
                    $pillClass = $isCurrent
                        ? 'text-bg-warning text-dark fw-bold'
                        : ($isDone ? 'text-bg-success' : 'text-bg-secondary bg-opacity-50 text-white-50');
                    ?>
                    <div class="d-flex align-items-center gap-1 small">
                        <span class="badge rounded-pill <?= $pillClass ?> px-2 py-1">
                            <?= $isDone ? '<i class="bi bi-check-lg"></i>' : $num ?>
                        </span>
                        <span class="<?= $isCurrent ? 'text-white fw-semibold' : 'text-secondary' ?> d-none d-sm-inline">
                            <?= e($label) ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="card auth-card">
                <div class="card-body p-4 p-md-5">
                    <?php if ($errors !== []): ?>
                        <div class="alert alert-danger small" role="alert">
                            <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>Se encontraron errores:</div>
                            <ul class="mb-0 ps-3">
                                <?php foreach ($errors as $err): ?>
                                    <li><?= e($err) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <?php if ($successMessage !== ''): ?>
                        <div class="alert alert-success small" role="alert">
                            <i class="bi bi-check-circle-fill me-1"></i><?= e($successMessage) ?>
                        </div>
                    <?php endif; ?>

                    <!-- PASO 1: Requisitos del sistema -->
                    <?php if ($step === 1): ?>
                        <h2 class="h5 fw-bold mb-1">Paso 1: Requisitos del Sistema</h2>
                        <p class="text-muted small mb-4">Verificamos que el servidor cumpla con las extensiones y permisos necesarios.</p>

                        <ul class="list-group list-group-flush border rounded-3 mb-4">
                            <?php foreach ($requisitos as $req): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center py-3">
                                    <div>
                                        <div class="small fw-semibold text-dark"><?= e($req['label']) ?></div>
                                        <?php if (!$req['ok'] && !empty($req['note'])): ?>
                                            <div class="text-muted" style="font-size: 0.78rem;"><?= e($req['note']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($req['ok']): ?>
                                        <span class="badge rounded-pill text-bg-success"><i class="bi bi-check-lg me-1"></i>OK</span>
                                    <?php elseif ($req['critical']): ?>
                                        <span class="badge rounded-pill text-bg-danger"><i class="bi bi-x-lg me-1"></i>Falta</span>
                                    <?php else: ?>
                                        <span class="badge rounded-pill text-bg-warning text-dark"><i class="bi bi-exclamation-triangle me-1"></i>Manual</span>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>

                        <div class="d-flex justify-content-end">
                            <?php if ($criticalOk): ?>
                                <a href="<?= e(url('install/index.php?step=2')) ?>" class="btn btn-dark px-4">
                                    Continuar <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            <?php else: ?>
                                <button type="button" class="btn btn-danger" disabled>
                                    Faltan requisitos críticos de PHP
                                </button>
                            <?php endif; ?>
                        </div>

                    <!-- PASO 2: Conexión a MariaDB / MySQL -->
                    <?php elseif ($step === 2): ?>
                        <h2 class="h5 fw-bold mb-1">Paso 2: Conexión a MariaDB / MySQL</h2>
                        <p class="text-muted small mb-4">Ingresa los datos de tu servidor de base de datos. Si la base de datos no existe, el instalador la creará.</p>

                        <div id="testDbAlert"></div>

                        <form method="POST" action="<?= e(url('install/index.php?step=2')) ?>" id="installDbForm">
                            <?= csrf_field() ?>
                            <input type="hidden" name="install_action" value="setup_db">

                            <div class="row g-3 mb-3">
                                <div class="col-12 col-sm-8">
                                    <label for="dbHost" class="form-label small fw-semibold">Host</label>
                                    <input type="text" class="form-control" id="dbHost" name="host" value="<?= e($dbForm['host']) ?>" required>
                                </div>
                                <div class="col-12 col-sm-4">
                                    <label for="dbPort" class="form-label small fw-semibold">Puerto</label>
                                    <input type="number" class="form-control" id="dbPort" name="port" value="<?= e($dbForm['port']) ?>" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="dbName" class="form-label small fw-semibold">Nombre de la base de datos</label>
                                <input type="text" class="form-control font-monospace" id="dbName" name="name" value="<?= e($dbForm['name']) ?>" required>
                            </div>

                            <div class="row g-3 mb-4">
                                <div class="col-12 col-sm-6">
                                    <label for="dbUser" class="form-label small fw-semibold">Usuario</label>
                                    <input type="text" class="form-control" id="dbUser" name="user" value="<?= e($dbForm['user']) ?>" required>
                                </div>
                                <div class="col-12 col-sm-6">
                                    <label for="dbPass" class="form-label small fw-semibold">Contraseña</label>
                                    <input type="password" class="form-control" id="dbPass" name="pass" value="<?= e($dbForm['pass']) ?>">
                                </div>
                            </div>

                            <div class="d-flex flex-wrap justify-content-between gap-2">
                                <a href="<?= e(url('install/index.php?step=1')) ?>" class="btn btn-outline-secondary">
                                    <i class="bi bi-arrow-left me-1"></i>Atrás
                                </a>
                                <div class="d-flex gap-2">
                                    <button type="button" class="btn btn-outline-primary" id="btnTestDb">
                                        <i class="bi bi-plug me-1"></i>Probar conexión
                                    </button>
                                    <button type="submit" class="btn btn-dark px-4">
                                        Instalar BD <i class="bi bi-arrow-right ms-1"></i>
                                    </button>
                                </div>
                            </div>
                        </form>

                    <!-- PASO 3: Resultado de BD y archivo config/db.local.php -->
                    <?php elseif ($step === 3): ?>
                        <h2 class="h5 fw-bold mb-1">Paso 3: Base de Datos y Configuración</h2>
                        <p class="text-muted small mb-4">Se creó/verificó el esquema completo de tablas en MariaDB.</p>

                        <?php if ($manualConfigCode !== '' && !is_file($localConfigFile)): ?>
                            <div class="alert alert-warning small">
                                <strong>Escritura manual requerida:</strong> Crea el archivo <code>config/db.local.php</code> y pega exactamente el siguiente contenido:
                            </div>
                            <div class="mb-3">
                                <textarea class="form-control font-monospace small" id="manualConfigTextarea" rows="12" readonly><?= e($manualConfigCode) ?></textarea>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <button type="button" class="btn btn-outline-secondary btn-sm" id="btnCopyConfig">
                                    <i class="bi bi-clipboard me-1"></i>Copiar código
                                </button>
                                <a href="<?= e(url('install/index.php?step=4')) ?>" class="btn btn-dark">
                                    Ya creé el archivo, continuar <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="p-3 rounded-3 bg-light border mb-4 small">
                                <div class="fw-semibold text-success mb-1"><i class="bi bi-check2-circle me-1"></i>Archivo <code>config/db.local.php</code> listo</div>
                                <div class="text-muted">Las tablas <code>roles</code>, <code>usuarios</code>, <code>paises</code>, <code>albumes</code> y <code>monedas</code> están operativas.</div>
                            </div>
                            <div class="d-flex justify-content-end">
                                <a href="<?= e(url('install/index.php?step=4')) ?>" class="btn btn-dark px-4">
                                    Continuar al Administrador <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            </div>
                        <?php endif; ?>

                    <!-- PASO 4: Cuenta Administrador Inicial -->
                    <?php elseif ($step === 4): ?>
                        <h2 class="h5 fw-bold mb-1">Paso 4: Cuenta Administrador Inicial</h2>

                        <?php if ($hasExistingAdmin): ?>
                            <div class="alert alert-info small my-4">
                                <div class="fw-semibold mb-1"><i class="bi bi-info-circle-fill me-1"></i>Administrador existente detectado</div>
                                Esta base de datos ya cuenta con al menos un administrador activo. Puedes omitir este paso y conservar tus usuarios actuales.
                            </div>
                            <div class="d-flex justify-content-end">
                                <a href="<?= e(url('install/index.php?step=5')) ?>" class="btn btn-dark px-4">
                                    Omitir y Finalizar <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            </div>
                        <?php else: ?>
                            <p class="text-muted small mb-4">Crea el primer usuario con rol Administrador para acceder al sistema.</p>
                            <form method="POST" action="<?= e(url('install/index.php?step=4')) ?>" data-validate-form="register-admin" novalidate>
                                <?= csrf_field() ?>
                                <input type="hidden" name="install_action" value="create_admin">
                                <div data-form-alert></div>

                                <div class="mb-3">
                                    <label for="adminNombre" class="form-label small fw-semibold">Nombre completo</label>
                                    <input type="text" class="form-control" id="adminNombre" name="nombre" value="<?= e($adminForm['nombre']) ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label for="adminEmail" class="form-label small fw-semibold">Correo electrónico</label>
                                    <input type="email" class="form-control" id="adminEmail" name="email" value="<?= e($adminForm['email']) ?>" required>
                                </div>
                                <div class="row g-3 mb-4">
                                    <div class="col-12 col-sm-6">
                                        <label for="adminPass" class="form-label small fw-semibold">Contraseña (mín. 8 caracteres)</label>
                                        <input type="password" class="form-control" id="adminPass" name="password" required>
                                    </div>
                                    <div class="col-12 col-sm-6">
                                        <label for="adminPassConfirm" class="form-label small fw-semibold">Confirmar contraseña</label>
                                        <input type="password" class="form-control" id="adminPassConfirm" name="password_confirm" required>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-end">
                                    <button type="submit" class="btn btn-dark px-4">
                                        Crear Administrador y Finalizar <i class="bi bi-check-lg ms-1"></i>
                                    </button>
                                </div>
                            </form>
                        <?php endif; ?>

                    <!-- PASO 5: Finalización y Bloqueo -->
                    <?php elseif ($step === 5): ?>
                        <div class="text-center py-2">
                            <div class="text-success mb-3" style="font-size: 3rem;">
                                <i class="bi bi-check-circle-fill"></i>
                            </div>
                            <h2 class="h4 fw-bold text-dark mb-2">¡Instalación Completada!</h2>
                            <p class="text-muted small mb-4">
                                <?= e(APP_NAME) ?> ha sido configurado correctamente y el instalador web ha quedado bloqueado por seguridad.
                            </p>

                            <?php if ($manualLockHint): ?>
                                <div class="alert alert-warning small text-start mb-4">
                                    <strong>Aviso de seguridad:</strong> No se pudo escribir <code>config/installed.lock</code> automáticamente. Créalo manualmente en la carpeta <code>config/</code> para bloquear el acceso al instalador.
                                </div>
                            <?php endif; ?>

                            <a href="<?= e(url('/login')) ?>" class="btn btn-dark px-5 py-2 fw-semibold">
                                <i class="bi bi-box-arrow-in-right me-1"></i>Ir al Inicio de Sesión
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const btnTest = document.getElementById('btnTestDb');
    const form = document.getElementById('installDbForm');
    const alertBox = document.getElementById('testDbAlert');

    if (btnTest && form && alertBox) {
        btnTest.addEventListener('click', async () => {
            btnTest.disabled = true;
            const origHtml = btnTest.innerHTML;
            btnTest.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Probando...';
            alertBox.innerHTML = '';

            try {
                const body = new FormData(form);
                const resp = await fetch('<?= e(url('install/test_db.php')) ?>', {
                    method: 'POST',
                    body
                });
                const data = await resp.json();
                const cls = data.ok ? 'alert-success' : 'alert-danger';
                const ico = data.ok ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill';
                alertBox.innerHTML = `<div class="alert ${cls} small"><i class="bi ${ico} me-1"></i>${escapeHtml(data.message || '')}</div>`;
            } catch (err) {
                alertBox.innerHTML = '<div class="alert alert-danger small">No se pudo completar la prueba de conexión.</div>';
            } finally {
                btnTest.disabled = false;
                btnTest.innerHTML = origHtml;
            }
        });
    }

    const btnCopy = document.getElementById('btnCopyConfig');
    const textarea = document.getElementById('manualConfigTextarea');
    if (btnCopy && textarea) {
        btnCopy.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(textarea.value);
                btnCopy.innerHTML = '<i class="bi bi-check-lg me-1"></i>¡Copiado!';
            } catch {
                textarea.select();
                document.execCommand('copy');
            }
        });
    }
});
</script>
</body>
</html>
