<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/_helpers.php';

require_permission('planillas.ver');

$pdo             = getDB();
$movimientoTipos = movimiento_tipos_catalogo();

$filtros    = parse_filtros_movimientos($_GET);
$page       = isset($_GET['page']) && ctype_digit((string) $_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$perPage    = 25;
$totalRows  = count_planilla_movimientos($pdo, $filtros);
$totalPages = max(1, (int) ceil($totalRows / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;
$rows   = query_planilla_movimientos($pdo, $filtros, $perPage, $offset);

$filtrosResumen = [];
if ($filtros['tipo_mov'] !== '') {
    $filtrosResumen[] = 'Tipo: ' . ($movimientoTipos[$filtros['tipo_mov']]['label'] ?? $filtros['tipo_mov']);
}
if ($filtros['fecha_desde'] !== '' || $filtros['fecha_hasta'] !== '') {
    $filtrosResumen[] = 'Fecha: ' . ($filtros['fecha_desde'] !== '' ? $filtros['fecha_desde'] : '...')
        . ' a ' . ($filtros['fecha_hasta'] !== '' ? $filtros['fecha_hasta'] : '...');
}
if ($filtros['q'] !== '') {
    $filtrosResumen[] = 'Búsqueda: ' . $filtros['q'];
}

$buildPageUrl = static function (int $targetPage) use ($filtros): string {
    $query = [];
    foreach ($filtros as $k => $v) {
        if ($v !== '') {
            $query[$k] = $v;
        }
    }
    $query['page'] = $targetPage;
    return url('modules/planillas/movimientos.php') . '?' . http_build_query($query);
};

$pageTitle         = 'Planilla de Movimientos';
$activePage        = 'planillas';
$planillaTab       = 'movimientos';
$planillaTitulo    = 'Planilla de Movimientos';
$planillaSubtitulo = 'Auditoría cronológica global de entradas, salidas, canjes y ajustes de inventario.';
$exportUrl         = planilla_export_url('movimientos', $filtros);

require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/_nav.php';
?>

<!-- Filtros -->
<div class="card border-0 shadow-sm rounded-4 mb-4 no-print">
    <div class="card-body p-3 p-lg-4">
        <form method="GET" action="<?= e(url('modules/planillas/movimientos.php')) ?>" class="row g-3 align-items-end">
            <div class="col-12 col-md-4">
                <label for="fQMov" class="form-label small fw-semibold mb-1">Buscar moneda</label>
                <input
                    type="search"
                    id="fQMov"
                    name="q"
                    class="form-control form-control-sm"
                    value="<?= e($filtros['q']) ?>"
                    placeholder="Código único o denominación..."
                >
            </div>

            <div class="col-12 col-sm-4 col-md-2">
                <label for="fTipoMov" class="form-label small fw-semibold mb-1">Tipo</label>
                <select id="fTipoMov" name="tipo_mov" class="form-select form-select-sm">
                    <option value="">Todos</option>
                    <?php foreach ($movimientoTipos as $key => $meta): ?>
                        <option value="<?= e($key) ?>" <?= $filtros['tipo_mov'] === $key ? 'selected' : '' ?>>
                            <?= e($meta['label']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-6 col-sm-4 col-md-2">
                <label for="fFechaDesde" class="form-label small fw-semibold mb-1">Desde</label>
                <input
                    type="date"
                    id="fFechaDesde"
                    name="fecha_desde"
                    class="form-control form-control-sm"
                    value="<?= e($filtros['fecha_desde']) ?>"
                >
            </div>

            <div class="col-6 col-sm-4 col-md-2">
                <label for="fFechaHasta" class="form-label small fw-semibold mb-1">Hasta</label>
                <input
                    type="date"
                    id="fFechaHasta"
                    name="fecha_hasta"
                    class="form-control form-control-sm"
                    value="<?= e($filtros['fecha_hasta']) ?>"
                >
            </div>

            <div class="col-12 col-md-2 d-flex justify-content-end gap-2">
                <?php if ($filtrosResumen !== []): ?>
                    <a href="<?= e(url('modules/planillas/movimientos.php')) ?>" class="btn btn-sm btn-outline-secondary" title="Limpiar">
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

<!-- Tabla de movimientos -->
<div class="card border-0 shadow-sm rounded-4 print-card">
    <div class="card-header bg-white border-bottom py-2 px-3 d-flex justify-content-between align-items-center small text-muted no-print">
        <span>Total de movimientos: <strong><?= number_format($totalRows, 0, ',', '.') ?></strong></span>
        <span>Página <strong><?= $page ?></strong> de <strong><?= $totalPages ?></strong></span>
    </div>

    <div class="table-responsive">
        <table class="table table-sm table-bordered table-hover align-middle mb-0 planilla-table">
            <thead class="table-light">
                <tr>
                    <th style="width: 145px;">Fecha / Hora</th>
                    <th style="width: 110px;">Tipo</th>
                    <th style="width: 140px;">Código Moneda</th>
                    <th>País</th>
                    <th>Denominación / Año</th>
                    <th class="text-end" style="width: 85px;">Cant.</th>
                    <th>Observación</th>
                    <th style="width: 150px;">Usuario</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($rows === []): ?>
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            No se encontraron movimientos con los filtros seleccionados.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rows as $mv): ?>
                        <?php
                        $mvMeta = $movimientoTipos[$mv['tipo']] ?? $movimientoTipos['ajuste'];
                        $qty    = (int) $mv['cantidad'];
                        $prefix = ($mv['tipo'] === 'entrada' || ($mv['tipo'] === 'ajuste' && $qty > 0)) ? '+' : '';
                        if ($mv['tipo'] === 'salida' || $mv['tipo'] === 'canje') {
                            $prefix = '-';
                        }
                        ?>
                        <tr>
                            <td class="text-nowrap small"><?= e(date('d/m/Y H:i', strtotime((string) $mv['fecha']))) ?></td>
                            <td>
                                <span class="badge <?= e($mvMeta['badge']) ?>"><?= e($mvMeta['label']) ?></span>
                            </td>
                            <td class="font-monospace fw-semibold text-nowrap">
                                <a href="<?= e(url('modules/monedas/ver.php?id=' . (int) $mv['moneda_id'])) ?>" class="text-decoration-none text-dark">
                                    <?= e($mv['codigo_unico']) ?>
                                </a>
                            </td>
                            <td><?= e($mv['pais_nombre']) ?></td>
                            <td><?= e($mv['denominacion']) ?> (<?= (int) $mv['anio'] ?>)</td>
                            <td class="text-end fw-bold"><?= e($prefix . $qty) ?></td>
                            <td><?= e($mv['observacion'] ?? '') ?></td>
                            <td><?= e($mv['usuario_nombre']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
    <div class="card-footer bg-white border-top py-3 px-4 no-print">
        <nav aria-label="Paginación de movimientos">
            <ul class="pagination pagination-sm justify-content-center mb-0">
                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= e($buildPageUrl(max(1, $page - 1))) ?>"><i class="bi bi-chevron-left"></i></a>
                </li>
                <?php
                $startPage = max(1, $page - 2);
                $endPage   = min($totalPages, $page + 2);
                for ($p = $startPage; $p <= $endPage; $p++):
                ?>
                    <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                        <a class="page-link" href="<?= e($buildPageUrl($p)) ?>"><?= $p ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= e($buildPageUrl(min($totalPages, $page + 1))) ?>"><i class="bi bi-chevron-right"></i></a>
                </li>
            </ul>
        </nav>
    </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
