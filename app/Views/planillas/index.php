<?php
declare(strict_types=1);

use App\Core\Url;

require __DIR__ . '/_nav.php';
?>

<div class="cs-card mb-4 no-print">
    <div class="card-body p-3 p-lg-4">
        <form method="GET" action="<?= Url::e(Url::to('/planillas')) ?>" class="row g-3 align-items-end">
            <?php if (!Url::usePrettyUrls()): ?><input type="hidden" name="route" value="/planillas"><?php endif; ?>

            <div class="col-12 col-lg-3">
                <label for="fQ" class="form-label small fw-semibold text-navy mb-1">Buscar en descripción / texto</label>
                <input type="search" id="fQ" name="q" class="form-control form-control-sm" value="<?= Url::e($filtros['q']) ?>" placeholder="Ej. página 4, conmemorativa...">
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <label for="fPais" class="form-label small fw-semibold text-navy mb-1">País</label>
                <input type="search" class="form-control form-control-sm mb-1" placeholder="Filtrar país..." data-select-search="fPais">
                <select id="fPais" name="pais_id" class="form-select form-select-sm">
                    <option value="">Todos los países</option>
                    <?php foreach ($paises as $p): ?>
                        <option value="<?= (int) $p['id'] ?>" <?= $filtros['pais_id'] === (int) $p['id'] ? 'selected' : '' ?>><?= Url::e($p['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <label for="fAlbum" class="form-label small fw-semibold text-navy mb-1">Álbum</label>
                <select id="fAlbum" name="album_id" class="form-select form-select-sm">
                    <option value="">Todos los álbumes</option>
                    <?php foreach ($albumes as $a): ?>
                        <option value="<?= (int) $a['id'] ?>" <?= $filtros['album_id'] === (int) $a['id'] ? 'selected' : '' ?>><?= Url::e($a['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <label for="fAnio" class="form-label small fw-semibold text-navy mb-1">Año</label>
                <input type="number" id="fAnio" name="anio" class="form-control form-control-sm" value="<?= Url::e($filtros['anio']) ?>" placeholder="Ej. 1998">
            </div>

            <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2 pt-1">
                <div class="form-check form-switch m-0">
                    <input class="form-check-input" type="checkbox" role="switch" id="fSoloRep" name="solo_repetidas" value="1" <?= $filtros['solo_repetidas'] ? 'checked' : '' ?>>
                    <label class="form-check-label small fw-semibold text-navy" for="fSoloRep">Solo repetidas</label>
                </div>
                <div class="d-flex gap-2">
                    <?php if ($filtrosResumen !== []): ?>
                        <a href="<?= Url::e(Url::to('/planillas')) ?>" class="btn btn-sm btn-cs-outline-navy"><i class="bi bi-x-circle me-1"></i>Limpiar</a>
                    <?php endif; ?>
                    <button type="submit" class="btn btn-sm btn-cs-navy px-3"><i class="bi bi-funnel me-1"></i>Aplicar filtros</button>
                </div>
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
                    <th class="text-end" style="width: 105px;">Cant. Total</th>
                    <th class="text-end" style="width: 90px;">Repetidas</th>
                    <th class="pe-3">Descripción</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($rows === []): ?>
                    <tr><td colspan="7" class="text-center py-5 text-muted">No hay registros que coincidan con los filtros.</td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td class="ps-3 fw-semibold text-navy"><?= Url::e($r['pais_nombre']) ?></td>
                            <td><?= !empty($r['album_nombre']) ? Url::e($r['album_nombre']) : '<span class="text-muted">Sin álbum</span>' ?></td>
                            <td>
                                <a href="<?= Url::e(Url::to('/monedas/ver/' . (int) $r['id'])) ?>" class="text-decoration-none text-navy fw-semibold">
                                    <?= Url::e($r['denominacion']) ?>
                                </a>
                            </td>
                            <td class="text-center"><?= $r['anio'] !== null ? (int) $r['anio'] : '&mdash;' ?></td>
                            <td class="text-end fw-semibold text-navy"><?= number_format((int) $r['cantidad'], 0, ',', '.') ?></td>
                            <td class="text-end"><?= number_format((int) $r['repetidas'], 0, ',', '.') ?></td>
                            <td class="pe-3 small text-muted"><?= Url::e($r['descripcion'] ?? '') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <?php if ($rows !== []): ?>
            <tfoot class="fw-bold" style="background-color: var(--cs-navy-tint);">
                <tr>
                    <td colspan="4" class="ps-3 text-end text-navy">TOTALES (<?= number_format($totalRegistros, 0, ',', '.') ?> registro<?= $totalRegistros === 1 ? '' : 's' ?>):</td>
                    <td class="text-end text-navy"><?= number_format($totalCantidad, 0, ',', '.') ?></td>
                    <td class="text-end text-navy"><?= number_format($totalRepetidas, 0, ',', '.') ?></td>
                    <td></td>
                </tr>
            </tfoot>
            <?php endif; ?>
        </table>
    </div>
</div>
