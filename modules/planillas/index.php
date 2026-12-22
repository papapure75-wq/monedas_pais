<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/_helpers.php';

require_permission('planillas.ver');

$pdo            = getDB();
$paises         = fetch_paises($pdo);
$ubicaciones    = fetch_ubicaciones($pdo);
$metales        = fetch_metales_distintos($pdo);
$conservaciones = conservacion_catalogo();

$filtros = parse_filtros_maestra($_GET);
$rows    = query_planilla_maestra($pdo, $filtros);

// Totales
$totalVariedades = count($rows);
$totalCantidad   = 0;
$totalRepetidas  = 0;
$totalValor      = 0.0;

foreach ($rows as $r) {
    $totalCantidad  += (int) $r['cantidad'];
    $totalRepetidas += (int) $r['repetidas'];
    $totalValor     += (float) $r['valor_total'];
}

// Resumen legible de filtros activos (para impresión)
$filtrosResumen = [];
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
if ($filtros['conservacion'] !== '') {
    $filtrosResumen[] = 'Conservación: ' . $filtros['conservacion'];
}
if ($filtros['metal'] !== '') {
    $filtrosResumen[] = 'Metal: ' . $filtros['metal'];
}
if ($filtros['anio_desde'] !== '' || $filtros['anio_hasta'] !== '') {
    $filtrosResumen[] = 'Año: ' . ($filtros['anio_desde'] !== '' ? $filtros['anio_desde'] : '...')
        . ' a ' . ($filtros['anio_hasta'] !== '' ? $filtros['anio_hasta'] : '...');
}
if ($filtros['solo_repetidas']) {
    $filtrosResumen[] = 'Solo con repetidas';
}

$pageTitle         = 'Planilla Maestra Detallada';
$activePage        = 'planillas';
$planillaTab       = 'maestra';
$planillaTitulo    = 'Planilla Maestra Detallada';
$planillaSubtitulo = 'Listado técnico completo del inventario numismático con totales valorados.';
$exportUrl         = planilla_export_url('maestra', $filtros);

require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/_nav.php';
?>

<!-- Filtros combinables (ocultos al imprimir) -->
<div class="card border-0 shadow-sm rounded-4 mb-4 no-print">
    <div class="card-body p-3 p-lg-4">
        <form method="GET" action="<?= e(url('modules/planillas/index.php')) ?>" class="row g-3 align-items-end">
            <div class="col-12 col-sm-6 col-lg-3">
                <label for="fPais" class="form-label small fw-semibold mb-1">País / Emisor</label>
                <select id="fPais" name="pais_id" class="form-select form-select-sm">
                    <option value="">Todos los países</option>
                    <?php foreach ($paises as $p): ?>
                        <option value="<?= (int) $p['id'] ?>" <?= $filtros['pais_id'] === (int) $p['id'] ? 'selected' : '' ?>>
                            <?= e($p['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-12 col-sm-6 col-lg-3">
                <label for="fUbicacion" class="form-label small fw-semibold mb-1">Ubicación</label>
                <select id="fUbicacion" name="ubicacion_id" class="form-select form-select-sm">
                    <option value="">Todas las ubicaciones</option>
                    <?php foreach ($ubicaciones as $u): ?>
                        <option value="<?= (int) $u['id'] ?>" <?= $filtros['ubicacion_id'] === (int) $u['id'] ? 'selected' : '' ?>>
                            <?= e($u['codigo']) ?> &mdash; <?= e($u['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-6 col-lg-2">
                <label for="fConservacion" class="form-label small fw-semibold mb-1">Conservación</label>
                <select id="fConservacion" name="conservacion" class="form-select form-select-sm">
                    <option value="">Todas</option>
                    <?php foreach ($conservaciones as $key => $meta): ?>
                        <option value="<?= e($key) ?>" <?= $filtros['conservacion'] === $key ? 'selected' : '' ?>>
                            <?= e($meta['short']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-6 col-lg-2">
                <label for="fMetal" class="form-label small fw-semibold mb-1">Metal</label>
                <input
                    type="text"
                    id="fMetal"
                    name="metal"
                    list="metalesList"
                    class="form-control form-control-sm"
                    value="<?= e($filtros['metal']) ?>"
                    placeholder="Ej. Plata, Oro..."
                >
                <datalist id="metalesList">
                    <?php foreach ($metales as $met): ?>
                        <option value="<?= e($met) ?>"></option>
                    <?php endforeach; ?>
                </datalist>
            </div>

            <div class="col-6 col-lg-1">
                <label for="fAnioDesde" class="form-label small fw-semibold mb-1">Año desde</label>
                <input
                    type="number"
                    id="fAnioDesde"
                    name="anio_desde"
                    class="form-control form-control-sm"
                    value="<?= e($filtros['anio_desde']) ?>"
                    placeholder="1800"
                >
            </div>

            <div class="col-6 col-lg-1">
                <label for="fAnioHasta" class="form-label small fw-semibold mb-1">Año hasta</label>
                <input
                    type="number"
                    id="fAnioHasta"
                    name="anio_hasta"
                    class="form-control form-control-sm"
                    value="<?= e($filtros['anio_hasta']) ?>"
                    placeholder="2026"
                >
            </div>

            <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2 pt-1">
                <div class="form-check form-switch m-0">
                    <input
                        class="form-check-input"
                        type="checkbox"
                        role="switch"
                        id="fSoloRep"
                        name="solo_repetidas"
                        value="1"
                        <?= $filtros['solo_repetidas'] ? 'checked' : '' ?>
                    >
                    <label class="form-check-label small fw-semibold" for="fSoloRep">
                        Solo con repetidas
                    </label>
                </div>

                <div class="d-flex gap-2">
                    <?php if ($filtrosResumen !== []): ?>
                        <a href="<?= e(url('modules/planillas/index.php')) ?>" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-x-circle me-1"></i>Limpiar
                        </a>
                    <?php endif; ?>
                    <button type="submit" class="btn btn-sm btn-primary px-3">
                        <i class="bi bi-funnel me-1"></i>Aplicar filtros
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Tabla tipo Planilla Maestra -->
<div class="card border-0 shadow-sm rounded-4 print-card">
    <div class="table-responsive">
        <table class="table table-sm table-bordered table-hover align-middle mb-0 planilla-table">
            <thead class="table-light">
                <tr>
                    <th>Código Único</th>
                    <th>País</th>
                    <th>Denominación</th>
                    <th class="text-center">Año</th>
                    <th>Ceca</th>
                    <th>Metal</th>
                    <th>Variedad</th>
                    <th class="text-center">Est.</th>
                    <th class="text-end">Cant.</th>
                    <th class="text-end">Rep.</th>
                    <th>Ubicación / Posición</th>
                    <th>Ref. Catálogo</th>
                    <th class="text-end">Val. Unit.</th>
                    <th class="text-end">Val. Total</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($rows === []): ?>
                    <tr>
                        <td colspan="14" class="text-center py-5 text-muted">
                            No hay registros que coincidan con los filtros seleccionados.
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
                            <td><?= e($r['ceca'] ?? '') ?></td>
                            <td><?= e($r['metal'] ?? '') ?></td>
                            <td><?= e($r['variedad']) ?></td>
                            <td class="text-center">
                                <span class="badge <?= e($consMeta['badge']) ?>"><?= e($consMeta['short']) ?></span>
                            </td>
                            <td class="text-end fw-semibold"><?= number_format((int) $r['cantidad'], 0, ',', '.') ?></td>
                            <td class="text-end"><?= number_format((int) $r['repetidas'], 0, ',', '.') ?></td>
                            <td class="text-nowrap"><?= e(format_ubicacion_completa($r['ubicacion_codigo'], $r['posicion_exacta'])) ?></td>
                            <td><?= e($r['referencia_catalogo'] ?? '') ?></td>
                            <td class="text-end text-nowrap">$<?= number_format((float) $r['valor_estimado'], 2, ',', '.') ?></td>
                            <td class="text-end fw-semibold text-nowrap">$<?= number_format((float) $r['valor_total'], 2, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <?php if ($rows !== []): ?>
            <tfoot class="table-light fw-bold">
                <tr>
                    <td colspan="8" class="text-end">
                        TOTALES (<?= number_format($totalVariedades, 0, ',', '.') ?> variedad<?= $totalVariedades === 1 ? '' : 'es' ?>):
                    </td>
                    <td class="text-end"><?= number_format($totalCantidad, 0, ',', '.') ?></td>
                    <td class="text-end"><?= number_format($totalRepetidas, 0, ',', '.') ?></td>
                    <td colspan="3" class="text-end">Valor Total Estimado:</td>
                    <td class="text-end text-nowrap">$<?= number_format($totalValor, 2, ',', '.') ?></td>
                </tr>
            </tfoot>
            <?php endif; ?>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
