<?php
declare(strict_types=1);

use App\Controllers\MonedaController;
use App\Core\Auth;
use App\Core\Url;
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold text-dark mb-1">¡Hola, <?= Url::e($user['name']) ?>!</h1>
        <p class="text-muted mb-0">Resumen general de tu colección personal de monedas del mundo.</p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <?php if (Auth::can('monedas.crear')): ?>
        <a href="<?= Url::e(Url::to('/monedas/crear')) ?>" class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1 px-3 py-2">
            <i class="bi bi-plus-lg"></i><span>Nueva Moneda</span>
        </a>
        <?php endif; ?>
        <span class="badge rounded-pill text-bg-light border text-dark px-3 py-2">
            <i class="bi bi-shield-check me-1 text-warning"></i>Rol: <?= Url::e(ucfirst($user['role'])) ?>
        </span>
    </div>
</div>

<!-- 4 Tarjetas KPI -->
<div class="row g-3 g-lg-4 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card kpi-card shadow-sm h-100">
            <div class="card-body p-4 d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase mb-1">Total de Monedas</div>
                    <div class="h2 fw-bold text-dark mb-0"><?= number_format((int) $kpis['total_monedas'], 0, ',', '.') ?></div>
                    <small class="text-muted">Suma total de piezas</small>
                </div>
                <div class="kpi-icon kpi-icon-amber"><i class="bi bi-coin"></i></div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card kpi-card shadow-sm h-100">
            <div class="card-body p-4 d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase mb-1">Países en tu Colección</div>
                    <div class="h2 fw-bold text-dark mb-0"><?= number_format((int) $kpis['paises_en_coleccion'], 0, ',', '.') ?></div>
                    <small class="text-muted">Países distintos</small>
                </div>
                <div class="kpi-icon kpi-icon-blue"><i class="bi bi-globe-americas"></i></div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card kpi-card shadow-sm h-100">
            <div class="card-body p-4 d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase mb-1">Monedas Repetidas</div>
                    <div class="h2 fw-bold text-dark mb-0"><?= number_format((int) $kpis['monedas_repetidas'], 0, ',', '.') ?></div>
                    <small class="text-muted">Listas para intercambio</small>
                </div>
                <div class="kpi-icon kpi-icon-emerald"><i class="bi bi-arrow-left-right"></i></div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card kpi-card shadow-sm h-100">
            <div class="card-body p-4 d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase mb-1">Álbumes Creados</div>
                    <div class="h2 fw-bold text-dark mb-0"><?= number_format((int) $kpis['albumes_creados'], 0, ',', '.') ?></div>
                    <small class="text-muted">Carpetas organizadas</small>
                </div>
                <div class="kpi-icon kpi-icon-slate"><i class="bi bi-journal-bookmark"></i></div>
            </div>
        </div>
    </div>
</div>

<!-- Últimas 5 monedas registradas -->
<div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white border-bottom py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h2 class="h6 fw-bold mb-0"><i class="bi bi-clock-history me-2 text-warning"></i>Últimas 5 monedas registradas</h2>
        <div class="d-flex gap-2">
            <a href="<?= Url::e(Url::to('/monedas')) ?>" class="btn btn-sm btn-outline-secondary">Ver inventario completo</a>
            <?php if (Auth::can('monedas.crear')): ?>
            <a href="<?= Url::e(Url::to('/monedas/crear')) ?>" class="btn btn-sm btn-dark">
                <i class="bi bi-plus-lg me-1"></i>Nueva Moneda
            </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-4" style="width: 60px;">Foto</th>
                    <th>País</th>
                    <th>Denominación / Año</th>
                    <th>Álbum</th>
                    <th class="text-center">Cant. / Rep.</th>
                    <th class="text-end pe-4">Ficha</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($ultimasMonedas === []): ?>
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="bi bi-coin fs-2 d-block mb-2 opacity-50"></i>
                            Aún no has registrado monedas en tu colección.
                            <?php if (Auth::can('monedas.crear')): ?>
                            <div class="mt-2">
                                <a href="<?= Url::e(Url::to('/monedas/crear')) ?>" class="btn btn-sm btn-dark">
                                    <i class="bi bi-plus-lg me-1"></i>Registrar primera moneda
                                </a>
                            </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($ultimasMonedas as $m): ?>
                        <?php $thumbUrl = MonedaController::imageUrl($m['imagen_anverso']); ?>
                        <tr>
                            <td class="ps-4">
                                <?php if ($thumbUrl !== null): ?>
                                    <img src="<?= Url::e($thumbUrl) ?>" alt="<?= Url::e($m['denominacion']) ?>" class="coin-thumb rounded-3 border">
                                <?php else: ?>
                                    <div class="coin-thumb-placeholder rounded-3 border d-flex align-items-center justify-content-center">
                                        <i class="bi bi-coin text-muted"></i>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="small fw-semibold"><?= Url::e($m['pais_nombre']) ?></td>
                            <td class="small">
                                <span class="fw-semibold text-dark"><?= Url::e($m['denominacion']) ?></span>
                                <?= $m['anio'] !== null ? '<span class="text-muted"> &middot; ' . (int) $m['anio'] . '</span>' : '' ?>
                            </td>
                            <td class="small">
                                <?php if (!empty($m['album_nombre'])): ?>
                                    <a href="<?= Url::e(Url::to('/albumes/ver/' . (int) $m['album_id'])) ?>" class="badge text-bg-light border text-dark text-decoration-none">
                                        <?= Url::e($m['album_nombre']) ?>
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">&mdash;</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center small">
                                <strong><?= (int) $m['cantidad'] ?></strong>
                                <span class="text-muted">/ <?= (int) $m['repetidas'] ?> rep.</span>
                            </td>
                            <td class="text-end pe-4">
                                <a href="<?= Url::e(Url::to('/monedas/ver/' . (int) $m['id'])) ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye me-1"></i>Ver
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Resúmenes compactos Por Álbum y Por País -->
<div class="row g-4 mt-1">
    <div class="col-12 col-xl-6">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-journal-bookmark me-2 text-warning"></i>Resumen por Álbum</h2>
                <a href="<?= Url::e(Url::to('/albumes')) ?>" class="btn btn-sm btn-outline-primary">Ver Álbumes</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Álbum</th>
                            <th class="text-end">Registros</th>
                            <th class="text-end">Piezas</th>
                            <th class="text-end pe-4">Repetidas</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($resumenAlbumes === []): ?>
                            <tr><td colspan="4" class="text-center py-4 text-muted small">Sin álbumes creados todavía.</td></tr>
                        <?php else: ?>
                            <?php foreach ($resumenAlbumes as $ra): ?>
                                <tr>
                                    <td class="ps-4 small">
                                        <a href="<?= Url::e(Url::to('/albumes/ver/' . (int) $ra['id'])) ?>" class="text-decoration-none text-dark fw-semibold">
                                            <?= Url::e($ra['nombre']) ?>
                                        </a>
                                        <span class="text-muted d-block" style="font-size: 0.72rem;"><?= Url::e($ra['caracteristica']) ?></span>
                                    </td>
                                    <td class="text-end small"><?= number_format((int) $ra['registros'], 0, ',', '.') ?></td>
                                    <td class="text-end small fw-semibold"><?= number_format((int) $ra['piezas'], 0, ',', '.') ?></td>
                                    <td class="text-end pe-4 small text-success"><?= number_format((int) $ra['repetidas'], 0, ',', '.') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-6">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-globe-americas me-2 text-primary"></i>Resumen por País</h2>
                <?php if (Auth::can('planillas.ver')): ?>
                <a href="<?= Url::e(Url::to('/planillas')) ?>" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-file-earmark-spreadsheet me-1"></i>Ver Planilla
                </a>
                <?php endif; ?>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">País</th>
                            <th class="text-end">Registros</th>
                            <th class="text-end">Piezas</th>
                            <th class="text-end pe-4">Repetidas</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($resumenPaises === []): ?>
                            <tr><td colspan="4" class="text-center py-4 text-muted small">Sin monedas registradas por país todavía.</td></tr>
                        <?php else: ?>
                            <?php foreach ($resumenPaises as $rp): ?>
                                <tr>
                                    <td class="ps-4 small fw-semibold">
                                        <a href="<?= Url::e(Url::to('/monedas?pais_id=' . (int) $rp['id'])) ?>" class="text-decoration-none text-dark">
                                            <?= Url::e($rp['nombre']) ?>
                                        </a>
                                    </td>
                                    <td class="text-end small"><?= number_format((int) $rp['registros'], 0, ',', '.') ?></td>
                                    <td class="text-end small fw-semibold"><?= number_format((int) $rp['piezas'], 0, ',', '.') ?></td>
                                    <td class="text-end pe-4 small text-success"><?= number_format((int) $rp['repetidas'], 0, ',', '.') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
