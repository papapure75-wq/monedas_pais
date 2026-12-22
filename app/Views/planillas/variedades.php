<?php
declare(strict_types=1);

use App\Controllers\PlanillaController;
use App\Core\Url;

require __DIR__ . '/_nav.php';
?>

<div class="card border-0 shadow-sm rounded-4 mb-4 no-print">
    <div class="card-body p-3 p-lg-4">
        <form method="GET" action="<?= Url::e(Url::to('/planillas/variedades')) ?>" class="row g-3 align-items-end">
            <?php if (!Url::usePrettyUrls()): ?><input type="hidden" name="route" value="/planillas/variedades"><?php endif; ?>

            <div class="col-12 col-md-4">
                <label for="fPaisVar" class="form-label small fw-semibold mb-1">País / Emisor</label>
                <select id="fPaisVar" name="pais_id" class="form-select form-select-sm">
                    <option value="">Todos los países</option>
                    <?php foreach ($paises as $p): ?>
                        <option value="<?= (int) $p['id'] ?>" <?= $filtros['pais_id'] === (int) $p['id'] ? 'selected' : '' ?>><?= Url::e($p['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-4">
                <label for="fDenomVar" class="form-label small fw-semibold mb-1">Denominación</label>
                <input type="text" id="fDenomVar" name="denominacion" class="form-control form-control-sm" value="<?= Url::e($filtros['denominacion']) ?>" placeholder="Ej. 5 Bolívares...">
            </div>
            <div class="col-12 col-md-4">
                <label for="fMetalVar" class="form-label small fw-semibold mb-1">Metal</label>
                <input type="text" id="fMetalVar" name="metal" list="metalesListVar" class="form-control form-control-sm" value="<?= Url::e($filtros['metal']) ?>" placeholder="Ej. Plata...">
                <datalist id="metalesListVar">
                    <?php foreach ($metales as $met): ?><option value="<?= Url::e($met) ?>"></option><?php endforeach; ?>
                </datalist>
            </div>
            <div class="col-12 d-flex justify-content-end gap-2">
                <?php if ($filtrosResumen !== []): ?>
                    <a href="<?= Url::e(Url::to('/planillas/variedades')) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-x-circle me-1"></i>Limpiar</a>
                <?php endif; ?>
                <button type="submit" class="btn btn-sm btn-primary px-3"><i class="bi bi-funnel me-1"></i>Filtrar</button>
            </div>
        </form>
    </div>
</div>

<?php if ($grupos === []): ?>
    <div class="card border-0 shadow-sm rounded-4"><div class="card-body text-center py-5 text-muted">No se encontraron variedades.</div></div>
<?php else: ?>
    <div class="mb-3 small text-muted no-print">
        Se encontraron <strong><?= count($grupos) ?></strong> serie(s) y <strong><?= $totalRows ?></strong> variedad(es) registradas.
    </div>
    <?php foreach ($grupos as $grupo): ?>
        <?php $varCount = count($grupo['items']); ?>
        <div class="card border-0 shadow-sm rounded-4 mb-3 print-card">
            <div class="card-header bg-light border-bottom py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="fw-bold text-dark">
                    <?= Url::e($grupo['pais']) ?> <span class="text-muted mx-1">&rarr;</span>
                    <?= Url::e($grupo['denominacion']) ?> <span class="text-muted mx-1">&rarr;</span>
                    <span class="badge text-bg-dark"><?= $grupo['anio'] ?></span>
                </div>
                <div class="small">
                    <span class="badge rounded-pill text-bg-primary me-1"><?= $varCount ?> variedad<?= $varCount === 1 ? '' : 'es' ?></span>
                    <span class="badge rounded-pill text-bg-light border text-dark"><?= number_format($grupo['total_piezas'], 0, ',', '.') ?> pieza<?= $grupo['total_piezas'] === 1 ? '' : 's' ?></span>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-bordered table-hover align-middle mb-0 planilla-table">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 140px;">Código</th><th>Variedad</th><th>Ceca</th><th>Metal</th>
                            <th class="text-center" style="width: 70px;">Est.</th><th class="text-end" style="width: 80px;">Cant.</th>
                            <th>Ubicación / Posición</th><th>Ref. Catálogo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($grupo['items'] as $item): ?>
                            <?php $consMeta = $conservaciones[$item['conservacion']] ?? $conservaciones['MBC']; ?>
                            <tr>
                                <td class="font-monospace fw-semibold text-nowrap"><a href="<?= Url::e(Url::to('/monedas/ver/' . (int) $item['id'])) ?>" class="text-decoration-none text-dark"><?= Url::e($item['codigo_unico']) ?></a></td>
                                <td class="fw-semibold"><?= Url::e($item['variedad']) ?></td>
                                <td><?= Url::e($item['ceca'] ?? '') ?></td>
                                <td><?= Url::e($item['metal'] ?? '') ?></td>
                                <td class="text-center"><span class="badge <?= Url::e($consMeta['badge']) ?>"><?= Url::e($consMeta['short']) ?></span></td>
                                <td class="text-end fw-semibold"><?= number_format((int) $item['cantidad'], 0, ',', '.') ?></td>
                                <td class="text-nowrap"><?= Url::e(PlanillaController::formatUbicacion($item['ubicacion_codigo'], $item['posicion_exacta'])) ?></td>
                                <td><?= Url::e($item['referencia_catalogo'] ?? '') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
