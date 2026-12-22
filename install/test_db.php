<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';

header('Content-Type: application/json; charset=UTF-8');

if (is_app_installed()) {
    http_response_code(403);
    echo json_encode([
        'ok'      => false,
        'message' => 'El sistema ya se encuentra instalado y el instalador está bloqueado.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'ok'      => false,
        'message' => 'Método no permitido.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$csrfToken = $_POST['csrf_token'] ?? null;
if (!verify_csrf_token(is_string($csrfToken) ? $csrfToken : null)) {
    http_response_code(403);
    echo json_encode([
        'ok'      => false,
        'message' => 'Token de seguridad inválido o expirado. Recarga la página.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$host = trim((string) ($_POST['host'] ?? '127.0.0.1'));
$port = trim((string) ($_POST['port'] ?? '3306'));
$name = trim((string) ($_POST['name'] ?? 'control_monedas'));
$user = trim((string) ($_POST['user'] ?? ''));
$pass = (string) ($_POST['pass'] ?? '');

if ($host === '' || $user === '') {
    echo json_encode([
        'ok'      => false,
        'message' => 'Ingresa el host y el usuario de MariaDB / MySQL.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!ctype_digit($port) || (int) $port < 1 || (int) $port > 65535) {
    echo json_encode([
        'ok'      => false,
        'message' => 'El puerto debe ser un número válido entre 1 y 65535.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($name === '' || !preg_match('/^[a-zA-Z0-9_]{1,64}$/', $name)) {
    echo json_encode([
        'ok'      => false,
        'message' => 'El nombre de la base de datos solo puede contener letras, números y guion bajo (_).',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $dsn = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', $host, $port);
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT            => 5,
    ]);

    $stmt = $pdo->prepare(
        'SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = :db LIMIT 1'
    );
    $stmt->execute([':db' => $name]);
    $exists = (bool) $stmt->fetchColumn();

    echo json_encode([
        'ok'      => true,
        'exists'  => $exists,
        'message' => $exists
            ? 'Conexión exitosa. La base de datos "' . $name . '" ya existe y se conservarán sus datos existentes.'
            : 'Conexión exitosa. La base de datos "' . $name . '" aún no existe y será creada automáticamente.',
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    echo json_encode([
        'ok'      => false,
        'message' => 'No se pudo conectar al servidor MariaDB/MySQL: ' . $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}
