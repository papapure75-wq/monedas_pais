<?php
declare(strict_types=1);

use App\Controllers\MonedaController;
use App\Core\Auth;
use App\Core\Flag;
use App\Core\Url;

$maxPiezasAlbum = 1;
foreach ($resumenAlbumes as $ra) {
    $maxPiezasAlbum = max($maxPiezasAlbum, (int) $ra['piezas']);
}
$maxPiezasPais = 1;
foreach ($resumenPaises as $rp) {
    $maxPiezasPais = max($maxPiezasPais, (int) $rp['piezas']);
}
?>

<!-- Banner de bienvenida editorial azul marino + destello dorado -->
<div class="cs-hero-banner py-3 px-4 py-lg-4 px-lg-4 mb-4 text-white">
    <div class="row align-items-center g-3 position-relative" style="z-index: 1;">
        <div class="col-12 col-lg-7">
            <span class="badge mb-2" style="background: rgba(197, 160, 89, 0.16); color: #E6C885; border: 1px solid rgba(197, 160, 89, 0.3); font-weight: 600;">
                <i class="bi bi-stars me-1"></i><?= Url::e(APP_NAME) ?> &middot; <?= Url::e(ucfirst($user['role'])) ?>
            </span>
            <h1 class="h2 fw-bold text-white mb-1">¡Hola, <?= Url::e($user['name']) ?>!</h1>
            <p class="text-white-50 small mb-0">
                Administra tu colección personal de monedas del mundo organizada por países y álbumes.
            </p>
        </div>
        <div class="col-12 col-lg-5 d-flex flex-wrap justify-content-lg-end gap-2">
            <?php if (Auth::can('monedas.ver')): ?>
                <a href="<?= Url::e(Url::to('/monedas')) ?>" class="btn btn-cs-glass btn-sm px-3 py-2">
                    <i class="bi bi-collection me-1 text-warning"></i>Explorar Inventario
                </a>
                <a href="<?= Url::e(Url::to('/albumes')) ?>" class="btn btn-cs-glass btn-sm px-3 py-2">
                    <i class="bi bi-journal-bookmark me-1 text-warning"></i>Mis Álbumes
                </a>
            <?php endif; ?>
            <?php if (Auth::can('planillas.ver')): ?>
                <a href="<?= Url::e(Url::to('/planillas')) ?>" class="btn btn-cs-glass btn-sm px-3 py-2">
                    <i class="bi bi-file-earmark-spreadsheet me-1 text-warning"></i>Planillas
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- 4 Tarjetas KPI editoriales -->
<div class="row g-3 g-lg-4 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card p-4 h-100 d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small fw-semibold text-uppercase mb-1" style="font-size: 0.7rem; letter-spacing: 0.06em;">Total de Monedas</div>
                <div class="kpi-value" data-countup="<?= (int) $kpis['total_monedas'] ?>">0</div>
                <small class="text-muted">Suma total de piezas</small>
            </div>
            <div class="kpi-icon kpi-icon-gold"><i class="bi bi-coin"></i></div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card p-4 h-100 d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small fw-semibold text-uppercase mb-1" style="font-size: 0.7rem; letter-spacing: 0.06em;">Países en Colección</div>
                <div class="kpi-value" data-countup="<?= (int) $kpis['paises_en_coleccion'] ?>">0</div>
                <small class="text-muted">Países distintos</small>
            </div>
            <div class="kpi-icon kpi-icon-navy"><i class="bi bi-globe-americas"></i></div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card p-4 h-100 d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small fw-semibold text-uppercase mb-1" style="font-size: 0.7rem; letter-spacing: 0.06em;">Monedas Repetidas</div>
                <div class="kpi-value" data-countup="<?= (int) $kpis['monedas_repetidas'] ?>">0</div>
                <small class="text-muted">Listas para intercambio</small>
            </div>
            <div class="kpi-icon kpi-icon-gold"><i class="bi bi-arrow-left-right"></i></div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card p-4 h-100 d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small fw-semibold text-uppercase mb-1" style="font-size: 0.7rem; letter-spacing: 0.06em;">Álbumes Creados</div>
                <div class="kpi-value" data-countup="<?= (int) $kpis['albumes_creados'] ?>">0</div>
                <small class="text-muted">Carpetas organizadas</small>
            </div>
            <div class="kpi-icon kpi-icon-navy"><i class="bi bi-journal-bookmark"></i></div>
        </div>
    </div>
</div>

<!-- Últimas 5 monedas registradas -->
<div class="cs-card overflow-hidden mb-4">
    <div class="bg-white border-bottom py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2" style="border-color: #EFF2F7 !important;">
        <h2 class="h6 fw-semibold mb-0 text-navy d-flex align-items-center gap-2">
            <i class="bi bi-clock-history text-gold"></i><span>Últimas monedas registradas</span>
        </h2>
        <a href="<?= Url::e(Url::to('/monedas')) ?>" class="small fw-semibold text-navy text-decoration-none d-inline-flex align-items-center gap-1">
            <span>Ver todo</span><i class="bi bi-arrow-right"></i>
        </a>
    </div>

    <div class="table-responsive">
        <table class="table cs-table align-middle mb-0">
            <thead>
                <tr>
                    <th class="ps-4" style="width: 68px;">Foto</th>
                    <th>Denominación</th>
                    <th>País</th>
                    <th class="text-center">Año</th>
                    <th>Álbum</th>
                    <th class="text-center">Cant. / Rep.</th>
                    <th class="text-end pe-4">Ficha</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($ultimasMonedas === []): ?>
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-coin fs-1 d-block mb-2 opacity-25"></i>
                            Aún no has registrado monedas en tu colección.
                            <?php if (Auth::can('monedas.crear')): ?>
                            <div class="mt-3">
                                <a href="<?= Url::e(Url::to('/monedas/crear')) ?>" class="btn btn-sm btn-cs-gold px-3">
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
                                    <img
                                        src="<?= Url::e($thumbUrl) ?>"
                                        alt="<?= Url::e($m['denominacion']) ?>"
                                        class="coin-thumb coin-thumb-clickable"
                                        data-lightbox-src="<?= Url::e($thumbUrl) ?>"
                                        data-lightbox-title="<?= Url::e($m['pais_nombre'] . ' — ' . $m['denominacion']) ?>"
                                    >
                                <?php else: ?>
                                    <div class="coin-thumb-placeholder d-flex align-items-center justify-content-center">
                                        <i class="bi bi-coin" style="color: var(--cs-gold);"></i>
                                    </div>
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
                                </span>
                            </td>
                            <td class="text-center small text-muted"><?= $m['anio'] !== null ? (int) $m['anio'] : '&mdash;' ?></td>
                            <td class="small">
                                <?php if (!empty($m['album_nombre'])): ?>
                                    <a href="<?= Url::e(Url::to('/albumes/ver/' . (int) $m['album_id'])) ?>" class="badge text-bg-light border text-dark text-decoration-none">
                                        <i class="bi bi-journal-bookmark me-1" style="color: var(--cs-gold);"></i><?= Url::e($m['album_nombre']) ?>
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">&mdash;</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center small">
                                <strong style="color: var(--cs-navy);"><?= (int) $m['cantidad'] ?></strong>
                                <span class="text-muted">/ <?= (int) $m['repetidas'] ?> rep.</span>
                            </td>
                            <td class="text-end pe-4">
                                <a href="<?= Url::e(Url::to('/monedas/ver/' . (int) $m['id'])) ?>" class="btn btn-sm btn-cs-outline-navy">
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

<!-- Resúmenes compactos Por Álbum y Por País con barras de proporción -->
<div class="row g-4">
    <div class="col-12 col-xl-6">
        <div class="cs-card overflow-hidden h-100">
            <div class="bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center" style="border-color: #EFF2F7 !important;">
                <h2 class="h6 fw-semibold mb-0 text-navy d-flex align-items-center gap-2">
                    <i class="bi bi-journal-bookmark text-gold"></i><span>Resumen por Álbum</span>
                </h2>
                <a href="<?= Url::e(Url::to('/albumes')) ?>" class="small fw-semibold text-navy text-decoration-none">Ver Álbumes &rarr;</a>
            </div>
            <div class="p-3 px-4">
                <?php if ($resumenAlbumes === []): ?>
                    <div class="text-center py-4 text-muted small">Sin álbumes creados todavía.</div>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($resumenAlbumes as $ra): ?>
                            <?php $pct = min(100, max(6, (int) round(((int) $ra['piezas'] / $maxPiezasAlbum) * 100))); ?>
                            <div>
                                <div class="d-flex justify-content-between align-items-center small mb-1">
                                    <a href="<?= Url::e(Url::to('/albumes/ver/' . (int) $ra['id'])) ?>" class="fw-semibold text-decoration-none" style="color: var(--cs-navy);">
                                        <?= Url::e($ra['nombre']) ?>
                                        <span class="text-muted fw-normal ms-1">· <?= Url::e($ra['caracteristica']) ?></span>
                                    </a>
                                    <span class="fw-bold" style="color: var(--cs-navy);">
                                        <?= number_format((int) $ra['piezas'], 0, ',', '.') ?> <span class="text-muted fw-normal">pzas</span>
                                    </span>
                                </div>
                                <div class="cs-progress">
                                    <div class="cs-progress-bar-gold h-100" style="width: <?= (int) $ra['piezas'] > 0 ? $pct : 0 ?>%;"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-6">
        <div class="cs-card overflow-hidden h-100">
            <div class="bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center" style="border-color: #EFF2F7 !important;">
                <h2 class="h6 fw-semibold mb-0 text-navy d-flex align-items-center gap-2">
                    <i class="bi bi-globe-americas text-gold"></i><span>Resumen por País</span>
                </h2>
                <?php if (Auth::can('planillas.ver')): ?>
                <a href="<?= Url::e(Url::to('/planillas')) ?>" class="small fw-semibold text-navy text-decoration-none">Ver Planillas &rarr;</a>
                <?php endif; ?>
            </div>
            <div class="p-3 px-4">
                <?php if ($resumenPaises === []): ?>
                    <div class="text-center py-4 text-muted small">Sin monedas registradas por país todavía.</div>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($resumenPaises as $rp): ?>
                            <?php $pct = min(100, max(6, (int) round(((int) $rp['piezas'] / $maxPiezasPais) * 100))); ?>
                            <div>
                                <div class="d-flex justify-content-between align-items-center small mb-1">
                                    <a href="<?= Url::e(Url::to('/monedas?pais_id=' . (int) $rp['id'])) ?>" class="d-inline-flex align-items-center gap-2 fw-semibold text-decoration-none" style="color: var(--cs-navy);">
                                        <?= Flag::html($rp['codigo_iso'] ?? null, (string) $rp['nombre'], 'sm') ?>
                                        <span><?= Url::e($rp['nombre']) ?></span>
                                    </a>
                                    <span class="fw-bold" style="color: var(--cs-navy);">
                                        <?= number_format((int) $rp['piezas'], 0, ',', '.') ?> <span class="text-muted fw-normal">pzas</span>
                                    </span>
                                </div>
                                <div class="cs-progress">
                                    <div class="cs-progress-bar-gold h-100" style="width: <?= $pct ?>%;"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
