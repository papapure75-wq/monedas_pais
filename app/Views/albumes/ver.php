<?php
declare(strict_types=1);

use App\Controllers\MonedaController;
use App\Core\Auth;
use App\Core\Url;
?>

<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
        <span class="badge rounded-pill text-bg-warning text-dark mb-2">
            <i class="bi bi-bookmark-star me-1"></i><?= Url::e($album['caracteristica']) ?>
        </span>
        <h1 class="h3 fw-bold text-dark mb-1"><?= Url::e($album['nombre']) ?></h1>
        <?php if (!empty($album['descripcion'])): ?>
            <p class="text-muted mb-0"><?= Url::e($album['descripcion']) ?></p>
        <?php endif; ?>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= Url::e(Url::to('/albumes')) ?>" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Todos los Álbumes
        </a>
        <?php if (Auth::can('monedas.crear')): ?>
        <a href="<?= Url::e(Url::to('/monedas/crear?album_id=' . (int) $album['id'])) ?>" class="btn btn-dark btn-sm">
            <i class="bi bi-plus-lg me-1"></i>Agregar moneda a este álbum
        </a>
        <?php endif; ?>
    </div>
</div>

<!-- Resumen del álbum -->
<div class="row g-3 mb-4">
    <div class="col-4">
        <div class="card border-0 shadow-sm rounded-4 text-center p-3">
            <div class="small text-muted">Registros</div>
            <div class="h4 fw-bold text-dark mb-0"><?= number_format(count($monedas), 0, ',', '.') ?></div>
        </div>
    </div>
    <div class="col-4">
        <div class="card border-0 shadow-sm rounded-4 text-center p-3">
            <div class="small text-muted">Piezas totales</div>
            <div class="h4 fw-bold text-dark mb-0"><?= number_format($totalPiezas, 0, ',', '.') ?></div>
        </div>
    </div>
    <div class="col-4">
        <div class="card border-0 shadow-sm rounded-4 text-center p-3">
            <div class="small text-muted">Repetidas</div>
            <div class="h4 fw-bold text-success mb-0"><?= number_format($totalRep, 0, ',', '.') ?></div>
        </div>
    </div>
</div>

<!-- Monedas guardadas en este álbum -->
<div class="card border-0 shadow-sm rounded-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-4" style="width: 68px;">Foto</th>
                    <th>País</th>
                    <th>Denominación</th>
                    <th class="text-center" style="width: 90px;">Año</th>
                    <th class="text-center" style="width: 110px;">Cant. / Rep.</th>
                    <th>Descripción</th>
                    <th class="text-end pe-4" style="width: 120px;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($monedas === []): ?>
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-coin fs-2 d-block mb-2 opacity-50"></i>
                            Este álbum aún no tiene monedas guardadas.
                            <?php if (Auth::can('monedas.crear')): ?>
                            <div class="mt-2">
                                <a href="<?= Url::e(Url::to('/monedas/crear?album_id=' . (int) $album['id'])) ?>" class="btn btn-sm btn-dark">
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
                                <a href="<?= Url::e(Url::to('/monedas/ver/' . (int) $m['id'])) ?>">
                                    <?php if ($thumbUrl !== null): ?>
                                        <img src="<?= Url::e($thumbUrl) ?>" alt="<?= Url::e($m['denominacion']) ?>" class="coin-thumb rounded-3 border">
                                    <?php else: ?>
                                        <div class="coin-thumb-placeholder rounded-3 border d-flex align-items-center justify-content-center">
                                            <i class="bi bi-coin text-muted"></i>
                                        </div>
                                    <?php endif; ?>
                                </a>
                            </td>
                            <td class="fw-semibold text-dark small">
                                <?= Url::e($m['pais_nombre']) ?>
                                <?php if (!empty($m['pais_iso'])): ?>
                                    <span class="badge text-bg-light border text-muted font-monospace ms-1"><?= Url::e($m['pais_iso']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="fw-semibold"><?= Url::e($m['denominacion']) ?></td>
                            <td class="text-center"><?= $m['anio'] !== null ? (int) $m['anio'] : '&mdash;' ?></td>
                            <td class="text-center">
                                <strong><?= (int) $m['cantidad'] ?></strong>
                                <span class="text-muted small">/ <?= (int) $m['repetidas'] ?> rep.</span>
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
