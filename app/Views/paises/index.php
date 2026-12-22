<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Url;
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold text-dark mb-1">Países / Emisores</h1>
        <p class="text-muted mb-0">Administra el catálogo de países y emisores numismáticos.</p>
    </div>
    <button
        type="button"
        class="btn btn-dark d-inline-flex align-items-center gap-2"
        data-bs-toggle="modal"
        data-bs-target="#paisModal"
        data-pais-mode="create"
    >
        <i class="bi bi-plus-lg"></i><span>Nuevo País</span>
    </button>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white border-bottom py-3 px-4">
        <div class="row g-2 align-items-center">
            <div class="col-12 col-md-6 col-lg-5">
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="search" id="searchPaises" class="form-control border-start-0" placeholder="Buscar por nombre o código ISO..." data-table-filter="paisesTable" aria-label="Buscar países">
                </div>
            </div>
            <div class="col-12 col-md-6 col-lg-7 text-md-end">
                <span class="text-muted small">
                    Mostrando <strong id="paisesCount"><?= count($paises) ?></strong> de <?= count($paises) ?> país(es)
                </span>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="paisesTable" data-count-target="paisesCount">
            <thead class="table-light">
                <tr>
                    <th class="ps-4" style="width: 70px;">#</th>
                    <th>País / Emisor</th>
                    <th style="width: 140px;">Código ISO</th>
                    <th class="text-center" style="width: 190px;">Monedas Asociadas</th>
                    <th class="text-end pe-4" style="width: 160px;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($paises === []): ?>
                    <tr>
                        <td colspan="5" class="text-center py-5 text-muted">
                            <i class="bi bi-globe-americas fs-2 d-block mb-2 opacity-50"></i>
                            No hay países registrados todavía.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($paises as $index => $pais): ?>
                        <?php $totalMonedas = (int) $pais['total_monedas']; ?>
                        <tr data-filter-text="<?= Url::e(mb_strtolower($pais['nombre'] . ' ' . ($pais['codigo_iso'] ?? ''))) ?>">
                            <td class="ps-4 text-muted small"><?= $index + 1 ?></td>
                            <td class="fw-semibold text-dark"><?= Url::e($pais['nombre']) ?></td>
                            <td>
                                <?php if (!empty($pais['codigo_iso'])): ?>
                                    <span class="badge text-bg-light border text-dark font-monospace"><?= Url::e($pais['codigo_iso']) ?></span>
                                <?php else: ?>
                                    <span class="text-muted small">&mdash;</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <span class="badge rounded-pill <?= $totalMonedas > 0 ? 'text-bg-primary' : 'text-bg-secondary bg-opacity-25 text-dark' ?>">
                                    <?= number_format($totalMonedas, 0, ',', '.') ?>
                                </span>
                            </td>
                            <td class="text-end pe-4">
                                <div class="btn-group btn-group-sm" role="group">
                                    <button
                                        type="button"
                                        class="btn btn-outline-primary"
                                        data-bs-toggle="modal"
                                        data-bs-target="#paisModal"
                                        data-pais-mode="edit"
                                        data-id="<?= (int) $pais['id'] ?>"
                                        data-nombre="<?= Url::e($pais['nombre']) ?>"
                                        data-codigo-iso="<?= Url::e($pais['codigo_iso'] ?? '') ?>"
                                        title="Editar país"
                                    ><i class="bi bi-pencil-square"></i></button>
                                    <button
                                        type="button"
                                        class="btn btn-outline-danger"
                                        data-bs-toggle="modal"
                                        data-bs-target="#deletePaisModal"
                                        data-id="<?= (int) $pais['id'] ?>"
                                        data-nombre="<?= Url::e($pais['nombre']) ?>"
                                        data-monedas="<?= $totalMonedas ?>"
                                        title="Eliminar país"
                                    ><i class="bi bi-trash"></i></button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <tr class="d-none" data-empty-search-row>
                        <td colspan="5" class="text-center py-4 text-muted">
                            <i class="bi bi-search me-1"></i>No se encontraron países que coincidan con tu búsqueda.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Crear / Editar País -->
<div class="modal fade" id="paisModal" tabindex="-1" aria-labelledby="paisModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <form
                method="POST"
                action="<?= Url::e(Url::to('/paises/crear')) ?>"
                data-create-url="<?= Url::e(Url::to('/paises/crear')) ?>"
                data-edit-url="<?= Url::e(Url::to('/paises/editar')) ?>"
                data-validate-form="pais"
                novalidate
            >
                <?= Auth::csrfField() ?>
                <input type="hidden" name="id" id="paisId" value="">

                <div class="modal-header border-bottom">
                    <h2 class="modal-title h5 fw-bold" id="paisModalLabel">Nuevo País</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body p-4">
                    <div data-form-alert></div>

                    <div class="mb-3">
                        <label for="paisNombre" class="form-label small fw-semibold">Nombre del país o emisor <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="paisNombre" name="nombre" maxlength="100" placeholder="Ej. Argentina, Imperio Romano..." required>
                    </div>

                    <div class="mb-0">
                        <label for="paisCodigoIso" class="form-label small fw-semibold">Código ISO <span class="text-muted fw-normal">(opcional, máx. 5 caracteres)</span></label>
                        <input type="text" class="form-control font-monospace text-uppercase" id="paisCodigoIso" name="codigo_iso" maxlength="5" placeholder="Ej. VE, US, ES" data-uppercase>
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

<!-- Modal Eliminar País -->
<div class="modal fade" id="deletePaisModal" tabindex="-1" aria-labelledby="deletePaisModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <form method="POST" action="<?= Url::e(Url::to('/paises/eliminar')) ?>">
                <?= Auth::csrfField() ?>
                <input type="hidden" name="id" id="deletePaisId" value="">

                <div class="modal-header border-bottom">
                    <h2 class="modal-title h5 fw-bold text-danger" id="deletePaisModalLabel">
                        <i class="bi bi-exclamation-triangle me-1"></i>Eliminar País
                    </h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body p-4">
                    <p class="mb-2">¿Estás seguro de que deseas eliminar el país <strong id="deletePaisNombre"></strong>?</p>
                    <div id="deletePaisWarning" class="alert alert-warning small d-none mb-0" role="alert"></div>
                </div>

                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger" id="deletePaisSubmitBtn"><i class="bi bi-trash me-1"></i>Eliminar</button>
                </div>
            </form>
        </div>
    </div>
</div>
