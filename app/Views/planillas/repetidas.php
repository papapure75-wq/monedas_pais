<?php
declare(strict_types=1);

use App\Controllers\PlanillaController;
use App\Core\Url;

require __DIR__ . '/_nav.php';
?>

<div class="card border-0 shadow-sm rounded-4 mb-4 no-print">
    <div class="card-body p-3 p-lg-4">
        <form method="GET" action="<?= Url::e(Url::to('/planillas/repetidas')) ?>" class="row g-3 align-items-end">
            <?php if (!Url::usePrettyUrls()): ?><input type="hidden" name="route" value="/planillas/repetidas"><?php endif; ?>

            <div class="col-12 col-md-5">
                <label for="fPaisRep" class="form-label small fw-semibold mb-1">País / Emisor</label>
                <select id="fPaisRep" name="pais_id" class="form-select form-select-sm">
                    <option value="">Todos los países</option>
                    <?php foreach ($paises as $p): ?>
                        <option value="<?= (int) $p['id'] ?>" <?= $filtros['pais_id'] === (int) $p['id'] ? 'selected' : '' ?>><?= Url::e($p['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-5">
                <label for="fUbiRep" class="form-label small fw-semibold mb-1">Ubicación</label>
                <select id="fUbiRep" name="ubicacion_id" class="form-select form-select-sm">
                    <option value="">Todas las ubicaciones</option>
                    <?php foreach ($ubicaciones as $u): ?>
                        <option value="<?= (int) $u['id'] ?>" <?= $filtros['ubicacion_id'] === (int) $u['id'] ? 'selected' : '' ?>><?= Url::e($u['codigo']) ?> &mdash; <?= Url::e($u['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-2 d-flex justify-content-end gap-2">
                <?php if ($filtros['pais_id'] > 0 || $filtros['ubicacion_id'] > 0): ?>
                    <a href="<?= Url::e(Url::to('/planillas/repetidas')) ?>" class="btn btn-sm btn-outline-secondary" title="Limpiar"><i class="bi bi-x-circle"></i></a>
                <?php endif; ?>
                <button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-funnel me-1"></i>Filtrar</button>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 print-card">
    <div class="table-responsive">
        <table class="table table-sm table-bordered table-hover align-middle mb-0 planilla-table">
            <thead class="table-light">
                <tr>
                    <th>Código</th><th>País</th><th>Denominación</th><th class="text-center">Año</th>
                    <th>Variedad</th><th class="text-center">Est.</th><th class="text-end">Cant. Repetida</th>
                    <th>Ubicación Exacta</th><th class="text-end">Val. Unit.</th><th class="text-end">Val. Total Rep.</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($rows === []): ?>
                    <tr><td colspan="10" class="text-center py-5 text-muted">No existen monedas con repetidas disponibles.</td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $r): ?>
                        <?php $consMeta = $conservaciones[$r['conservacion']] ?? $conservaciones['MBC']; ?>
                        <tr>
                            <td class="font-monospace fw-semibold text-nowrap"><a href="<?= Url::e(Url::to('/monedas/ver/' . (int) $r['id'])) ?>" class="text-decoration-none text-dark"><?= Url::e($r['codigo_unico']) ?></a></td>
                            <td><?= Url::e($r['pais_nombre']) ?></td>
                            <td><?= Url::e($r['denominacion']) ?></td>
                            <td class="text-center"><?= (int) $r['anio'] ?></td>
                            <td><?= Url::e($r['variedad']) ?></td>
                            <td class="text-center"><span class="badge <?= Url::e($consMeta['badge']) ?>"><?= Url::e($consMeta['short']) ?></span></td>
                            <td class="text-end fw-bold text-success"><?= number_format((int) $r['repetidas'], 0, ',', '.') ?></td>
                            <td class="text-nowrap"><?= Url::e(PlanillaController::formatUbicacion($r['ubicacion_codigo'], $r['posicion_exacta'])) ?></td>
                            <td class="text-end text-nowrap">$<?= number_format((float) $r['valor_estimado'], 2, ',', '.') ?></td>
                            <td class="text-end fw-semibold text-nowrap">$<?= number_format((float) $r['valor_total_repetidas'], 2, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <?php if ($rows !== []): ?>
            <tfoot class="table-light fw-bold">
                <tr>
                    <td colspan="6" class="text-end">TOTALES (<?= number_format($totalVariedadesRep, 0, ',', '.') ?> variedad<?= $totalVariedadesRep === 1 ? '' : 'es' ?>):</td>
                    <td class="text-end text-success"><?= number_format($totalPiezasRep, 0, ',', '.') ?></td>
                    <td colspan="2" class="text-end">Valor Total en Repetidas:</td>
                    <td class="text-end text-nowrap">$<?= number_format($totalValorRep, 2, ',', '.') ?></td>
                </tr>
            </tfoot>
            <?php endif; ?>
        </table>
    </div>
</div>
