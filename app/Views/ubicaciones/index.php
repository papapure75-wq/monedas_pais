<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Url;
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold text-dark mb-1">Ubicaciones Físicas</h1>
        <p class="text-muted mb-0">Organiza álbumes, cajas, tubos, sobres y otros contenedores de tu colección.</p>
    </div>
    <button
        type="button"
        class="btn btn-dark d-inline-flex align-items-center gap-2"
        data-bs-toggle="modal"
        data-bs-target="#ubicacionModal"
        data-ubicacion-mode="create"
    >
        <i class="bi bi-plus-lg"></i><span>Nueva Ubicación</span>
    </button>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white border-bottom py-3 px-4">
        <div class="row g-2 align-items-center">
            <div class="col-12 col-md-5 col-lg-5">
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="search" id="searchUbicaciones" class="form-control border-start-0" placeholder="Buscar por código, nombre o descripción..." data-table-filter="ubicacionesTable" aria-label="Buscar ubicaciones">
                </div>
            </div>
            <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                <select id="filterTipoUbicacion" class="form-select" data-table-type-filter="ubicacionesTable" aria-label="Filtrar por tipo">
                    <option value="">Todos los tipos</option>
                    <?php foreach ($tiposUbicacion as $key => $meta): ?>
                        <option value="<?= Url::e($key) ?>"><?= Url::e($meta['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-sm-6 col-md-3 col-lg-4 text-sm-end">
                <span class="text-muted small">
                    Mostrando <strong id="ubicacionesCount"><?= count($ubicaciones) ?></strong> de <?= count($ubicaciones) ?> ubicación(es)
                </span>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="ubicacionesTable" data-count-target="ubicacionesCount">
            <thead class="table-light">
                <tr>
                    <th class="ps-4" style="width: 120px;">Código</th>
                    <th>Nombre y Descripción</th>
                    <th style="width: 130px;">Tipo</th>
                    <th class="text-center" style="width: 130px;">Variedades</th>
                    <th class="text-center" style="width: 130px;">Piezas</th>
                    <th class="text-end pe-4" style="width: 150px;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($ubicaciones === []): ?>
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="bi bi-box-seam fs-2 d-block mb-2 opacity-50"></i>
                            Aún no has registrado ubicaciones físicas.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($ubicaciones as $ubi): ?>
                        <?php
                        $tipoKey    = $ubi['tipo'];
                        $tipoMeta   = $tiposUbicacion[$tipoKey] ?? $tiposUbicacion['otro'];
                        $variedades = (int) $ubi['total_variedades'];
                        $piezas     = (int) $ubi['total_piezas'];
                        $filterText = mb_strtolower($ubi['codigo'] . ' ' . $ubi['nombre'] . ' ' . ($ubi['descripcion'] ?? ''));
                        ?>
                        <tr data-filter-text="<?= Url::e($filterText) ?>" data-filter-type="<?= Url::e($tipoKey) ?>">
                            <td class="ps-4">
                                <span class="badge text-bg-dark font-monospace px-2 py-1"><?= Url::e($ubi['codigo']) ?></span>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?= Url::e($ubi['nombre']) ?></div>
                                <?php if (!empty($ubi['descripcion'])): ?>
                                    <div class="text-muted small text-truncate" style="max-width: 420px;"><?= Url::e($ubi['descripcion']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge rounded-pill <?= Url::e($tipoMeta['badge']) ?> d-inline-flex align-items-center gap-1">
                                    <i class="bi <?= Url::e($tipoMeta['icon']) ?>"></i><?= Url::e($tipoMeta['label']) ?>
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="badge rounded-pill <?= $variedades > 0 ? 'text-bg-primary' : 'text-bg-secondary bg-opacity-25 text-dark' ?>">
                                    <?= number_format($variedades, 0, ',', '.') ?>
                                </span>
                            </td>
                            <td class="text-center fw-semibold text-dark"><?= number_format($piezas, 0, ',', '.') ?></td>
                            <td class="text-end pe-4">
                                <div class="btn-group btn-group-sm" role="group">
                                    <button
                                        type="button"
                                        class="btn btn-outline-primary"
                                        data-bs-toggle="modal"
                                        data-bs-target="#ubicacionModal"
                                        data-ubicacion-mode="edit"
                                        data-id="<?= (int) $ubi['id'] ?>"
                                        data-codigo="<?= Url::e($ubi['codigo']) ?>"
                                        data-nombre="<?= Url::e($ubi['nombre']) ?>"
                                        data-tipo="<?= Url::e($ubi['tipo']) ?>"
                                        data-descripcion="<?= Url::e($ubi['descripcion'] ?? '') ?>"
                                        title="Editar ubicación"
                                    ><i class="bi bi-pencil-square"></i></button>
                                    <button
                                        type="button"
                                        class="btn btn-outline-danger"
                                        data-bs-toggle="modal"
                                        data-bs-target="#deleteUbicacionModal"
                                        data-id="<?= (int) $ubi['id'] ?>"
                                        data-codigo="<?= Url::e($ubi['codigo']) ?>"
                                        data-nombre="<?= Url::e($ubi['nombre']) ?>"
                                        data-variedades="<?= $variedades ?>"
                                        title="Eliminar ubicación"
                                    ><i class="bi bi-trash"></i></button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <tr class="d-none" data-empty-search-row>
                        <td colspan="6" class="text-center py-4 text-muted">
                            <i class="bi bi-search me-1"></i>No se encontraron ubicaciones con los filtros aplicados.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Crear / Editar Ubicación -->
<div class="modal fade" id="ubicacionModal" tabindex="-1" aria-labelledby="ubicacionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <form
                method="POST"
                action="<?= Url::e(Url::to('/ubicaciones/crear')) ?>"
                data-create-url="<?= Url::e(Url::to('/ubicaciones/crear')) ?>"
                data-edit-url="<?= Url::e(Url::to('/ubicaciones/editar')) ?>"
                data-validate-form="ubicacion"
                novalidate
            >
                <?= Auth::csrfField() ?>
                <input type="hidden" name="id" id="ubicacionId" value="">

                <div class="modal-header border-bottom">
                    <h2 class="modal-title h5 fw-bold" id="ubicacionModalLabel">Nueva Ubicación</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body p-4">
                    <div data-form-alert></div>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-sm-5">
                            <label for="ubicacionCodigo" class="form-label small fw-semibold">Código único <span class="text-danger">*</span></label>
                            <input type="text" class="form-control font-monospace text-uppercase" id="ubicacionCodigo" name="codigo" maxlength="50" placeholder="Ej. A1, C2, T1" data-uppercase required>
                        </div>
                        <div class="col-12 col-sm-7">
                            <label for="ubicacionTipo" class="form-label small fw-semibold">Tipo <span class="text-danger">*</span></label>
                            <select class="form-select" id="ubicacionTipo" name="tipo" required>
                                <?php foreach ($tiposUbicacion as $key => $meta): ?>
                                    <option value="<?= Url::e($key) ?>"><?= Url::e($meta['label']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="ubicacionNombre" class="form-label small fw-semibold">Nombre <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="ubicacionNombre" name="nombre" maxlength="120" placeholder="Ej. Álbum Venezuela Siglo XX" required>
                    </div>

                    <div class="mb-0">
                        <label for="ubicacionDescripcion" class="form-label small fw-semibold">Descripción <span class="text-muted fw-normal">(opcional)</span></label>
                        <textarea class="form-control" id="ubicacionDescripcion" name="descripcion" rows="3"></textarea>
                    </div>
                </div>

                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-dark"><i class="bi bi-check-lg me-1"></i>Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Eliminar Ubicación -->
<div class="modal fade" id="deleteUbicacionModal" tabindex="-1" aria-labelledby="deleteUbicacionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <form method="POST" action="<?= Url::e(Url::to('/ubicaciones/eliminar')) ?>">
                <?= Auth::csrfField() ?>
                <input type="hidden" name="id" id="deleteUbicacionId" value="">

                <div class="modal-header border-bottom">
                    <h2 class="modal-title h5 fw-bold text-danger" id="deleteUbicacionModalLabel">
                        <i class="bi bi-exclamation-triangle me-1"></i>Eliminar Ubicación
                    </h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body p-4">
                    <p class="mb-2">¿Estás seguro de que deseas eliminar la ubicación <strong id="deleteUbicacionNombre"></strong>?</p>
                    <div id="deleteUbicacionWarning" class="alert alert-warning small d-none mb-0" role="alert"></div>
                </div>

                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger" id="deleteUbicacionSubmitBtn"><i class="bi bi-trash me-1"></i>Eliminar</button>
                </div>
            </form>
        </div>
    </div>
</div>
