<?php
declare(strict_types=1);

use App\Core\Url;

require __DIR__ . '/_nav.php';
?>

<div class="cs-card mb-4 no-print">
    <div class="card-body p-3 p-lg-4">
        <form method="GET" action="<?= Url::e(Url::to('/planillas/repetidas')) ?>" class="row g-3 align-items-end">
            <?php if (!Url::usePrettyUrls()): ?><input type="hidden" name="route" value="/planillas/repetidas"><?php endif; ?>

            <div class="col-12 col-md-5">
                <label for="fPaisRep" class="form-label small fw-semibold text-navy mb-1">País</label>
                <select id="fPaisRep" name="pais_id" class="form-select form-select-sm">
                    <option value="">Todos los países</option>
                    <?php foreach ($paises as $p): ?>
                        <option value="<?= (int) $p['id'] ?>" <?= $filtros['pais_id'] === (int) $p['id'] ? 'selected' : '' ?>><?= Url::e($p['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-5">
                <label for="fAlbumRep" class="form-label small fw-semibold text-navy mb-1">Álbum</label>
                <select id="fAlbumRep" name="album_id" class="form-select form-select-sm">
                    <option value="">Todos los álbumes</option>
                    <?php foreach ($albumes as $a): ?>
                        <option value="<?= (int) $a['id'] ?>" <?= $filtros['album_id'] === (int) $a['id'] ? 'selected' : '' ?>><?= Url::e($a['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-2 d-flex justify-content-end gap-2">
                <?php if ($filtros['pais_id'] > 0 || $filtros['album_id'] > 0): ?>
                    <a href="<?= Url::e(Url::to('/planillas/repetidas')) ?>" class="btn btn-sm btn-cs-outline-navy" title="Limpiar"><i class="bi bi-x-circle"></i></a>
                <?php endif; ?>
                <button type="submit" class="btn btn-sm btn-cs-navy w-100"><i class="bi bi-funnel me-1"></i>Filtrar</button>
            </div>
        </form>
    </div>
</div>

<div class="cs-card print-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-sm cs-table align-middle mb-0 planilla-table">
            <thead>
                <tr>
                    <th class="ps-3">País</th>
                    <th>Álbum</th>
                    <th>Denominación</th>
                    <th class="text-center" style="width: 75px;">Año</th>
                    <th class="text-end" style="width: 110px;">Repetidas</th>
                    <th class="text-end" style="width: 100px;">Cant. Total</th>
                    <th class="pe-3">Descripción</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($rows === []): ?>
                    <tr><td colspan="7" class="text-center py-5 text-muted">No existen monedas con repetidas disponibles.</td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td class="ps-3 fw-semibold text-navy"><?= Url::e($r['pais_nombre']) ?></td>
                            <td><?= !empty($r['album_nombre']) ? Url::e($r['album_nombre']) : '<span class="text-muted">Sin álbum</span>' ?></td>
                            <td><a href="<?= Url::e(Url::to('/monedas/ver/' . (int) $r['id'])) ?>" class="text-decoration-none text-navy fw-semibold"><?= Url::e($r['denominacion']) ?></a></td>
                            <td class="text-center"><?= $r['anio'] !== null ? (int) $r['anio'] : '&mdash;' ?></td>
                            <td class="text-end fw-bold text-success"><?= number_format((int) $r['repetidas'], 0, ',', '.') ?></td>
                            <td class="text-end text-navy"><?= number_format((int) $r['cantidad'], 0, ',', '.') ?></td>
                            <td class="pe-3 small text-muted"><?= Url::e($r['descripcion'] ?? '') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <?php if ($rows !== []): ?>
            <tfoot class="fw-bold" style="background-color: var(--cs-navy-tint);">
                <tr>
                    <td colspan="4" class="ps-3 text-end text-navy">TOTALES (<?= number_format($totalRegistrosRep, 0, ',', '.') ?> registro<?= $totalRegistrosRep === 1 ? '' : 's' ?>):</td>
                    <td class="text-end text-success"><?= number_format($totalPiezasRep, 0, ',', '.') ?></td>
                    <td colspan="2"></td>
                </tr>
            </tfoot>
            <?php endif; ?>
        </table>
    </div>
</div>
