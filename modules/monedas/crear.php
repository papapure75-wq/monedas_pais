<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/_helpers.php';

require_permission('monedas.crear');

$pdo            = getDB();
$user           = current_user();
$paises         = fetch_paises($pdo);
$ubicaciones    = fetch_ubicaciones($pdo);
$conservaciones = conservacion_catalogo();

$errors   = [];
$formData = [
    'codigo_unico'        => '',
    'pais_id'             => 0,
    'denominacion'        => '',
    'anio'                => date('Y'),
    'ceca'                => '',
    'metal'               => '',
    'variedad'            => 'Normal',
    'conservacion'        => 'MBC',
    'cantidad'            => '1',
    'repetidas'           => '0',
    'ubicacion_id'        => '',
    'posicion_exacta'     => '',
    'referencia_catalogo' => '',
    'valor_estimado'      => '0.00',
    'notas'               => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? null;

    if (!verify_csrf_token(is_string($csrfToken) ? $csrfToken : null)) {
        $errors[] = 'Token de seguridad inválido o expirado. Recarga la página e inténtalo nuevamente.';
    } else {
        $validation = validate_moneda_input($pdo, $_POST, null);
        $formData   = $validation['data'];
        $errors     = $validation['errors'];

        $anversoFile = null;
        $reversoFile = null;

        if ($errors === []) {
            $upAnverso = upload_moneda_image($_FILES['imagen_anverso'] ?? [], 'anverso');
            if ($upAnverso['error'] !== null) {
                $errors[] = 'Anverso: ' . $upAnverso['error'];
            } else {
                $anversoFile = $upAnverso['filename'];
            }

            $upReverso = upload_moneda_image($_FILES['imagen_reverso'] ?? [], 'reverso');
            if ($upReverso['error'] !== null) {
                $errors[] = 'Reverso: ' . $upReverso['error'];
            } else {
                $reversoFile = $upReverso['filename'];
            }

            // Si falló alguna de las dos subidas, limpiar la otra si alcanzó a guardarse
            if ($errors !== []) {
                delete_moneda_image($anversoFile);
                delete_moneda_image($reversoFile);
            }
        }

        if ($errors === []) {
            try {
                $pdo->beginTransaction();

                $insertSql = 'INSERT INTO monedas (
                                codigo_unico, pais_id, denominacion, anio, ceca, metal, variedad,
                                conservacion, cantidad, repetidas, ubicacion_id, posicion_exacta,
                                referencia_catalogo, valor_estimado, imagen_anverso, imagen_reverso,
                                notas, usuario_id
                              ) VALUES (
                                :codigo_unico, :pais_id, :denominacion, :anio, :ceca, :metal, :variedad,
                                :conservacion, :cantidad, :repetidas, :ubicacion_id, :posicion_exacta,
                                :referencia_catalogo, :valor_estimado, :imagen_anverso, :imagen_reverso,
                                :notas, :usuario_id
                              )';

                $cantidadInt  = (int) $formData['cantidad'];
                $repetidasInt = (int) $formData['repetidas'];

                $stmt = $pdo->prepare($insertSql);
                $stmt->execute([
                    ':codigo_unico'        => $formData['codigo_unico'],
                    ':pais_id'             => $formData['pais_id'],
                    ':denominacion'        => $formData['denominacion'],
                    ':anio'                => (int) $formData['anio'],
                    ':ceca'                => $formData['ceca'] === '' ? null : $formData['ceca'],
                    ':metal'               => $formData['metal'] === '' ? null : $formData['metal'],
                    ':variedad'            => $formData['variedad'],
                    ':conservacion'        => $formData['conservacion'],
                    ':cantidad'            => $cantidadInt,
                    ':repetidas'           => $repetidasInt,
                    ':ubicacion_id'        => $formData['ubicacion_id_int'],
                    ':posicion_exacta'     => $formData['posicion_exacta'] === '' ? null : $formData['posicion_exacta'],
                    ':referencia_catalogo' => $formData['referencia_catalogo'] === '' ? null : $formData['referencia_catalogo'],
                    ':valor_estimado'      => $formData['valor_estimado_num'],
                    ':imagen_anverso'      => $anversoFile,
                    ':imagen_reverso'      => $reversoFile,
                    ':notas'               => $formData['notas'] === '' ? null : $formData['notas'],
                    ':usuario_id'          => (int) $user['id'],
                ]);

                $monedaId = (int) $pdo->lastInsertId();

                // Movimiento inicial automático si cantidad > 0
                if ($cantidadInt > 0) {
                    $movStmt = $pdo->prepare(
                        'INSERT INTO movimientos (moneda_id, tipo, cantidad, observacion, usuario_id)
                         VALUES (:moneda_id, :tipo, :cantidad, :observacion, :usuario_id)'
                    );
                    $movStmt->execute([
                        ':moneda_id'   => $monedaId,
                        ':tipo'        => 'entrada',
                        ':cantidad'    => $cantidadInt,
                        ':observacion' => 'Registro inicial',
                        ':usuario_id'  => (int) $user['id'],
                    ]);
                }

                $pdo->commit();

                set_flash('success', 'Moneda "' . $formData['codigo_unico'] . '" registrada correctamente.');
                redirect('modules/monedas/ver.php?id=' . $monedaId);
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                delete_moneda_image($anversoFile);
                delete_moneda_image($reversoFile);
                error_log('[Control Monedas] Error al crear moneda: ' . $e->getMessage());
                $errors[] = 'Ocurrió un error al guardar la moneda en la base de datos. Inténtalo nuevamente.';
            }
        }
    }
}

$pageTitle  = 'Nueva Moneda';
$activePage = 'monedas';
$formMode   = 'create';
$formAction = url('modules/monedas/crear.php');

require __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold text-dark mb-1">Registrar Nueva Moneda</h1>
        <p class="text-muted mb-0">Completa la ficha numismática para agregar una pieza o variedad al inventario.</p>
    </div>
    <a href="<?= e(url('modules/monedas/index.php')) ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Volver al Inventario
    </a>
</div>

<?php require __DIR__ . '/_form.php'; ?>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
