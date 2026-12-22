<?php
declare(strict_types=1);

use App\Controllers\MonedaController;
use App\Core\Auth;
use App\Core\Url;

$hasActiveFilters = $activeFilters !== [];

$buildPageUrl = static function (int $targetPage) use ($activeFilters): string {
    $query = array_merge($activeFilters, ['page' => $targetPage]);
    return Url::to('/monedas?' . http_build_query($query));
};
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold text-dark mb-1">Inventario de Monedas</h1>
        <p class="text-muted mb-0">Catálogo completo de piezas, variedades, conservación y resguardo físico.</p>
    </div>
    <?php if (Auth::can('monedas.crear')): ?>
    <a href="<?= Url::e(Url::to('/monedas/crear')) ?>" class="btn btn-dark d-inline-flex align-items-center gap-2">
        <i class="bi bi-plus-lg"></i><span>Nueva Moneda</span>
    </a>
    <?php endif; ?>
</div>

<!-- Barra de filtros combinables -->
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-3 p-lg-4">
        <form method="GET" action="<?= Url::e(Url::to('/monedas')) ?>" class="row g-3 align-items-end">
            <?php if (!Url::usePrettyUrls()): ?>
                <input type="hidden" name="route" value="/monedas">
            <?php endif; ?>

            <div class="col-12 col-lg-4">
                <label for="filterQ" class="form-label small fw-semibold mb-1">Buscar</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="search" id="filterQ" name="q" class="form-control border-start-0" value="<?= Url::e($filters['q']) ?>" placeholder="Código, denominación, año, ceca, metal, variedad, ref...">
                </div>
            </div>

            <div class="col-12 col-sm-6 col-lg-3">
                <label for="filterPais" class="form-label small fw-semibold mb-1">País / Emisor</label>
                <select id="filterPais" name="pais_id" class="form-select">
                    <option value="">Todos los países</option>
                    <?php foreach ($paises as $p): ?>
                        <option value="<?= (int) $p['id'] ?>" <?= $filters['pais_id'] === (int) $p['id'] ? 'selected' : '' ?>>
                            <?= Url::e($p['nombre']) ?><?= !empty($p['codigo_iso']) ? ' (' . Url::e($p['codigo_iso']) . ')' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-12 col-sm-6 col-lg-3">
                <label for="filterUbicacion" class="form-label small fw-semibold mb-1">Ubicación</label>
                <select id="filterUbicacion" name="ubicacion_id" class="form-select">
                    <option value="">Todas las ubicaciones</option>
                    <?php foreach ($ubicaciones as $u): ?>
                        <option value="<?= (int) $u['id'] ?>" <?= $filters['ubicacion_id'] === (int) $u['id'] ? 'selected' : '' ?>>
                            <?= Url::e($u['codigo']) ?> &mdash; <?= Url::e($u['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-12 col-sm-6 col-lg-2">
                <label for="filterConservacion" class="form-label small fw-semibold mb-1">Conservación</label>
                <select id="filterConservacion" name="conservacion" class="form-select">
                    <option value="">Todas</option>
                    <?php foreach ($conservaciones as $key => $meta): ?>
                        <option value="<?= Url::e($key) ?>" <?= $filters['conservacion'] === $key ? 'selected' : '' ?>>
                            <?= Url::e($meta['label']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-3 pt-1">
                <div class="form-check form-switch m-0">
                    <input class="form-check-input" type="checkbox" role="switch" id="filterRepetidas" name="solo_repetidas" value="1" <?= $filters['solo_repetidas'] ? 'checked' : '' ?>>
                    <label class="form-check-label small fw-semibold text-dark" for="filterRepetidas">Solo monedas con repetidas disponibles</label>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <?php if ($hasActiveFilters): ?>
                        <a href="<?= Url::e(Url::to('/monedas')) ?>" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-x-circle me-1"></i>Limpiar filtros
                        </a>
                    <?php endif; ?>
                    <button type="submit" class="btn btn-sm btn-primary px-3"><i class="bi bi-funnel me-1"></i>Filtrar</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Tabla de resultados -->
<div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white border-bottom py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="small text-muted">
            Mostrando <strong><?= count($monedas) ?></strong> de <strong><?= number_format($totalRows, 0, ',', '.') ?></strong> variedad(es)
            <?php if ($hasActiveFilters): ?>
                <span class="badge text-bg-light border ms-1">Filtros activos</span>
            <?php endif; ?>
        </span>
        <span class="small text-muted">Página <strong><?= $page ?></strong> de <strong><?= $totalPages ?></strong></span>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-4" style="width: 68px;">Foto</th>
                    <th>Código</th>
                    <th>País</th>
                    <th>Denominación y Año</th>
                    <th>Variedad / Metal</th>
                    <th class="text-center">Estado</th>
                    <th class="text-center">Cant. / Rep.</th>
                    <th>Ubicación</th>
                    <th class="text-end pe-4" style="width: 175px;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($monedas === []): ?>
                    <tr>
                        <td colspan="9" class="text-center py-5 text-muted">
                            <i class="bi bi-coin fs-1 d-block mb-2 opacity-50"></i>
                            <?= $hasActiveFilters ? 'No se encontraron monedas con los filtros seleccionados.' : 'Tu inventario está vacío.' ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($monedas as $m): ?>
                        <?php
                        $thumbUrl = MonedaController::imageUrl($m['imagen_anverso']);
                        $consMeta = $conservaciones[$m['conservacion']] ?? $conservaciones['MBC'];
                        $mId      = (int) $m['id'];
                        ?>
                        <tr>
                            <td class="ps-4">
                                <a href="<?= Url::e(Url::to('/monedas/ver/' . $mId)) ?>" class="d-inline-block text-decoration-none">
                                    <?php if ($thumbUrl !== null): ?>
                                        <img src="<?= Url::e($thumbUrl) ?>" alt="Anverso <?= Url::e($m['codigo_unico']) ?>" class="coin-thumb rounded-3 border">
                                    <?php else: ?>
                                        <div class="coin-thumb-placeholder rounded-3 border d-flex align-items-center justify-content-center">
                                            <i class="bi bi-coin text-muted fs-5"></i>
                                        </div>
                                    <?php endif; ?>
                                </a>
                            </td>
                            <td>
                                <a href="<?= Url::e(Url::to('/monedas/ver/' . $mId)) ?>" class="badge text-bg-dark font-monospace text-decoration-none">
                                    <?= Url::e($m['codigo_unico']) ?>
                                </a>
                                <?php if (!empty($m['referencia_catalogo'])): ?>
                                    <div class="text-muted mt-1" style="font-size: 0.72rem;">Ref: <?= Url::e($m['referencia_catalogo']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark small"><?= Url::e($m['pais_nombre']) ?></div>
                                <?php if (!empty($m['pais_iso'])): ?>
                                    <span class="text-muted font-monospace" style="font-size: 0.72rem;"><?= Url::e($m['pais_iso']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?= Url::e($m['denominacion']) ?></div>
                                <div class="text-muted small">
                                    Año <?= (int) $m['anio'] ?><?= !empty($m['ceca']) ? ' · ' . Url::e($m['ceca']) : '' ?>
                                </div>
                            </td>
                            <td>
                                <div class="small text-dark text-truncate" style="max-width: 210px;" title="<?= Url::e($m['variedad']) ?>"><?= Url::e($m['variedad']) ?></div>
                                <?php if (!empty($m['metal'])): ?>
                                    <div class="text-muted" style="font-size: 0.76rem;"><i class="bi bi-gem me-1"></i><?= Url::e($m['metal']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <span class="badge rounded-pill <?= Url::e($consMeta['badge']) ?>" title="<?= Url::e($consMeta['label']) ?>"><?= Url::e($consMeta['short']) ?></span>
                            </td>
                            <td class="text-center">
                                <div class="fw-bold text-dark"><?= number_format((int) $m['cantidad'], 0, ',', '.') ?></div>
                                <?php if ((int) $m['repetidas'] > 0): ?>
                                    <span class="badge rounded-pill text-bg-success bg-opacity-10 text-success border border-success border-opacity-25" style="font-size: 0.7rem;">
                                        <?= number_format((int) $m['repetidas'], 0, ',', '.') ?> rep.
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted" style="font-size: 0.72rem;">0 rep.</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($m['ubicacion_codigo'])): ?>
                                    <span class="badge text-bg-light border text-dark font-monospace"><?= Url::e($m['ubicacion_codigo']) ?></span>
                                    <?php if (!empty($m['posicion_exacta'])): ?>
                                        <div class="text-muted small mt-1"><?= Url::e($m['posicion_exacta']) ?></div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted small">Sin asignar</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-4">
                                <div class="btn-group btn-group-sm" role="group">
                                    <a href="<?= Url::e(Url::to('/monedas/ver/' . $mId)) ?>" class="btn btn-outline-secondary" title="Ver ficha"><i class="bi bi-eye"></i></a>
                                    <?php if (Auth::can('monedas.editar')): ?>
                                    <a href="<?= Url::e(Url::to('/monedas/editar/' . $mId)) ?>" class="btn btn-outline-primary" title="Editar"><i class="bi bi-pencil-square"></i></a>
                                    <?php endif; ?>
                                    <?php if (Auth::can('movimientos.crear')): ?>
                                    <button
                                        type="button"
                                        class="btn btn-outline-success"
                                        data-bs-toggle="modal"
                                        data-bs-target="#movimientoModal"
                                        data-action-url="<?= Url::e(Url::to('/monedas/movimiento/' . $mId)) ?>"
                                        data-moneda-titulo="<?= Url::e($m['codigo_unico'] . ' — ' . $m['denominacion'] . ' (' . $m['anio'] . ')') ?>"
                                        data-cantidad="<?= (int) $m['cantidad'] ?>"
                                        data-repetidas="<?= (int) $m['repetidas'] ?>"
                                        title="Registrar movimiento"
                                    ><i class="bi bi-arrow-left-right"></i></button>
                                    <?php endif; ?>
                                    <?php if (Auth::can('monedas.eliminar')): ?>
                                    <button
                                        type="button"
                                        class="btn btn-outline-danger"
                                        data-bs-toggle="modal"
                                        data-bs-target="#deleteMonedaModal"
                                        data-action-url="<?= Url::e(Url::to('/monedas/eliminar/' . $mId)) ?>"
                                        data-titulo="<?= Url::e($m['codigo_unico'] . ' — ' . $m['denominacion'] . ' (' . $m['anio'] . ')') ?>"
                                        title="Eliminar moneda"
                                    ><i class="bi bi-trash"></i></button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
    <div class="card-footer bg-white border-top py-3 px-4">
        <nav aria-label="Paginación de inventario">
            <ul class="pagination pagination-sm justify-content-center mb-0">
                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= Url::e($buildPageUrl(max(1, $page - 1))) ?>"><i class="bi bi-chevron-left"></i></a>
                </li>
                <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
                    <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                        <a class="page-link" href="<?= Url::e($buildPageUrl($p)) ?>"><?= $p ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= Url::e($buildPageUrl(min($totalPages, $page + 1))) ?>"><i class="bi bi-chevron-right"></i></a>
                </li>
            </ul>
        </nav>
    </div>
    <?php endif; ?>
</div>

<?php if (Auth::can('movimientos.crear')): ?>
<div class="modal fade" id="movimientoModal" tabindex="-1" aria-labelledby="movimientoModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <form method="POST" action="" id="movimientoForm" data-validate-form="movimiento" novalidate>
                <?= Auth::csrfField() ?>
                <input type="hidden" name="redirect_to" value="index">

                <div class="modal-header border-bottom">
                    <h2 class="modal-title h5 fw-bold" id="movimientoModalLabel"><i class="bi bi-arrow-left-right me-1 text-success"></i>Registrar Movimiento</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body p-4">
                    <div class="p-3 rounded-3 bg-light border mb-3 small">
                        <div class="fw-semibold text-dark" id="movMonedaTitulo"></div>
                        <div class="text-muted mt-1">
                            Stock actual: <strong id="movStockActual">0</strong> &middot;
                            Repetidas: <strong id="movRepActual">0</strong>
                        </div>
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
            <form method="POST" action="" id="deleteMonedaForm">
                <?= Auth::csrfField() ?>
                <div class="modal-header border-bottom">
                    <h2 class="modal-title h5 fw-bold text-danger" id="deleteMonedaModalLabel"><i class="bi bi-exclamation-triangle me-1"></i>Eliminar Moneda</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="mb-2">¿Estás seguro de que deseas eliminar permanentemente la moneda <strong id="deleteMonedaTitulo"></strong>?</p>
                    <p class="text-muted small mb-0">Esta acción eliminará su historial de movimientos y sus fotografías en el servidor.</p>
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
