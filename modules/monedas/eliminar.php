<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/_helpers.php';

require_permission('monedas.eliminar');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('modules/monedas/index.php');
}

$csrfToken = $_POST['csrf_token'] ?? null;
if (!verify_csrf_token(is_string($csrfToken) ? $csrfToken : null)) {
    set_flash('danger', 'Token de seguridad inválido o expirado. Inténtalo nuevamente.');
    redirect('modules/monedas/index.php');
}

$id = isset($_POST['id']) && ctype_digit((string) $_POST['id']) ? (int) $_POST['id'] : 0;
if ($id <= 0) {
    set_flash('danger', 'Identificador de moneda inválido.');
    redirect('modules/monedas/index.php');
}

$pdo = getDB();

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('SELECT id, codigo_unico, imagen_anverso, imagen_reverso FROM monedas WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $moneda = $stmt->fetch();

    if (!$moneda) {
        $pdo->rollBack();
        set_flash('danger', 'La moneda que intentas eliminar no existe.');
        redirect('modules/monedas/index.php');
    }

    // Eliminar moneda (la FK fk_movimientos_moneda posee ON DELETE CASCADE en schema.sql)
    $delStmt = $pdo->prepare('DELETE FROM monedas WHERE id = :id');
    $delStmt->execute([':id' => $id]);

    $pdo->commit();

    // Eliminar fotografías físicas del disco
    delete_moneda_image($moneda['imagen_anverso'] !== null ? (string) $moneda['imagen_anverso'] : null);
    delete_moneda_image($moneda['imagen_reverso'] !== null ? (string) $moneda['imagen_reverso'] : null);

    set_flash('success', 'Moneda "' . $moneda['codigo_unico'] . '" eliminada correctamente junto con su historial.');
    redirect('modules/monedas/index.php');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[Control Monedas] Error al eliminar moneda: ' . $e->getMessage());
    set_flash('danger', 'Ocurrió un error al eliminar la moneda.');
    redirect('modules/monedas/index.php');
}
