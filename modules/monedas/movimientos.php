<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/_helpers.php';

require_permission('movimientos.crear');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('modules/monedas/index.php');
}

$csrfToken   = $_POST['csrf_token'] ?? null;
$monedaId    = isset($_POST['moneda_id']) && ctype_digit((string) $_POST['moneda_id']) ? (int) $_POST['moneda_id'] : 0;
$redirectTo  = (string) ($_POST['redirect_to'] ?? 'ver');
$targetRoute = ($redirectTo === 'index' || $monedaId <= 0)
    ? 'modules/monedas/index.php'
    : 'modules/monedas/ver.php?id=' . $monedaId;

if (!verify_csrf_token(is_string($csrfToken) ? $csrfToken : null)) {
    set_flash('danger', 'Token de seguridad inválido o expirado. Inténtalo nuevamente.');
    redirect($targetRoute);
}

$tipo           = trim((string) ($_POST['tipo'] ?? ''));
$cantidadStr    = trim((string) ($_POST['cantidad'] ?? ''));
$direccion      = trim((string) ($_POST['direccion'] ?? 'sumar'));
$nuevaRepStr    = trim((string) ($_POST['nueva_repetidas'] ?? ''));
$observacion    = trim((string) ($_POST['observacion'] ?? ''));
$allowedTipos   = array_keys(movimiento_tipos_catalogo());

if ($monedaId <= 0) {
    set_flash('danger', 'Identificador de moneda inválido.');
    redirect('modules/monedas/index.php');
}

if (!in_array($tipo, $allowedTipos, true)) {
    set_flash('danger', 'El tipo de movimiento seleccionado no es válido.');
    redirect($targetRoute);
}

if ($cantidadStr === '' || !ctype_digit($cantidadStr) || (int) $cantidadStr <= 0) {
    set_flash('danger', 'La cantidad del movimiento debe ser un número entero mayor a 0.');
    redirect($targetRoute);
}

if ($nuevaRepStr !== '' && !ctype_digit($nuevaRepStr)) {
    set_flash('danger', 'El valor de repetidas debe ser un número entero mayor o igual a 0.');
    redirect($targetRoute);
}

if (mb_strlen($observacion) > 255) {
    set_flash('danger', 'La observación no puede exceder los 255 caracteres.');
    redirect($targetRoute);
}

$cantidadMov = (int) $cantidadStr;
$pdo         = getDB();
$user        = current_user();

try {
    $pdo->beginTransaction();

    $lockStmt = $pdo->prepare('SELECT id, codigo_unico, cantidad, repetidas FROM monedas WHERE id = :id FOR UPDATE');
    $lockStmt->execute([':id' => $monedaId]);
    $moneda = $lockStmt->fetch();

    if (!$moneda) {
        $pdo->rollBack();
        set_flash('danger', 'La moneda especificada no existe.');
        redirect('modules/monedas/index.php');
    }

    $stockActual = (int) $moneda['cantidad'];
    $repActual   = (int) $moneda['repetidas'];

    $delta = 0;
    if ($tipo === 'entrada') {
        $delta = $cantidadMov;
    } elseif ($tipo === 'salida' || $tipo === 'canje') {
        $delta = -$cantidadMov;
    } elseif ($tipo === 'ajuste') {
        $delta = ($direccion === 'restar') ? -$cantidadMov : $cantidadMov;
    }

    $nuevoStock = $stockActual + $delta;
    if ($nuevoStock < 0) {
        $pdo->rollBack();
        set_flash(
            'danger',
            sprintf(
                'Operación rechazada: el stock actual de "%s" es %d y no puede quedar negativo.',
                $moneda['codigo_unico'],
                $stockActual
            )
        );
        redirect($targetRoute);
    }

    if ($nuevaRepStr !== '') {
        $nuevasRepetidas = (int) $nuevaRepStr;
        if ($nuevasRepetidas > $nuevoStock) {
            $pdo->rollBack();
            set_flash(
                'danger',
                sprintf(
                    'Las repetidas (%d) no pueden superar el nuevo stock resultante (%d).',
                    $nuevasRepetidas,
                    $nuevoStock
                )
            );
            redirect($targetRoute);
        }
    } else {
        // Ajuste automático seguro de repetidas
        if ($tipo === 'canje') {
            $nuevasRepetidas = max(0, min($nuevoStock, $repActual - $cantidadMov));
        } else {
            $nuevasRepetidas = min($repActual, $nuevoStock);
        }
    }

    // Actualizar stock y repetidas en monedas
    $updStmt = $pdo->prepare(
        'UPDATE monedas SET cantidad = :cantidad, repetidas = :repetidas WHERE id = :id'
    );
    $updStmt->execute([
        ':cantidad'  => $nuevoStock,
        ':repetidas' => $nuevasRepetidas,
        ':id'        => $monedaId,
    ]);

    // Registrar movimiento en tabla movimientos
    $cantidadRegistro = ($tipo === 'ajuste') ? $delta : $cantidadMov;
    $insStmt = $pdo->prepare(
        'INSERT INTO movimientos (moneda_id, tipo, cantidad, observacion, usuario_id)
         VALUES (:moneda_id, :tipo, :cantidad, :observacion, :usuario_id)'
    );
    $insStmt->execute([
        ':moneda_id'   => $monedaId,
        ':tipo'        => $tipo,
        ':cantidad'    => $cantidadRegistro,
        ':observacion' => $observacion === '' ? null : $observacion,
        ':usuario_id'  => (int) $user['id'],
    ]);

    $pdo->commit();

    set_flash(
        'success',
        sprintf(
            'Movimiento (%s) registrado en "%s". Nuevo stock: %d (repetidas: %d).',
            $tipo,
            $moneda['codigo_unico'],
            $nuevoStock,
            $nuevasRepetidas
        )
    );
    redirect($targetRoute);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[Control Monedas] Error al registrar movimiento: ' . $e->getMessage());
    set_flash('danger', 'No se pudo registrar el movimiento debido a un error interno.');
    redirect($targetRoute);
}
