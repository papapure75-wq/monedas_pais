<?php
declare(strict_types=1);

use App\Core\Flag;
use App\Core\Url;

require __DIR__ . '/_nav.php';
?>

<div class="cs-filter-card mb-4 no-print">
    <form method="GET" action="<?= Url::e(Url::to('/planillas/albumes')) ?>" class="row g-2 align-items-end">
        <?php if (!Url::usePrettyUrls()): ?><input type="hidden" name="route" value="/planillas/albumes"><?php endif; ?>

        <div class="col-12 col-md-5">
            <label for="fAlbumG" class="form-label small fw-semibold text-navy mb-1">Álbum</label>
            <select id="fAlbumG" name="album_id" class="form-select js-select-album" data-placeholder="Todos los álbumes..." data-allow-clear="true">
                <option value="">Todos los álbumes</option>
                <?php foreach ($albumes as $a): ?>
                    <option value="<?= (int) $a['id'] ?>" <?= $filtros['album_id'] === (int) $a['id'] ? 'selected' : '' ?>><?= Url::e($a['nombre']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12 col-md-5">
            <label for="fPaisG" class="form-label small fw-semibold text-navy mb-1">País</label>
            <select id="fPaisG" name="pais_id" class="form-select js-select-pais" data-placeholder="Todos los países..." data-allow-clear="true">
                <option value="">Todos los países</option>
                <?php foreach ($paises as $p): ?>
                    <option value="<?= (int) $p['id'] ?>" data-iso="<?= Url::e(strtolower((string) ($p['codigo_iso'] ?? ''))) ?>" <?= $filtros['pais_id'] === (int) $p['id'] ? 'selected' : '' ?>><?= Url::e($p['nombre']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12 col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-cs-navy btn-filter-submit w-100"><i class="bi bi-funnel me-1"></i>Filtrar</button>
        </div>
        <?php if ($filtrosResumen !== []): ?>
            <div class="col-12 text-end pt-1">
                <a href="<?= Url::e(Url::to('/planillas/albumes')) ?>" class="small text-muted text-decoration-none"><i class="bi bi-x-circle me-1"></i>Limpiar filtros</a>
            </div>
        <?php endif; ?>
    </form>
</div>

<?php if ($grupos === []): ?>
    <div class="cs-card"><div class="card-body text-center py-5 text-muted">No se encontraron monedas para mostrar por álbum.</div></div>
<?php else: ?>
    <?php foreach ($grupos as $grupo): ?>
        <div class="cs-card mb-3 print-card overflow-hidden">
            <div class="card-header border-bottom py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2" style="background-color: var(--cs-navy-tint);">
                <div>
                    <span class="fw-bold text-navy"><i class="bi bi-journal-bookmark me-1 text-gold"></i><?= Url::e($grupo['nombre']) ?></span>
                    <span class="badge rounded-pill badge-cs-gold ms-1"><?= Url::e($grupo['caracteristica']) ?></span>
                </div>
                <div class="small">
                    <span class="badge rounded-pill bg-white border text-navy me-1"><?= count($grupo['items']) ?> reg.</span>
                    <span class="badge rounded-pill badge-cs-navy me-1"><?= number_format($grupo['total_piezas'], 0, ',', '.') ?> piezas</span>
                    <span class="badge rounded-pill text-bg-success bg-opacity-10 text-success border border-success border-opacity-25"><?= number_format($grupo['total_rep'], 0, ',', '.') ?> rep.</span>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-sm cs-table align-middle mb-0 planilla-table">
                    <thead>
                        <tr>
                            <th class="ps-3">País</th>
                            <th>Denominación</th>
                            <th class="text-center" style="width: 75px;">Año</th>
                            <th class="text-end" style="width: 95px;">Cantidad</th>
                            <th class="text-end" style="width: 85px;">Repetidas</th>
                            <th class="pe-3">Descripción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($grupo['items'] as $item): ?>
                            <tr>
                                <td class="ps-3 fw-semibold text-navy">
                                    <span class="d-inline-flex align-items-center gap-2">
                                        <?= Flag::html($item['pais_iso'] ?? null, (string) $item['pais_nombre'], 'sm') ?>
                                        <span><?= Url::e($item['pais_nombre']) ?></span>
                                    </span>
                                </td>
                                <td><a href="<?= Url::e(Url::to('/monedas/ver/' . (int) $item['id'])) ?>" class="text-decoration-none text-navy fw-semibold"><?= Url::e($item['denominacion']) ?></a></td>
                                <td class="text-center"><?= $item['anio'] !== null ? (int) $item['anio'] : '&mdash;' ?></td>
                                <td class="text-end fw-semibold text-navy"><?= number_format((int) $item['cantidad'], 0, ',', '.') ?></td>
                                <td class="text-end"><?= number_format((int) $item['repetidas'], 0, ',', '.') ?></td>
                                <td class="pe-3 small text-muted"><?= Url::e($item['descripcion'] ?? '') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="fw-bold" style="background-color: var(--cs-navy-tint);">
                        <tr>
                            <td colspan="3" class="ps-3 text-end text-navy">Subtotal álbum:</td>
                            <td class="text-end text-navy"><?= number_format($grupo['total_piezas'], 0, ',', '.') ?></td>
                            <td class="text-end text-navy"><?= number_format($grupo['total_rep'], 0, ',', '.') ?></td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
