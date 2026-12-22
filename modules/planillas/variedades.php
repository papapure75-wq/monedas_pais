<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/_helpers.php';

require_permission('planillas.ver');

$pdo            = getDB();
$paises         = fetch_paises($pdo);
$metales        = fetch_metales_distintos($pdo);
$conservaciones = conservacion_catalogo();

$filtros = parse_filtros_variedades($_GET);
$rows    = query_planilla_variedades($pdo, $filtros);

// Agrupar por País -> Denominación -> Año
$grupos = [];
foreach ($rows as $r) {
    $groupKey = $r['pais_nombre'] . '||' . $r['denominacion'] . '||' . $r['anio'];
    if (!isset($grupos[$groupKey])) {
        $grupos[$groupKey] = [
            'pais'         => $r['pais_nombre'],
            'denominacion' => $r['denominacion'],
            'anio'         => (int) $r['anio'],
            'items'        => [],
            'total_piezas' => 0,
        ];
    }
    $grupos[$groupKey]['items'][]       = $r;
    $grupos[$groupKey]['total_piezas'] += (int) $r['cantidad'];
}

$filtrosResumen = [];
if ($filtros['pais_id'] > 0) {
    foreach ($paises as $p) {
        if ((int) $p['id'] === $filtros['pais_id']) {
            $filtrosResumen[] = 'País: ' . $p['nombre'];
            break;
        }
    }
}
if ($filtros['denominacion'] !== '') {
    $filtrosResumen[] = 'Denominación: ' . $filtros['denominacion'];
}
if ($filtros['metal'] !== '') {
    $filtrosResumen[] = 'Metal: ' . $filtros['metal'];
}

$pageTitle         = 'Planilla de Variedades Agrupadas';
$activePage        = 'planillas';
$planillaTab       = 'variedades';
$planillaTitulo    = 'Planilla de Variedades Agrupadas';
$planillaSubtitulo = 'Revisión de variedades agrupadas por País → Denominación → Año.';
$exportUrl         = planilla_export_url('variedades', $filtros);

require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/_nav.php';
?>

<!-- Filtros -->
<div class="card border-0 shadow-sm rounded-4 mb-4 no-print">
    <div class="card-body p-3 p-lg-4">
        <form method="GET" action="<?= e(url('modules/planillas/variedades.php')) ?>" class="row g-3 align-items-end">
            <div class="col-12 col-md-4">
                <label for="fPaisVar" class="form-label small fw-semibold mb-1">País / Emisor</label>
                <select id="fPaisVar" name="pais_id" class="form-select form-select-sm">
                    <option value="">Todos los países</option>
                    <?php foreach ($paises as $p): ?>
                        <option value="<?= (int) $p['id'] ?>" <?= $filtros['pais_id'] === (int) $p['id'] ? 'selected' : '' ?>>
                            <?= e($p['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-12 col-md-4">
                <label for="fDenomVar" class="form-label small fw-semibold mb-1">Denominación</label>
                <input
                    type="text"
                    id="fDenomVar"
                    name="denominacion"
                    class="form-control form-control-sm"
                    value="<?= e($filtros['denominacion']) ?>"
                    placeholder="Ej. 5 Bolívares, 1 Dólar..."
                >
            </div>

            <div class="col-12 col-md-4">
                <label for="fMetalVar" class="form-label small fw-semibold mb-1">Metal</label>
                <input
                    type="text"
                    id="fMetalVar"
                    name="metal"
                    list="metalesListVar"
                    class="form-control form-control-sm"
                    value="<?= e($filtros['metal']) ?>"
                    placeholder="Ej. Plata, Níquel..."
                >
                <datalist id="metalesListVar">
                    <?php foreach ($metales as $met): ?>
                        <option value="<?= e($met) ?>"></option>
                    <?php endforeach; ?>
                </datalist>
            </div>

            <div class="col-12 d-flex justify-content-end gap-2">
                <?php if ($filtrosResumen !== []): ?>
                    <a href="<?= e(url('modules/planillas/variedades.php')) ?>" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-x-circle me-1"></i>Limpiar
                    </a>
                <?php endif; ?>
                <button type="submit" class="btn btn-sm btn-primary px-3">
                    <i class="bi bi-funnel me-1"></i>Filtrar
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Vista agrupada -->
<?php if ($grupos === []): ?>
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body text-center py-5 text-muted">
            No se encontraron variedades con los filtros seleccionados.
        </div>
    </div>
<?php else: ?>
    <div class="mb-3 small text-muted no-print">
        Se encontraron <strong><?= count($grupos) ?></strong> serie(s) y <strong><?= count($rows) ?></strong> variedad(es) registradas.
    </div>

    <?php foreach ($grupos as $grupo): ?>
        <?php $varCount = count($grupo['items']); ?>
        <div class="card border-0 shadow-sm rounded-4 mb-3 print-card">
            <div class="card-header bg-light border-bottom py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="fw-bold text-dark">
                    <span><?= e($grupo['pais']) ?></span>
                    <span class="text-muted mx-1">&rarr;</span>
                    <span><?= e($grupo['denominacion']) ?></span>
                    <span class="text-muted mx-1">&rarr;</span>
                    <span class="badge text-bg-dark"><?= $grupo['anio'] ?></span>
                </div>
                <div class="small">
                    <span class="badge rounded-pill text-bg-primary me-1">
                        <?= $varCount ?> variedad<?= $varCount === 1 ? '' : 'es' ?> distinta<?= $varCount === 1 ? '' : 's' ?>
                    </span>
                    <span class="badge rounded-pill text-bg-light border text-dark">
                        <?= number_format($grupo['total_piezas'], 0, ',', '.') ?> pieza<?= $grupo['total_piezas'] === 1 ? '' : 's' ?>
                    </span>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-bordered table-hover align-middle mb-0 planilla-table">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 140px;">Código</th>
                            <th>Variedad</th>
                            <th>Ceca</th>
                            <th>Metal</th>
                            <th class="text-center" style="width: 70px;">Est.</th>
                            <th class="text-end" style="width: 80px;">Cant.</th>
                            <th>Ubicación / Posición</th>
                            <th>Ref. Catálogo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($grupo['items'] as $item): ?>
                            <?php $consMeta = $conservaciones[$item['conservacion']] ?? $conservaciones['MBC']; ?>
                            <tr>
                                <td class="font-monospace fw-semibold text-nowrap">
                                    <a href="<?= e(url('modules/monedas/ver.php?id=' . (int) $item['id'])) ?>" class="text-decoration-none text-dark">
                                        <?= e($item['codigo_unico']) ?>
                                    </a>
                                </td>
                                <td class="fw-semibold"><?= e($item['variedad']) ?></td>
                                <td><?= e($item['ceca'] ?? '') ?></td>
                                <td><?= e($item['metal'] ?? '') ?></td>
                                <td class="text-center">
                                    <span class="badge <?= e($consMeta['badge']) ?>"><?= e($consMeta['short']) ?></span>
                                </td>
                                <td class="text-end fw-semibold"><?= number_format((int) $item['cantidad'], 0, ',', '.') ?></td>
                                <td class="text-nowrap"><?= e(format_ubicacion_completa($item['ubicacion_codigo'], $item['posicion_exacta'])) ?></td>
                                <td><?= e($item['referencia_catalogo'] ?? '') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
