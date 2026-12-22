<?php
declare(strict_types=1);

use App\Core\Url;

require __DIR__ . '/_nav.php';
?>

<div class="card border-0 shadow-sm rounded-4 mb-4 no-print">
    <div class="card-body p-3 p-lg-4">
        <form method="GET" action="<?= Url::e(Url::to('/planillas/albumes')) ?>" class="row g-3 align-items-end">
            <?php if (!Url::usePrettyUrls()): ?><input type="hidden" name="route" value="/planillas/albumes"><?php endif; ?>

            <div class="col-12 col-md-4">
                <label for="fAlbumG" class="form-label small fw-semibold mb-1">Álbum</label>
                <select id="fAlbumG" name="album_id" class="form-select form-select-sm">
                    <option value="">Todos los álbumes</option>
                    <?php foreach ($albumes as $a): ?>
                        <option value="<?= (int) $a['id'] ?>" <?= $filtros['album_id'] === (int) $a['id'] ? 'selected' : '' ?>><?= Url::e($a['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-4">
                <label for="fPaisG" class="form-label small fw-semibold mb-1">País</label>
                <select id="fPaisG" name="pais_id" class="form-select form-select-sm">
                    <option value="">Todos los países</option>
                    <?php foreach ($paises as $p): ?>
                        <option value="<?= (int) $p['id'] ?>" <?= $filtros['pais_id'] === (int) $p['id'] ? 'selected' : '' ?>><?= Url::e($p['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-4 d-flex justify-content-end gap-2">
                <?php if ($filtrosResumen !== []): ?>
                    <a href="<?= Url::e(Url::to('/planillas/albumes')) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-x-circle me-1"></i>Limpiar</a>
                <?php endif; ?>
                <button type="submit" class="btn btn-sm btn-primary px-3"><i class="bi bi-funnel me-1"></i>Filtrar</button>
            </div>
        </form>
    </div>
</div>

<?php if ($grupos === []): ?>
    <div class="card border-0 shadow-sm rounded-4"><div class="card-body text-center py-5 text-muted">No se encontraron monedas para mostrar por álbum.</div></div>
<?php else: ?>
    <?php foreach ($grupos as $grupo): ?>
        <div class="card border-0 shadow-sm rounded-4 mb-3 print-card">
            <div class="card-header bg-light border-bottom py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <span class="fw-bold text-dark"><i class="bi bi-journal-bookmark me-1 text-warning"></i><?= Url::e($grupo['nombre']) ?></span>
                    <span class="badge rounded-pill text-bg-secondary ms-1"><?= Url::e($grupo['caracteristica']) ?></span>
                </div>
                <div class="small">
                    <span class="badge rounded-pill text-bg-light border text-dark me-1"><?= count($grupo['items']) ?> reg.</span>
                    <span class="badge rounded-pill text-bg-primary me-1"><?= number_format($grupo['total_piezas'], 0, ',', '.') ?> piezas</span>
                    <span class="badge rounded-pill text-bg-success"><?= number_format($grupo['total_rep'], 0, ',', '.') ?> rep.</span>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-bordered table-hover align-middle mb-0 planilla-table">
                    <thead class="table-light">
                        <tr>
                            <th>País</th>
                            <th>Denominación</th>
                            <th class="text-center" style="width: 75px;">Año</th>
                            <th class="text-end" style="width: 95px;">Cantidad</th>
                            <th class="text-end" style="width: 85px;">Repetidas</th>
                            <th>Descripción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($grupo['items'] as $item): ?>
                            <tr>
                                <td class="fw-semibold"><?= Url::e($item['pais_nombre']) ?></td>
                                <td><a href="<?= Url::e(Url::to('/monedas/ver/' . (int) $item['id'])) ?>" class="text-decoration-none text-dark"><?= Url::e($item['denominacion']) ?></a></td>
                                <td class="text-center"><?= $item['anio'] !== null ? (int) $item['anio'] : '&mdash;' ?></td>
                                <td class="text-end fw-semibold"><?= number_format((int) $item['cantidad'], 0, ',', '.') ?></td>
                                <td class="text-end"><?= number_format((int) $item['repetidas'], 0, ',', '.') ?></td>
                                <td class="small"><?= Url::e($item['descripcion'] ?? '') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="3" class="text-end">Subtotal álbum:</td>
                            <td class="text-end"><?= number_format($grupo['total_piezas'], 0, ',', '.') ?></td>
                            <td class="text-end"><?= number_format($grupo['total_rep'], 0, ',', '.') ?></td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
