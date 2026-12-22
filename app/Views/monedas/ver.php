<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Url;

$mId = (int) $moneda['id'];
?>

<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
            <span class="badge text-bg-dark"><?= Url::e($moneda['pais_nombre']) ?><?= !empty($moneda['pais_iso']) ? ' (' . Url::e($moneda['pais_iso']) . ')' : '' ?></span>
            <?php if (!empty($moneda['album_nombre'])): ?>
                <a href="<?= Url::e(Url::to('/albumes/ver/' . (int) $moneda['album_id'])) ?>" class="badge rounded-pill text-bg-warning text-dark text-decoration-none">
                    <i class="bi bi-journal-bookmark me-1"></i><?= Url::e($moneda['album_nombre']) ?>
                </a>
            <?php endif; ?>
        </div>
        <h1 class="h3 fw-bold text-dark mb-1">
            <?= Url::e($moneda['denominacion']) ?>
            <?= $moneda['anio'] !== null ? '&mdash; ' . (int) $moneda['anio'] : '' ?>
        </h1>
        <p class="text-muted small mb-0">
            Registrada por <?= Url::e($moneda['creador_nombre']) ?> el <?= Url::e(date('d/m/Y H:i', strtotime((string) $moneda['creado_en']))) ?>
        </p>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <a href="<?= Url::e(Url::to('/monedas')) ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Inventario</a>
        <?php if (Auth::can('monedas.editar')): ?>
        <a href="<?= Url::e(Url::to('/monedas/editar/' . $mId)) ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-pencil-square me-1"></i>Editar</a>
        <?php endif; ?>
        <?php if (Auth::can('monedas.eliminar')): ?>
        <button
            type="button"
            class="btn btn-outline-danger btn-sm"
            data-bs-toggle="modal"
            data-bs-target="#deleteMonedaModal"
            data-action-url="<?= Url::e(Url::to('/monedas/eliminar/' . $mId)) ?>"
            data-titulo="<?= Url::e($moneda['pais_nombre'] . ' — ' . $moneda['denominacion'] . ($moneda['anio'] !== null ? ' (' . $moneda['anio'] . ')' : '')) ?>"
        ><i class="bi bi-trash me-1"></i>Eliminar</button>
        <?php endif; ?>
    </div>
</div>

<div class="row g-4">
    <!-- Fotografías Anverso y Reverso -->
    <div class="col-12 col-lg-5">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-bottom py-3 px-4">
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-camera me-2 text-warning"></i>Fotografías (Anverso / Reverso)</h2>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-6">
                        <div class="small fw-semibold text-muted text-center mb-2">Anverso</div>
                        <div class="coin-photo-frame rounded-4 border bg-light d-flex align-items-center justify-content-center p-2">
                            <?php if ($anversoUrl !== null): ?>
                                <img src="<?= Url::e($anversoUrl) ?>" alt="Anverso" class="img-fluid rounded-3 coin-photo-clickable" data-lightbox-src="<?= Url::e($anversoUrl) ?>" data-lightbox-title="Anverso — <?= Url::e($moneda['denominacion']) ?>">
                            <?php else: ?>
                                <div class="text-center text-muted py-4"><i class="bi bi-coin fs-1 d-block opacity-25 mb-1"></i><span class="small">Sin foto</span></div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="small fw-semibold text-muted text-center mb-2">Reverso</div>
                        <div class="coin-photo-frame rounded-4 border bg-light d-flex align-items-center justify-content-center p-2">
                            <?php if ($reversoUrl !== null): ?>
                                <img src="<?= Url::e($reversoUrl) ?>" alt="Reverso" class="img-fluid rounded-3 coin-photo-clickable" data-lightbox-src="<?= Url::e($reversoUrl) ?>" data-lightbox-title="Reverso — <?= Url::e($moneda['denominacion']) ?>">
                            <?php else: ?>
                                <div class="text-center text-muted py-4"><i class="bi bi-coin fs-1 d-block opacity-25 mb-1"></i><span class="small">Sin foto</span></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php if ($anversoUrl !== null || $reversoUrl !== null): ?>
                    <div class="text-center text-muted small mt-3"><i class="bi bi-zoom-in me-1"></i>Haz clic en una imagen para ampliarla.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Detalles y Descripción -->
    <div class="col-12 col-lg-7">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-bottom py-3 px-4">
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-card-text me-2 text-primary"></i>Información de la Moneda</h2>
            </div>
            <div class="card-body p-4">
                <div class="row g-3 mb-4">
                    <div class="col-6">
                        <div class="p-3 rounded-3 bg-light border text-center">
                            <div class="text-muted small">Cantidad Total</div>
                            <div class="h3 fw-bold text-dark mb-0"><?= number_format((int) $moneda['cantidad'], 0, ',', '.') ?></div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 rounded-3 bg-light border text-center">
                            <div class="text-muted small">Repetidas</div>
                            <div class="h3 fw-bold text-success mb-0"><?= number_format((int) $moneda['repetidas'], 0, ',', '.') ?></div>
                        </div>
                    </div>
                </div>

                <dl class="row mb-0 small">
                    <dt class="col-sm-4 text-muted py-2">País</dt>
                    <dd class="col-sm-8 fw-semibold py-2 mb-0">
                        <?= Url::e($moneda['pais_nombre']) ?><?= !empty($moneda['pais_iso']) ? ' (' . Url::e($moneda['pais_iso']) . ')' : '' ?>
                    </dd>

                    <dt class="col-sm-4 text-muted py-2">Álbum</dt>
                    <dd class="col-sm-8 py-2 mb-0">
                        <?php if (!empty($moneda['album_nombre'])): ?>
                            <a href="<?= Url::e(Url::to('/albumes/ver/' . (int) $moneda['album_id'])) ?>" class="fw-semibold text-decoration-none">
                                <i class="bi bi-journal-bookmark me-1 text-warning"></i><?= Url::e($moneda['album_nombre']) ?>
                            </a>
                            <span class="text-muted small d-block"><?= Url::e($moneda['album_caracteristica'] ?? '') ?></span>
                        <?php else: ?>
                            <span class="text-muted">Sin álbum asignado</span>
                        <?php endif; ?>
                    </dd>

                    <dt class="col-sm-4 text-muted py-2">Denominación</dt>
                    <dd class="col-sm-8 fw-semibold py-2 mb-0"><?= Url::e($moneda['denominacion']) ?></dd>

                    <dt class="col-sm-4 text-muted py-2">Año</dt>
                    <dd class="col-sm-8 py-2 mb-0"><?= $moneda['anio'] !== null ? (int) $moneda['anio'] : '<span class="text-muted">No especificado</span>' ?></dd>

                    <dt class="col-sm-4 text-muted py-2 border-top mt-2">Descripción</dt>
                    <dd class="col-sm-8 py-2 border-top mt-2 mb-0">
                        <?= !empty($moneda['descripcion']) ? nl2br(Url::e($moneda['descripcion'])) : '<span class="text-muted fst-italic">Sin descripción registrada.</span>' ?>
                    </dd>
                </dl>
            </div>
        </div>
    </div>
</div>

<!-- Lightbox -->
<div class="modal fade" id="lightboxModal" tabindex="-1" aria-labelledby="lightboxModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content bg-dark text-white border-0 rounded-4 overflow-hidden">
            <div class="modal-header border-secondary border-opacity-25">
                <h2 class="modal-title h6 fw-semibold" id="lightboxModalLabel">Vista ampliada</h2>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body text-center p-3 bg-black">
                <img id="lightboxImage" src="" alt="Vista ampliada" class="img-fluid rounded-2" style="max-height: 75vh;">
            </div>
        </div>
    </div>
</div>

<?php if (Auth::can('monedas.eliminar')): ?>
<div class="modal fade" id="deleteMonedaModal" tabindex="-1" aria-labelledby="deleteMonedaModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <form method="POST" action="<?= Url::e(Url::to('/monedas/eliminar/' . $mId)) ?>" id="deleteMonedaForm">
                <?= Auth::csrfField() ?>
                <div class="modal-header border-bottom">
                    <h2 class="modal-title h5 fw-bold text-danger" id="deleteMonedaModalLabel"><i class="bi bi-exclamation-triangle me-1"></i>Eliminar Moneda</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="mb-2">¿Estás seguro de que deseas eliminar permanentemente <strong id="deleteMonedaTitulo"></strong>?</p>
                    <p class="text-muted small mb-0">También se eliminarán sus fotografías almacenadas.</p>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger"><i class="bi bi-trash me-1"></i>Eliminar definitivamente</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
