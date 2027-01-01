<?php
declare(strict_types=1);

use App\Controllers\MonedaController;
use App\Core\Auth;
use App\Core\Flag;
use App\Core\Url;
?>

<div class="cs-card cs-album-card p-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
        <div>
            <span class="badge rounded-pill badge-cs-gold mb-2">
                <i class="bi bi-bookmark-star me-1"></i><?= Url::e($album['caracteristica']) ?>
            </span>
            <h1 class="h2 fw-bold mb-1" style="color: var(--cs-navy);"><?= Url::e($album['nombre']) ?></h1>
            <?php if (!empty($album['descripcion'])): ?>
                <p class="text-muted small mb-0"><?= Url::e($album['descripcion']) ?></p>
            <?php endif; ?>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= Url::e(Url::to('/albumes')) ?>" class="btn btn-cs-outline-navy btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Todos los Álbumes
            </a>
            <?php if (Auth::can('monedas.crear')): ?>
            <a href="<?= Url::e(Url::to('/monedas/crear?album_id=' . (int) $album['id'])) ?>" class="btn btn-cs-gold btn-sm">
                <i class="bi bi-plus-lg me-1"></i>Agregar moneda a este álbum
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-4">
        <div class="kpi-card text-center p-3">
            <div class="small text-muted">Registros</div>
            <div class="kpi-value fs-2"><?= number_format(count($monedas), 0, ',', '.') ?></div>
        </div>
    </div>
    <div class="col-4">
        <div class="kpi-card kpi-gold text-center p-3">
            <div class="small text-muted">Piezas totales</div>
            <div class="kpi-value fs-2"><?= number_format($totalPiezas, 0, ',', '.') ?></div>
        </div>
    </div>
    <div class="col-4">
        <div class="kpi-card text-center p-3">
            <div class="small text-muted">Repetidas</div>
            <div class="kpi-value fs-2" style="color: var(--cs-gold-dark);"><?= number_format($totalRep, 0, ',', '.') ?></div>
        </div>
    </div>
</div>

<div class="cs-card overflow-hidden">
    <div class="table-responsive">
        <table class="table cs-table align-middle mb-0">
            <thead>
                <tr>
                    <th class="ps-4" style="width: 68px;">Foto</th>
                    <th>Denominación</th>
                    <th>País</th>
                    <th class="text-center" style="width: 85px;">Año</th>
                    <th class="text-center" style="width: 110px;">Cant. / Rep.</th>
                    <th>Descripción</th>
                    <th class="text-end pe-4" style="width: 120px;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($monedas === []): ?>
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-coin fs-1 d-block mb-2 opacity-25"></i>
                            Este álbum aún no tiene monedas guardadas.
                            <?php if (Auth::can('monedas.crear')): ?>
                            <div class="mt-3">
                                <a href="<?= Url::e(Url::to('/monedas/crear?album_id=' . (int) $album['id'])) ?>" class="btn btn-sm btn-cs-gold px-3">
                                    <i class="bi bi-plus-lg me-1"></i>Agregar moneda a este álbum
                                </a>
                            </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($monedas as $m): ?>
                        <?php $thumbUrl = MonedaController::imageUrl($m['imagen_anverso']); ?>
                        <tr>
                            <td class="ps-4">
                                <?php if ($thumbUrl !== null): ?>
                                    <img src="<?= Url::e($thumbUrl) ?>" alt="<?= Url::e($m['denominacion']) ?>" class="coin-thumb coin-thumb-clickable" data-lightbox-src="<?= Url::e($thumbUrl) ?>" data-lightbox-title="<?= Url::e($m['pais_nombre'] . ' — ' . $m['denominacion']) ?>">
                                <?php else: ?>
                                    <div class="coin-thumb-placeholder d-flex align-items-center justify-content-center"><i class="bi bi-coin" style="color: var(--cs-gold);"></i></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="<?= Url::e(Url::to('/monedas/ver/' . (int) $m['id'])) ?>" class="badge badge-cs-gold text-decoration-none fs-6 px-2 py-1">
                                    <?= Url::e($m['denominacion']) ?>
                                </a>
                            </td>
                            <td class="fw-semibold small" style="color: var(--cs-navy);">
                                <span class="d-inline-flex align-items-center gap-2">
                                    <?= Flag::html($m['pais_iso'] ?? null, (string) $m['pais_nombre'], 'sm') ?>
                                    <span><?= Url::e($m['pais_nombre']) ?></span>
                                    <?php if (!empty($m['pais_iso'])): ?><span class="badge text-bg-light border text-muted font-monospace"><?= Url::e($m['pais_iso']) ?></span><?php endif; ?>
                                </span>
                            </td>
                            <td class="text-center small text-muted"><?= $m['anio'] !== null ? (int) $m['anio'] : '&mdash;' ?></td>
                            <td class="text-center small">
                                <strong style="color: var(--cs-navy);"><?= (int) $m['cantidad'] ?></strong>
                                <span class="text-muted">/ <?= (int) $m['repetidas'] ?> rep.</span>
                            </td>
                            <td class="small text-muted">
                                <div class="text-truncate" style="max-width: 280px;" title="<?= Url::e($m['descripcion'] ?? '') ?>">
                                    <?= !empty($m['descripcion']) ? Url::e($m['descripcion']) : '&mdash;' ?>
                                </div>
                            </td>
                            <td class="text-end pe-4">
                                <div class="btn-group btn-group-sm">
                                    <a href="<?= Url::e(Url::to('/monedas/ver/' . (int) $m['id'])) ?>" class="btn btn-outline-secondary" title="Ver ficha"><i class="bi bi-eye"></i></a>
                                    <?php if (Auth::can('monedas.editar')): ?>
                                    <a href="<?= Url::e(Url::to('/monedas/editar/' . (int) $m['id'])) ?>" class="btn btn-outline-primary" title="Editar"><i class="bi bi-pencil-square"></i></a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
