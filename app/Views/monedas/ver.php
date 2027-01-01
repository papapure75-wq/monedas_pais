<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Flag;
use App\Core\Url;

$mId    = (int) $moneda['id'];
$mTitle = $moneda['pais_nombre'] . ' — ' . $moneda['denominacion'] . ($moneda['anio'] !== null ? ' (' . $moneda['anio'] . ')' : '');
?>

<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
            <span class="badge badge-cs-navy px-3 py-1 d-inline-flex align-items-center gap-2">
                <?= Flag::html($moneda['pais_iso'] ?? null, (string) $moneda['pais_nombre'], 'sm') ?>
                <span><?= Url::e($moneda['pais_nombre']) ?><?= !empty($moneda['pais_iso']) ? ' (' . Url::e($moneda['pais_iso']) . ')' : '' ?></span>
            </span>
            <span class="badge badge-cs-gold px-3 py-1"><?= Url::e($moneda['denominacion']) ?></span>
            <?php if (!empty($moneda['album_nombre'])): ?>
                <a href="<?= Url::e(Url::to('/albumes/ver/' . (int) $moneda['album_id'])) ?>" class="badge rounded-pill bg-white text-navy border text-decoration-none px-3 py-1">
                    <i class="bi bi-journal-bookmark text-gold me-1"></i><?= Url::e($moneda['album_nombre']) ?>
                </a>
            <?php endif; ?>
        </div>
        <h1 class="h3 fw-bold text-navy mb-1">
            <?= Url::e($moneda['denominacion']) ?>
            <?= $moneda['anio'] !== null ? '<span class="text-gold">&middot;</span> ' . (int) $moneda['anio'] : '' ?>
        </h1>
        <p class="text-muted small mb-0">
            Registrada por <strong class="text-navy"><?= Url::e($moneda['creador_nombre']) ?></strong> el <?= Url::e(date('d/m/Y H:i', strtotime((string) $moneda['creado_en']))) ?>
        </p>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <a href="<?= Url::e(Url::to('/monedas')) ?>" class="btn btn-cs-outline-navy btn-sm"><i class="bi bi-arrow-left me-1"></i>Inventario</a>
        <?php if (Auth::can('monedas.editar')): ?>
        <a href="<?= Url::e(Url::to('/monedas/editar/' . $mId)) ?>" class="btn btn-cs-navy btn-sm"><i class="bi bi-pencil-square me-1"></i>Editar</a>
        <?php endif; ?>
        <?php if (Auth::can('monedas.eliminar')): ?>
        <button
            type="button"
            class="btn btn-outline-danger btn-sm"
            data-bs-toggle="modal"
            data-bs-target="#deleteMonedaModal"
            data-action-url="<?= Url::e(Url::to('/monedas/eliminar/' . $mId)) ?>"
            data-titulo="<?= Url::e($mTitle) ?>"
        ><i class="bi bi-trash me-1"></i>Eliminar</button>
        <?php endif; ?>
    </div>
</div>

<div class="row g-4">
    <!-- Vitrina interactiva Anverso / Reverso -->
    <div class="col-12 col-lg-5">
        <div class="cs-card h-100">
            <div class="card-header bg-transparent border-bottom py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h2 class="h6 fw-bold mb-0 text-navy"><i class="bi bi-camera me-2 text-gold"></i>Vitrina Fotográfica</h2>
                <div class="btn-group btn-group-sm" role="group" aria-label="Selector de cara">
                    <button type="button" class="btn btn-cs-navy" data-showcase-tab="both">Ambos</button>
                    <button type="button" class="btn btn-cs-outline-navy" data-showcase-tab="anverso">Anverso</button>
                    <button type="button" class="btn btn-cs-outline-navy" data-showcase-tab="reverso">Reverso</button>
                </div>
            </div>
            <div class="card-body p-4">
                <div class="row g-3" id="coinShowcaseContainer">
                    <div class="col-6" data-showcase-pane="anverso">
                        <div class="small fw-semibold text-navy text-center mb-2">Anverso</div>
                        <div class="cs-showcase-stage d-flex align-items-center justify-content-center p-3">
                            <?php if ($anversoUrl !== null): ?>
                                <img
                                    src="<?= Url::e($anversoUrl) ?>"
                                    alt="Anverso"
                                    class="img-fluid rounded-3 coin-photo-clickable"
                                    data-lightbox-src="<?= Url::e($anversoUrl) ?>"
                                    data-lightbox-title="Anverso — <?= Url::e($mTitle) ?>"
                                >
                            <?php else: ?>
                                <div class="text-center text-muted py-4">
                                    <i class="bi bi-coin fs-1 text-gold d-block opacity-25 mb-1"></i>
                                    <span class="small">Sin foto</span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="col-6" data-showcase-pane="reverso">
                        <div class="small fw-semibold text-navy text-center mb-2">Reverso</div>
                        <div class="cs-showcase-stage d-flex align-items-center justify-content-center p-3">
                            <?php if ($reversoUrl !== null): ?>
                                <img
                                    src="<?= Url::e($reversoUrl) ?>"
                                    alt="Reverso"
                                    class="img-fluid rounded-3 coin-photo-clickable"
                                    data-lightbox-src="<?= Url::e($reversoUrl) ?>"
                                    data-lightbox-title="Reverso — <?= Url::e($mTitle) ?>"
                                >
                            <?php else: ?>
                                <div class="text-center text-muted py-4">
                                    <i class="bi bi-coin fs-1 text-gold d-block opacity-25 mb-1"></i>
                                    <span class="small">Sin foto</span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <?php if ($anversoUrl !== null || $reversoUrl !== null): ?>
                    <div class="text-center text-muted small mt-3">
                        <i class="bi bi-zoom-in text-gold me-1"></i>Haz clic en cualquier fotografía para inspeccionarla en grande.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Detalles y Recuerdo -->
    <div class="col-12 col-lg-7">
        <div class="cs-card h-100">
            <div class="card-header bg-transparent border-bottom py-3 px-4">
                <h2 class="h6 fw-bold mb-0 text-navy"><i class="bi bi-card-text me-2 text-gold"></i>Información de la Moneda</h2>
            </div>
            <div class="card-body p-4">
                <div class="row g-3 mb-4">
                    <div class="col-6">
                        <div class="p-3 rounded-4 border text-center" style="background: var(--cs-navy-tint);">
                            <div class="text-muted small fw-semibold">Cantidad Total</div>
                            <div class="h3 fw-bold text-navy mb-0"><?= number_format((int) $moneda['cantidad'], 0, ',', '.') ?></div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 rounded-4 border text-center" style="background: rgba(25, 135, 84, 0.06);">
                            <div class="text-muted small fw-semibold">Repetidas</div>
                            <div class="h3 fw-bold text-success mb-0"><?= number_format((int) $moneda['repetidas'], 0, ',', '.') ?></div>
                        </div>
                    </div>
                </div>

                <dl class="row mb-4 small">
                    <dt class="col-sm-4 text-muted py-2">País</dt>
                    <dd class="col-sm-8 fw-semibold text-navy py-2 mb-0">
                        <span class="d-inline-flex align-items-center gap-2">
                            <?= Flag::html($moneda['pais_iso'] ?? null, (string) $moneda['pais_nombre'], 'lg') ?>
                            <span><?= Url::e($moneda['pais_nombre']) ?></span>
                            <?php if (!empty($moneda['pais_iso'])): ?>
                                <span class="badge bg-light border text-muted font-monospace"><?= Url::e($moneda['pais_iso']) ?></span>
                            <?php endif; ?>
                        </span>
                    </dd>

                    <dt class="col-sm-4 text-muted py-2 border-top">Álbum</dt>
                    <dd class="col-sm-8 py-2 border-top mb-0">
                        <?php if (!empty($moneda['album_nombre'])): ?>
                            <a href="<?= Url::e(Url::to('/albumes/ver/' . (int) $moneda['album_id'])) ?>" class="badge bg-light text-navy border text-decoration-none px-3 py-2">
                                <i class="bi bi-journal-bookmark text-gold me-1"></i><?= Url::e($moneda['album_nombre']) ?>
                            </a>
                            <?php if (!empty($moneda['album_caracteristica'])): ?>
                                <span class="text-muted small d-block mt-1"><?= Url::e($moneda['album_caracteristica']) ?></span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="text-muted">Sin álbum asignado</span>
                        <?php endif; ?>
                    </dd>

                    <dt class="col-sm-4 text-muted py-2 border-top">Denominación</dt>
                    <dd class="col-sm-8 py-2 border-top mb-0">
                        <span class="badge badge-cs-gold px-2 py-1"><?= Url::e($moneda['denominacion']) ?></span>
                    </dd>

                    <dt class="col-sm-4 text-muted py-2 border-top">Año</dt>
                    <dd class="col-sm-8 fw-semibold text-navy py-2 border-top mb-0">
                        <?= $moneda['anio'] !== null ? (int) $moneda['anio'] : '<span class="text-muted fw-normal">No especificado</span>' ?>
                    </dd>
                </dl>

                <!-- Tarjeta estilizada de Descripción / Recuerdo -->
                <div class="cs-memory-box p-3 p-md-4">
                    <div class="small fw-bold text-navy mb-2 d-flex align-items-center gap-2">
                        <i class="bi bi-bookmark-heart text-gold"></i>
                        <span>Descripción / Recuerdo</span>
                    </div>
                    <div class="small text-dark mb-0">
                        <?= !empty($moneda['descripcion']) ? nl2br(Url::e($moneda['descripcion'])) : '<span class="text-muted fst-italic">Sin descripción ni notas de ubicación registradas.</span>' ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (Auth::can('monedas.eliminar')): ?>
<div class="modal fade" id="deleteMonedaModal" tabindex="-1" aria-labelledby="deleteMonedaModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow">
            <form method="POST" action="<?= Url::e(Url::to('/monedas/eliminar/' . $mId)) ?>" id="deleteMonedaForm">
                <?= Auth::csrfField() ?>
                <div class="modal-header modal-header-navy">
                    <h2 class="modal-title h6 fw-bold" id="deleteMonedaModalLabel"><i class="bi bi-exclamation-triangle text-gold me-2"></i>Eliminar Moneda</h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="mb-2">¿Estás seguro de que deseas eliminar permanentemente <strong id="deleteMonedaTitulo" class="text-navy"></strong>?</p>
                    <p class="text-muted small mb-0">También se eliminarán sus fotografías almacenadas.</p>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-sm btn-cs-outline-navy" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-sm btn-danger"><i class="bi bi-trash me-1"></i>Eliminar definitivamente</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
