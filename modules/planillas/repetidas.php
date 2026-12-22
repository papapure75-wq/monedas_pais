<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/_helpers.php';

require_permission('planillas.ver');

$pdo            = getDB();
$paises         = fetch_paises($pdo);
$ubicaciones    = fetch_ubicaciones($pdo);
$conservaciones = conservacion_catalogo();

$filtros = parse_filtros_repetidas($_GET);
$rows    = query_planilla_repetidas($pdo, $filtros);

$totalVariedadesRep = count($rows);
$totalPiezasRep     = 0;
$totalValorRep      = 0.0;

foreach ($rows as $r) {
    $totalPiezasRep += (int) $r['repetidas'];
    $totalValorRep  += (float) $r['valor_total_repetidas'];
}

$filtrosResumen = ['Solo monedas con repetidas > 0'];
if ($filtros['pais_id'] > 0) {
    foreach ($paises as $p) {
        if ((int) $p['id'] === $filtros['pais_id']) {
            $filtrosResumen[] = 'País: ' . $p['nombre'];
            break;
        }
    }
}
if ($filtros['ubicacion_id'] > 0) {
    foreach ($ubicaciones as $u) {
        if ((int) $u['id'] === $filtros['ubicacion_id']) {
            $filtrosResumen[] = 'Ubicación: ' . $u['codigo'] . ' - ' . $u['nombre'];
            break;
        }
    }
}

$pageTitle         = 'Planilla de Repetidas / Canje';
$activePage        = 'planillas';
$planillaTab       = 'repetidas';
$planillaTitulo    = 'Planilla de Repetidas / Canje';
$planillaSubtitulo = 'Control exclusivo de piezas disponibles para intercambio o venta.';
$exportUrl         = planilla_export_url('repetidas', $filtros);

require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/_nav.php';
?>

<!-- Filtros -->
<div class="card border-0 shadow-sm rounded-4 mb-4 no-print">
    <div class="card-body p-3 p-lg-4">
        <form method="GET" action="<?= e(url('modules/planillas/repetidas.php')) ?>" class="row g-3 align-items-end">
            <div class="col-12 col-md-5">
                <label for="fPaisRep" class="form-label small fw-semibold mb-1">País / Emisor</label>
                <select id="fPaisRep" name="pais_id" class="form-select form-select-sm">
                    <option value="">Todos los países</option>
                    <?php foreach ($paises as $p): ?>
                        <option value="<?= (int) $p['id'] ?>" <?= $filtros['pais_id'] === (int) $p['id'] ? 'selected' : '' ?>>
                            <?= e($p['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-12 col-md-5">
                <label for="fUbiRep" class="form-label small fw-semibold mb-1">Ubicación</label>
                <select id="fUbiRep" name="ubicacion_id" class="form-select form-select-sm">
                    <option value="">Todas las ubicaciones</option>
                    <?php foreach ($ubicaciones as $u): ?>
                        <option value="<?= (int) $u['id'] ?>" <?= $filtros['ubicacion_id'] === (int) $u['id'] ? 'selected' : '' ?>>
                            <?= e($u['codigo']) ?> &mdash; <?= e($u['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-12 col-md-2 d-flex justify-content-end gap-2">
                <?php if ($filtros['pais_id'] > 0 || $filtros['ubicacion_id'] > 0): ?>
                    <a href="<?= e(url('modules/planillas/repetidas.php')) ?>" class="btn btn-sm btn-outline-secondary" title="Limpiar filtros">
                        <i class="bi bi-x-circle"></i>
                    </a>
                <?php endif; ?>
                <button type="submit" class="btn btn-sm btn-primary w-100">
                    <i class="bi bi-funnel me-1"></i>Filtrar
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Tabla de repetidas -->
<div class="card border-0 shadow-sm rounded-4 print-card">
    <div class="table-responsive">
        <table class="table table-sm table-bordered table-hover align-middle mb-0 planilla-table">
            <thead class="table-light">
                <tr>
                    <th>Código</th>
                    <th>País</th>
                    <th>Denominación</th>
                    <th class="text-center">Año</th>
                    <th>Variedad</th>
                    <th class="text-center">Est.</th>
                    <th class="text-end">Cant. Repetida</th>
                    <th>Ubicación Exacta</th>
                    <th class="text-end">Val. Unit.</th>
                    <th class="text-end">Val. Total Rep.</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($rows === []): ?>
                    <tr>
                        <td colspan="10" class="text-center py-5 text-muted">
                            No existen monedas con repetidas disponibles para los filtros seleccionados.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rows as $r): ?>
                        <?php $consMeta = $conservaciones[$r['conservacion']] ?? $conservaciones['MBC']; ?>
                        <tr>
                            <td class="font-monospace fw-semibold text-nowrap">
                                <a href="<?= e(url('modules/monedas/ver.php?id=' . (int) $r['id'])) ?>" class="text-decoration-none text-dark">
                                    <?= e($r['codigo_unico']) ?>
                                </a>
                            </td>
                            <td><?= e($r['pais_nombre']) ?></td>
                            <td><?= e($r['denominacion']) ?></td>
                            <td class="text-center"><?= (int) $r['anio'] ?></td>
                            <td><?= e($r['variedad']) ?></td>
                            <td class="text-center">
                                <span class="badge <?= e($consMeta['badge']) ?>"><?= e($consMeta['short']) ?></span>
                            </td>
                            <td class="text-end fw-bold text-success"><?= number_format((int) $r['repetidas'], 0, ',', '.') ?></td>
                            <td class="text-nowrap"><?= e(format_ubicacion_completa($r['ubicacion_codigo'], $r['posicion_exacta'])) ?></td>
                            <td class="text-end text-nowrap">$<?= number_format((float) $r['valor_estimado'], 2, ',', '.') ?></td>
                            <td class="text-end fw-semibold text-nowrap">$<?= number_format((float) $r['valor_total_repetidas'], 2, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <?php if ($rows !== []): ?>
            <tfoot class="table-light fw-bold">
                <tr>
                    <td colspan="6" class="text-end">
                        TOTALES (<?= number_format($totalVariedadesRep, 0, ',', '.') ?> variedad<?= $totalVariedadesRep === 1 ? '' : 'es' ?>):
                    </td>
                    <td class="text-end text-success"><?= number_format($totalPiezasRep, 0, ',', '.') ?></td>
                    <td colspan="2" class="text-end">Valor Total en Repetidas:</td>
                    <td class="text-end text-nowrap">$<?= number_format($totalValorRep, 2, ',', '.') ?></td>
                </tr>
            </tfoot>
            <?php endif; ?>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
