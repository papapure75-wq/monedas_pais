<?php
declare(strict_types=1);

use App\Core\Url;

require __DIR__ . '/_nav.php';

$buildPageUrl = static function (int $targetPage) use ($filtros): string {
    $query = [];
    foreach ($filtros as $k => $v) {
        if ($v !== '') {
            $query[$k] = $v;
        }
    }
    $query['page'] = $targetPage;
    return Url::to('/planillas/movimientos?' . http_build_query($query));
};
?>

<div class="card border-0 shadow-sm rounded-4 mb-4 no-print">
    <div class="card-body p-3 p-lg-4">
        <form method="GET" action="<?= Url::e(Url::to('/planillas/movimientos')) ?>" class="row g-3 align-items-end">
            <?php if (!Url::usePrettyUrls()): ?><input type="hidden" name="route" value="/planillas/movimientos"><?php endif; ?>

            <div class="col-12 col-md-4">
                <label for="fQMov" class="form-label small fw-semibold mb-1">Buscar moneda</label>
                <input type="search" id="fQMov" name="q" class="form-control form-control-sm" value="<?= Url::e($filtros['q']) ?>" placeholder="Código único o denominación...">
            </div>
            <div class="col-12 col-sm-4 col-md-2">
                <label for="fTipoMov" class="form-label small fw-semibold mb-1">Tipo</label>
                <select id="fTipoMov" name="tipo_mov" class="form-select form-select-sm">
                    <option value="">Todos</option>
                    <?php foreach ($movimientoTipos as $key => $meta): ?>
                        <option value="<?= Url::e($key) ?>" <?= $filtros['tipo_mov'] === $key ? 'selected' : '' ?>><?= Url::e($meta['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-sm-4 col-md-2">
                <label for="fFechaDesde" class="form-label small fw-semibold mb-1">Desde</label>
                <input type="date" id="fFechaDesde" name="fecha_desde" class="form-control form-control-sm" value="<?= Url::e($filtros['fecha_desde']) ?>">
            </div>
            <div class="col-6 col-sm-4 col-md-2">
                <label for="fFechaHasta" class="form-label small fw-semibold mb-1">Hasta</label>
                <input type="date" id="fFechaHasta" name="fecha_hasta" class="form-control form-control-sm" value="<?= Url::e($filtros['fecha_hasta']) ?>">
            </div>
            <div class="col-12 col-md-2 d-flex justify-content-end gap-2">
                <?php if ($filtrosResumen !== []): ?>
                    <a href="<?= Url::e(Url::to('/planillas/movimientos')) ?>" class="btn btn-sm btn-outline-secondary" title="Limpiar"><i class="bi bi-x-circle"></i></a>
                <?php endif; ?>
                <button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-funnel me-1"></i>Filtrar</button>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 print-card">
    <div class="card-header bg-white border-bottom py-2 px-3 d-flex justify-content-between align-items-center small text-muted no-print">
        <span>Total de movimientos: <strong><?= number_format($totalRows, 0, ',', '.') ?></strong></span>
        <span>Página <strong><?= $page ?></strong> de <strong><?= $totalPages ?></strong></span>
    </div>

    <div class="table-responsive">
        <table class="table table-sm table-bordered table-hover align-middle mb-0 planilla-table">
            <thead class="table-light">
                <tr>
                    <th style="width: 145px;">Fecha / Hora</th><th style="width: 110px;">Tipo</th>
                    <th style="width: 140px;">Código Moneda</th><th>País</th><th>Denominación / Año</th>
                    <th class="text-end" style="width: 85px;">Cant.</th><th>Observación</th><th style="width: 150px;">Usuario</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($rows === []): ?>
                    <tr><td colspan="8" class="text-center py-5 text-muted">No se encontraron movimientos.</td></tr>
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
                            <td class="text-nowrap small"><?= Url::e(date('d/m/Y H:i', strtotime((string) $mv['fecha']))) ?></td>
                            <td><span class="badge <?= Url::e($mvMeta['badge']) ?>"><?= Url::e($mvMeta['label']) ?></span></td>
                            <td class="font-monospace fw-semibold text-nowrap"><a href="<?= Url::e(Url::to('/monedas/ver/' . (int) $mv['moneda_id'])) ?>" class="text-decoration-none text-dark"><?= Url::e($mv['codigo_unico']) ?></a></td>
                            <td><?= Url::e($mv['pais_nombre']) ?></td>
                            <td><?= Url::e($mv['denominacion']) ?> (<?= (int) $mv['anio'] ?>)</td>
                            <td class="text-end fw-bold"><?= Url::e($prefix . $qty) ?></td>
                            <td><?= Url::e($mv['observacion'] ?? '') ?></td>
                            <td><?= Url::e($mv['usuario_nombre']) ?></td>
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
                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="<?= Url::e($buildPageUrl(max(1, $page - 1))) ?>"><i class="bi bi-chevron-left"></i></a></li>
                <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
                    <li class="page-item <?= $p === $page ? 'active' : '' ?>"><a class="page-link" href="<?= Url::e($buildPageUrl($p)) ?>"><?= $p ?></a></li>
                <?php endfor; ?>
                <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>"><a class="page-link" href="<?= Url::e($buildPageUrl(min($totalPages, $page + 1))) ?>"><i class="bi bi-chevron-right"></i></a></li>
            </ul>
        </nav>
    </div>
    <?php endif; ?>
</div>
