<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/_helpers.php';

require_permission('monedas.editar');

$pdo = getDB();
$id  = isset($_GET['id']) && ctype_digit((string) $_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    set_flash('danger', 'Identificador de moneda inválido.');
    redirect('modules/monedas/index.php');
}

$stmt = $pdo->prepare('SELECT * FROM monedas WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$moneda = $stmt->fetch();

if (!$moneda) {
    set_flash('danger', 'La moneda solicitada no existe.');
    redirect('modules/monedas/index.php');
}

$paises         = fetch_paises($pdo);
$ubicaciones    = fetch_ubicaciones($pdo);
$conservaciones = conservacion_catalogo();

$errors   = [];
$formData = [
    'codigo_unico'        => (string) $moneda['codigo_unico'],
    'pais_id'             => (int) $moneda['pais_id'],
    'denominacion'        => (string) $moneda['denominacion'],
    'anio'                => (string) $moneda['anio'],
    'ceca'                => (string) ($moneda['ceca'] ?? ''),
    'metal'               => (string) ($moneda['metal'] ?? ''),
    'variedad'            => (string) $moneda['variedad'],
    'conservacion'        => (string) $moneda['conservacion'],
    'cantidad'            => (string) $moneda['cantidad'],
    'repetidas'           => (string) $moneda['repetidas'],
    'ubicacion_id'        => $moneda['ubicacion_id'] !== null ? (string) $moneda['ubicacion_id'] : '',
    'posicion_exacta'     => (string) ($moneda['posicion_exacta'] ?? ''),
    'referencia_catalogo' => (string) ($moneda['referencia_catalogo'] ?? ''),
    'valor_estimado'      => number_format((float) $moneda['valor_estimado'], 2, '.', ''),
    'notas'               => (string) ($moneda['notas'] ?? ''),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? null;

    if (!verify_csrf_token(is_string($csrfToken) ? $csrfToken : null)) {
        $errors[] = 'Token de seguridad inválido o expirado. Recarga la página e inténtalo nuevamente.';
    } else {
        $validation = validate_moneda_input($pdo, $_POST, $id);
        $formData   = $validation['data'];
        $errors     = $validation['errors'];

        $oldAnverso      = $moneda['imagen_anverso'] !== null ? (string) $moneda['imagen_anverso'] : null;
        $oldReverso      = $moneda['imagen_reverso'] !== null ? (string) $moneda['imagen_reverso'] : null;
        $finalAnverso    = $oldAnverso;
        $finalReverso    = $oldReverso;
        $newAnversoFile  = null;
        $newReversoFile  = null;
        $removeAnverso   = isset($_POST['eliminar_anverso']) && (string) $_POST['eliminar_anverso'] === '1';
        $removeReverso   = isset($_POST['eliminar_reverso']) && (string) $_POST['eliminar_reverso'] === '1';

        if ($errors === []) {
            $upAnverso = upload_moneda_image($_FILES['imagen_anverso'] ?? [], 'anverso');
            if ($upAnverso['error'] !== null) {
                $errors[] = 'Anverso: ' . $upAnverso['error'];
            } else {
                $newAnversoFile = $upAnverso['filename'];
            }

            $upReverso = upload_moneda_image($_FILES['imagen_reverso'] ?? [], 'reverso');
            if ($upReverso['error'] !== null) {
                $errors[] = 'Reverso: ' . $upReverso['error'];
            } else {
                $newReversoFile = $upReverso['filename'];
            }

            if ($errors !== []) {
                delete_moneda_image($newAnversoFile);
                delete_moneda_image($newReversoFile);
            } else {
                if ($newAnversoFile !== null) {
                    $finalAnverso = $newAnversoFile;
                } elseif ($removeAnverso) {
                    $finalAnverso = null;
                }

                if ($newReversoFile !== null) {
                    $finalReverso = $newReversoFile;
                } elseif ($removeReverso) {
                    $finalReverso = null;
                }
            }
        }

        if ($errors === []) {
            try {
                $updateSql = 'UPDATE monedas SET
                                codigo_unico = :codigo_unico,
                                pais_id = :pais_id,
                                denominacion = :denominacion,
                                anio = :anio,
                                ceca = :ceca,
                                metal = :metal,
                                variedad = :variedad,
                                conservacion = :conservacion,
                                cantidad = :cantidad,
                                repetidas = :repetidas,
                                ubicacion_id = :ubicacion_id,
                                posicion_exacta = :posicion_exacta,
                                referencia_catalogo = :referencia_catalogo,
                                valor_estimado = :valor_estimado,
                                imagen_anverso = :imagen_anverso,
                                imagen_reverso = :imagen_reverso,
                                notas = :notas
                              WHERE id = :id';

                $updateStmt = $pdo->prepare($updateSql);
                $updateStmt->execute([
                    ':codigo_unico'        => $formData['codigo_unico'],
                    ':pais_id'             => $formData['pais_id'],
                    ':denominacion'        => $formData['denominacion'],
                    ':anio'                => (int) $formData['anio'],
                    ':ceca'                => $formData['ceca'] === '' ? null : $formData['ceca'],
                    ':metal'               => $formData['metal'] === '' ? null : $formData['metal'],
                    ':variedad'            => $formData['variedad'],
                    ':conservacion'        => $formData['conservacion'],
                    ':cantidad'            => (int) $formData['cantidad'],
                    ':repetidas'           => (int) $formData['repetidas'],
                    ':ubicacion_id'        => $formData['ubicacion_id_int'],
                    ':posicion_exacta'     => $formData['posicion_exacta'] === '' ? null : $formData['posicion_exacta'],
                    ':referencia_catalogo' => $formData['referencia_catalogo'] === '' ? null : $formData['referencia_catalogo'],
                    ':valor_estimado'      => $formData['valor_estimado_num'],
                    ':imagen_anverso'      => $finalAnverso,
                    ':imagen_reverso'      => $finalReverso,
                    ':notas'               => $formData['notas'] === '' ? null : $formData['notas'],
                    ':id'                  => $id,
                ]);

                // Borrar del disco las imágenes anteriores que fueron reemplazadas o eliminadas
                if ($oldAnverso !== null && $oldAnverso !== $finalAnverso) {
                    delete_moneda_image($oldAnverso);
                }
                if ($oldReverso !== null && $oldReverso !== $finalReverso) {
                    delete_moneda_image($oldReverso);
                }

                set_flash('success', 'Moneda "' . $formData['codigo_unico'] . '" actualizada correctamente.');
                redirect('modules/monedas/ver.php?id=' . $id);
            } catch (Throwable $e) {
                delete_moneda_image($newAnversoFile);
                delete_moneda_image($newReversoFile);
                error_log('[Control Monedas] Error al actualizar moneda: ' . $e->getMessage());
                $errors[] = 'Ocurrió un error al actualizar la moneda. Inténtalo nuevamente.';
            }
        }
    }
}

$pageTitle         = 'Editar Moneda';
$activePage        = 'monedas';
$formMode          = 'edit';
$formAction        = url('modules/monedas/editar.php?id=' . $id);
$currentAnversoUrl = moneda_image_url($moneda['imagen_anverso']);
$currentReversoUrl = moneda_image_url($moneda['imagen_reverso']);

require __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold text-dark mb-1">
            Editar Moneda <span class="badge text-bg-dark font-monospace fs-6 align-middle ms-1"><?= e($moneda['codigo_unico']) ?></span>
        </h1>
        <p class="text-muted mb-0">Actualiza los datos numismáticos, ubicación física o fotografías de esta pieza.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= e(url('modules/monedas/ver.php?id=' . $id)) ?>" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-eye me-1"></i>Ver Ficha
        </a>
        <a href="<?= e(url('modules/monedas/index.php')) ?>" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Inventario
        </a>
    </div>
</div>

<?php require __DIR__ . '/_form.php'; ?>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
