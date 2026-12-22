<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Url;

$consMeta   = $conservaciones[$moneda['conservacion']] ?? $conservaciones['MBC'];
$valorTotal = (float) $moneda['valor_estimado'] * (int) $moneda['cantidad'];
$mId        = (int) $moneda['id'];
?>

<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
            <span class="badge text-bg-dark font-monospace fs-6"><?= Url::e($moneda['codigo_unico']) ?></span>
            <span class="badge rounded-pill <?= Url::e($consMeta['badge']) ?>"><?= Url::e($consMeta['label']) ?></span>
            <?php if (!empty($moneda['referencia_catalogo'])): ?>
                <span class="badge text-bg-light border text-dark">Ref: <?= Url::e($moneda['referencia_catalogo']) ?></span>
            <?php endif; ?>
        </div>
        <h1 class="h3 fw-bold text-dark mb-1"><?= Url::e($moneda['denominacion']) ?> &mdash; <?= (int) $moneda['anio'] ?></h1>
        <p class="text-muted mb-0">
            <?= Url::e($moneda['pais_nombre']) ?><?= !empty($moneda['pais_iso']) ? ' (' . Url::e($moneda['pais_iso']) . ')' : '' ?>
            &middot; Variedad: <strong class="text-dark"><?= Url::e($moneda['variedad']) ?></strong>
        </p>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <a href="<?= Url::e(Url::to('/monedas')) ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Inventario</a>
        <?php if (Auth::can('monedas.editar')): ?>
        <a href="<?= Url::e(Url::to('/monedas/editar/' . $mId)) ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-pencil-square me-1"></i>Editar</a>
        <?php endif; ?>
        <?php if (Auth::can('movimientos.crear')): ?>
        <button
            type="button"
            class="btn btn-success btn-sm"
            data-bs-toggle="modal"
            data-bs-target="#movimientoModal"
            data-action-url="<?= Url::e(Url::to('/monedas/movimiento/' . $mId)) ?>"
            data-moneda-titulo="<?= Url::e($moneda['codigo_unico'] . ' — ' . $moneda['denominacion'] . ' (' . $moneda['anio'] . ')') ?>"
            data-cantidad="<?= (int) $moneda['cantidad'] ?>"
            data-repetidas="<?= (int) $moneda['repetidas'] ?>"
        ><i class="bi bi-arrow-left-right me-1"></i>Registrar Movimiento</button>
        <?php endif; ?>
        <?php if (Auth::can('monedas.eliminar')): ?>
        <button
            type="button"
            class="btn btn-outline-danger btn-sm"
            data-bs-toggle="modal"
            data-bs-target="#deleteMonedaModal"
            data-action-url="<?= Url::e(Url::to('/monedas/eliminar/' . $mId)) ?>"
            data-titulo="<?= Url::e($moneda['codigo_unico'] . ' — ' . $moneda['denominacion'] . ' (' . $moneda['anio'] . ')') ?>"
        ><i class="bi bi-trash me-1"></i>Eliminar</button>
        <?php endif; ?>
    </div>
</div>

<div class="row g-4 mb-4">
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
                                <img src="<?= Url::e($anversoUrl) ?>" alt="Anverso" class="img-fluid rounded-3 coin-photo-clickable" data-lightbox-src="<?= Url::e($anversoUrl) ?>" data-lightbox-title="Anverso — <?= Url::e($moneda['codigo_unico']) ?>">
                            <?php else: ?>
                                <div class="text-center text-muted py-4"><i class="bi bi-coin fs-1 d-block opacity-25 mb-1"></i><span class="small">Sin foto</span></div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="small fw-semibold text-muted text-center mb-2">Reverso</div>
                        <div class="coin-photo-frame rounded-4 border bg-light d-flex align-items-center justify-content-center p-2">
                            <?php if ($reversoUrl !== null): ?>
                                <img src="<?= Url::e($reversoUrl) ?>" alt="Reverso" class="img-fluid rounded-3 coin-photo-clickable" data-lightbox-src="<?= Url::e($reversoUrl) ?>" data-lightbox-title="Reverso — <?= Url::e($moneda['codigo_unico']) ?>">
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

    <div class="col-12 col-lg-7">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-bottom py-3 px-4">
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-card-list me-2 text-primary"></i>Detalles Numismáticos e Inventario</h2>
            </div>
            <div class="card-body p-4">
                <div class="row g-3 mb-4">
                    <div class="col-4">
                        <div class="p-3 rounded-3 bg-light border text-center">
                            <div class="text-muted small">Cantidad</div>
                            <div class="h4 fw-bold text-dark mb-0"><?= number_format((int) $moneda['cantidad'], 0, ',', '.') ?></div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-3 rounded-3 bg-light border text-center">
                            <div class="text-muted small">Repetidas</div>
                            <div class="h4 fw-bold text-success mb-0"><?= number_format((int) $moneda['repetidas'], 0, ',', '.') ?></div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-3 rounded-3 bg-light border text-center">
                            <div class="text-muted small">Valor Unit.</div>
                            <div class="h4 fw-bold text-dark mb-0">$<?= number_format((float) $moneda['valor_estimado'], 2, ',', '.') ?></div>
                        </div>
                    </div>
                </div>

                <dl class="row mb-0 small">
                    <dt class="col-sm-4 text-muted py-1">País / Emisor</dt>
                    <dd class="col-sm-8 fw-semibold py-1 mb-0"><?= Url::e($moneda['pais_nombre']) ?><?= !empty($moneda['pais_iso']) ? ' (' . Url::e($moneda['pais_iso']) . ')' : '' ?></dd>
                    <dt class="col-sm-4 text-muted py-1">Denominación / Año</dt>
                    <dd class="col-sm-8 py-1 mb-0"><?= Url::e($moneda['denominacion']) ?> (<?= (int) $moneda['anio'] ?>)</dd>
                    <dt class="col-sm-4 text-muted py-1">Variedad</dt>
                    <dd class="col-sm-8 py-1 mb-0"><?= Url::e($moneda['variedad']) ?></dd>
                    <dt class="col-sm-4 text-muted py-1">Ceca</dt>
                    <dd class="col-sm-8 py-1 mb-0"><?= !empty($moneda['ceca']) ? Url::e($moneda['ceca']) : '<span class="text-muted">&mdash;</span>' ?></dd>
                    <dt class="col-sm-4 text-muted py-1">Metal</dt>
                    <dd class="col-sm-8 py-1 mb-0"><?= !empty($moneda['metal']) ? Url::e($moneda['metal']) : '<span class="text-muted">&mdash;</span>' ?></dd>
                    <dt class="col-sm-4 text-muted py-1">Ubicación Física</dt>
                    <dd class="col-sm-8 py-1 mb-0">
                        <?php if (!empty($moneda['ubicacion_codigo'])): ?>
                            <span class="badge text-bg-dark font-monospace me-1"><?= Url::e($moneda['ubicacion_codigo']) ?></span>
                            <?= Url::e($moneda['ubicacion_nombre']) ?>
                            <?= !empty($moneda['posicion_exacta']) ? ' · Posición: <strong>' . Url::e($moneda['posicion_exacta']) . '</strong>' : '' ?>
                        <?php else: ?>
                            <span class="text-muted">Sin ubicación asignada</span>
                        <?php endif; ?>
                    </dd>
                    <dt class="col-sm-4 text-muted py-1">Valor Total Est.</dt>
                    <dd class="col-sm-8 fw-semibold py-1 mb-0">$<?= number_format($valorTotal, 2, ',', '.') ?></dd>
                    <dt class="col-sm-4 text-muted py-1">Registrado por</dt>
                    <dd class="col-sm-8 py-1 mb-0"><?= Url::e($moneda['creador_nombre']) ?> <span class="text-muted">el <?= Url::e(date('d/m/Y H:i', strtotime((string) $moneda['creado_en']))) ?></span></dd>
                    <?php if (!empty($moneda['notas'])): ?>
                        <dt class="col-sm-4 text-muted py-2 border-top mt-2">Notas</dt>
                        <dd class="col-sm-8 py-2 border-top mt-2 mb-0"><?= nl2br(Url::e($moneda['notas'])) ?></dd>
                    <?php endif; ?>
                </dl>
            </div>
        </div>
    </div>
</div>

<!-- Historial de Movimientos -->
<div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white border-bottom py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h2 class="h6 fw-bold mb-0">
            <i class="bi bi-clock-history me-2 text-success"></i>Historial de Movimientos
            <span class="badge rounded-pill text-bg-light border text-dark ms-1"><?= count($movimientos) ?></span>
        </h2>
        <?php if (Auth::can('movimientos.crear')): ?>
        <button
            type="button"
            class="btn btn-sm btn-outline-success"
            data-bs-toggle="modal"
            data-bs-target="#movimientoModal"
            data-action-url="<?= Url::e(Url::to('/monedas/movimiento/' . $mId)) ?>"
            data-moneda-titulo="<?= Url::e($moneda['codigo_unico'] . ' — ' . $moneda['denominacion'] . ' (' . $moneda['anio'] . ')') ?>"
            data-cantidad="<?= (int) $moneda['cantidad'] ?>"
            data-repetidas="<?= (int) $moneda['repetidas'] ?>"
        ><i class="bi bi-plus-lg me-1"></i>Nuevo Movimiento</button>
        <?php endif; ?>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-4" style="width: 170px;">Fecha</th>
                    <th style="width: 130px;">Tipo</th>
                    <th class="text-center" style="width: 110px;">Cantidad</th>
                    <th>Observación</th>
                    <th class="pe-4" style="width: 180px;">Usuario</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($movimientos === []): ?>
                    <tr><td colspan="5" class="text-center py-4 text-muted">No hay movimientos registrados.</td></tr>
                <?php else: ?>
                    <?php foreach ($movimientos as $mv): ?>
                        <?php
                        $mvMeta = $movimientoTipos[$mv['tipo']] ?? $movimientoTipos['ajuste'];
                        $qty    = (int) $mv['cantidad'];
                        $prefix = ($mv['tipo'] === 'entrada' || ($mv['tipo'] === 'ajuste' && $qty > 0)) ? '+' : '';
                        if ($mv['tipo'] === 'salida' || $mv['tipo'] === 'canje') {
                            $prefix = '-';
                        }
                        ?>
                        <tr>
                            <td class="ps-4 small text-muted"><?= Url::e(date('d/m/Y H:i', strtotime((string) $mv['fecha']))) ?></td>
                            <td><span class="badge rounded-pill <?= Url::e($mvMeta['badge']) ?> d-inline-flex align-items-center gap-1"><i class="bi <?= Url::e($mvMeta['icon']) ?>"></i><?= Url::e($mvMeta['label']) ?></span></td>
                            <td class="text-center fw-bold"><?= Url::e($prefix . $qty) ?></td>
                            <td class="small"><?= !empty($mv['observacion']) ? Url::e($mv['observacion']) : '<span class="text-muted">&mdash;</span>' ?></td>
                            <td class="pe-4 small text-muted"><?= Url::e($mv['usuario_nombre']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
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

<?php if (Auth::can('movimientos.crear')): ?>
<div class="modal fade" id="movimientoModal" tabindex="-1" aria-labelledby="movimientoModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <form method="POST" action="<?= Url::e(Url::to('/monedas/movimiento/' . $mId)) ?>" id="movimientoForm" data-validate-form="movimiento" novalidate>
                <?= Auth::csrfField() ?>
                <input type="hidden" name="redirect_to" value="ver">
                <div class="modal-header border-bottom">
                    <h2 class="modal-title h5 fw-bold" id="movimientoModalLabel"><i class="bi bi-arrow-left-right me-1 text-success"></i>Registrar Movimiento</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="p-3 rounded-3 bg-light border mb-3 small">
                        <div class="fw-semibold text-dark" id="movMonedaTitulo"></div>
                        <div class="text-muted mt-1">Stock actual: <strong id="movStockActual"><?= (int) $moneda['cantidad'] ?></strong> &middot; Repetidas: <strong id="movRepActual"><?= (int) $moneda['repetidas'] ?></strong></div>
                    </div>
                    <div data-form-alert></div>
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-sm-6">
                            <label for="movTipo" class="form-label small fw-semibold">Tipo</label>
                            <select class="form-select" id="movTipo" name="tipo" required>
                                <?php foreach ($movimientoTipos as $key => $meta): ?>
                                    <option value="<?= Url::e($key) ?>"><?= Url::e($meta['label']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label for="movCantidad" class="form-label small fw-semibold">Cantidad</label>
                            <input type="number" class="form-control" id="movCantidad" name="cantidad" min="1" step="1" value="1" required>
                        </div>
                    </div>
                    <div class="mb-3 d-none" id="movAjusteDireccionGroup">
                        <label for="movDireccion" class="form-label small fw-semibold">Dirección del ajuste</label>
                        <select class="form-select" id="movDireccion" name="direccion">
                            <option value="sumar">Sumar al inventario (+)</option>
                            <option value="restar">Restar del inventario (-)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="movRepetidas" class="form-label small fw-semibold">Actualizar repetidas <span class="text-muted fw-normal">(opcional)</span></label>
                        <input type="number" class="form-control" id="movRepetidas" name="nueva_repetidas" min="0" step="1" placeholder="Dejar vacío para ajuste automático">
                    </div>
                    <div class="mb-0">
                        <label for="movObservacion" class="form-label small fw-semibold">Observación</label>
                        <input type="text" class="form-control" id="movObservacion" name="observacion" maxlength="255">
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-dark"><i class="bi bi-check-lg me-1"></i>Registrar</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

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
                    <p class="mb-2">¿Estás seguro de que deseas eliminar permanentemente la moneda <strong id="deleteMonedaTitulo"></strong>?</p>
                    <p class="text-muted small mb-0">Esta acción eliminará su historial de movimientos y sus imágenes almacenadas.</p>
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
