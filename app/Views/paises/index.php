<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Flag;
use App\Core\Url;

$totalPaises      = count($paises);
$paisesConMonedas = 0;
foreach ($paises as $p) {
    if ((int) $p['total_monedas'] > 0) {
        $paisesConMonedas++;
    }
}
$paisesSinMonedas = $totalPaises - $paisesConMonedas;
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold text-navy mb-1">Países del Mundo</h1>
        <p class="text-muted mb-0">
            Catálogo mundial precargado (<strong class="text-navy"><?= $totalPaises ?></strong> países &middot;
            <strong class="text-gold"><?= $paisesConMonedas ?></strong> en tu colección &middot;
            <strong class="text-secondary"><?= $paisesSinMonedas ?></strong> faltantes).
        </p>
    </div>
    <button
        type="button"
        class="btn btn-cs-gold d-inline-flex align-items-center gap-2"
        data-bs-toggle="modal"
        data-bs-target="#paisModal"
        data-pais-mode="create"
    >
        <i class="bi bi-plus-lg"></i><span>Agregar País / Emisor</span>
    </button>
</div>

<!-- Barra de búsqueda y filtro por estado -->
<div class="cs-filter-card mb-3">
    <div class="row g-3 align-items-end">
        <div class="col-12 col-xl-5">
            <label for="searchPaises" class="form-label small fw-semibold text-navy mb-1">Buscar país o moneda</label>
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                <input
                    type="search"
                    id="searchPaises"
                    class="form-control border-start-0"
                    placeholder="País, código ISO, moneda o símbolo (ej. EUR, Bolívar)..."
                    data-paises-search
                    aria-label="Buscar países"
                >
            </div>
        </div>

        <div class="col-12 col-xl-7">
            <label class="form-label small fw-semibold text-navy mb-1 d-block">Estado en mi colección</label>
            <div class="cs-segmented-filter" role="group" aria-label="Filtrar países por estado en la colección" data-paises-status-group>
                <button
                    type="button"
                    class="cs-segmented-btn is-active"
                    data-paises-status="all"
                    data-status="all"
                    aria-pressed="true"
                >
                    <i class="bi bi-globe2"></i>
                    <span>Todos</span>
                    <span class="cs-seg-count"><?= $totalPaises ?></span>
                </button>
                <button
                    type="button"
                    class="cs-segmented-btn"
                    data-paises-status="owned"
                    data-status="owned"
                    aria-pressed="false"
                >
                    <i class="bi bi-star-fill text-gold"></i>
                    <span>En mi colección</span>
                    <span class="cs-seg-count"><?= $paisesConMonedas ?></span>
                </button>
                <button
                    type="button"
                    class="cs-segmented-btn"
                    data-paises-status="missing"
                    data-status="missing"
                    aria-pressed="false"
                >
                    <i class="bi bi-dash-circle"></i>
                    <span>No en colección</span>
                    <span class="cs-seg-count"><?= $paisesSinMonedas ?></span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Resumen dinámico y limpieza rápida -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 px-1">
    <div class="small text-muted cs-tabular d-flex flex-wrap align-items-center gap-2">
        <span>
            Mostrando <strong class="text-navy" id="paisesCount"><?= $totalPaises ?></strong> de <strong class="text-navy"><?= $totalPaises ?></strong> países
        </span>
        <span class="badge rounded-pill badge-cs-gold d-none" id="paisesActiveFilterBadge"></span>
    </div>
    <button
        type="button"
        class="btn btn-sm btn-cs-outline-navy d-none"
        id="paisesResetFiltersBtn"
        data-paises-reset
    >
        <i class="bi bi-x-lg me-1"></i>Limpiar filtros
    </button>
</div>

<div class="cs-card overflow-hidden">

    <div class="table-responsive">
        <table class="table cs-table align-middle mb-0" id="paisesTable">
            <thead>
                <tr>
                    <th class="ps-4" style="width: 60px;">#</th>
                    <th>País / Emisor</th>
                    <th style="width: 90px;">ISO</th>
                    <th>Moneda Oficial</th>
                    <th class="text-center" style="width: 145px;">En Colección</th>
                    <th class="text-end pe-4" style="width: 130px;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($paises as $index => $pais): ?>
                    <?php
                    $totalRegistros = (int) $pais['total_monedas'];
                    $totalPiezas    = (int) ($pais['total_piezas'] ?? 0);
                    $hasCoins       = $totalRegistros > 0;
                    $searchBlob     = mb_strtolower(
                        $pais['nombre'] . ' ' .
                        ($pais['codigo_iso'] ?? '') . ' ' .
                        ($pais['moneda_oficial'] ?? '') . ' ' .
                        ($pais['simbolo_moneda'] ?? '') . ' ' .
                        ($pais['codigo_moneda'] ?? '')
                    );
                    ?>
                    <tr
                        style="<?= $hasCoins ? 'background-color: rgba(197, 160, 89, 0.06);' : '' ?>"
                        data-pais-row
                        data-filter-text="<?= Url::e($searchBlob) ?>"
                        data-has-coins="<?= $hasCoins ? '1' : '0' ?>"
                    >
                        <td class="ps-4 text-muted small cs-tabular" data-pais-index><?= $index + 1 ?></td>
                        <td class="fw-semibold text-navy">
                            <span class="d-inline-flex align-items-center gap-2">
                                <?= Flag::html($pais['codigo_iso'] ?? null, (string) $pais['nombre'], 'md') ?>
                                <?php if ($hasCoins): ?>
                                    <a href="<?= Url::e(Url::to('/monedas?pais_id=' . (int) $pais['id'])) ?>" class="text-decoration-none text-navy">
                                        <?= Url::e($pais['nombre']) ?>
                                    </a>
                                    <i class="bi bi-star-fill text-gold small" title="Presente en tu colección"></i>
                                <?php else: ?>
                                    <span><?= Url::e($pais['nombre']) ?></span>
                                <?php endif; ?>
                            </span>
                        </td>
                        <td>
                            <?php if (!empty($pais['codigo_iso'])): ?>
                                <span class="badge bg-light border text-navy font-monospace"><?= Url::e($pais['codigo_iso']) ?></span>
                            <?php else: ?>
                                <span class="text-muted small">&mdash;</span>
                            <?php endif; ?>
                        </td>
                        <td class="small">
                            <?php if (!empty($pais['moneda_oficial'])): ?>
                                <span class="text-dark"><?= Url::e($pais['moneda_oficial']) ?></span>
                                <?php if (!empty($pais['simbolo_moneda'])): ?>
                                    <span class="badge badge-cs-gold font-monospace ms-1" title="Símbolo corto"><?= Url::e($pais['simbolo_moneda']) ?></span>
                                <?php endif; ?>
                                <?php if (!empty($pais['codigo_moneda'])): ?>
                                    <span class="badge bg-light border text-muted font-monospace ms-1"><?= Url::e($pais['codigo_moneda']) ?></span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-muted">&mdash;</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php if ($hasCoins): ?>
                                <span class="badge rounded-pill badge-cs-navy px-2 py-1">
                                    <?= number_format($totalPiezas, 0, ',', '.') ?> pieza<?= $totalPiezas === 1 ? '' : 's' ?>
                                </span>
                                <span class="text-muted small d-block" style="font-size: 0.72rem;">(<?= $totalRegistros ?> reg.)</span>
                            <?php else: ?>
                                <span class="text-muted small">0</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end pe-4">
                            <div class="btn-group btn-group-sm" role="group">
                                <button
                                    type="button"
                                    class="btn btn-cs-outline-navy"
                                    data-bs-toggle="modal"
                                    data-bs-target="#paisModal"
                                    data-pais-mode="edit"
                                    data-id="<?= (int) $pais['id'] ?>"
                                    data-nombre="<?= Url::e($pais['nombre']) ?>"
                                    data-codigo-iso="<?= Url::e($pais['codigo_iso'] ?? '') ?>"
                                    data-moneda-oficial="<?= Url::e($pais['moneda_oficial'] ?? '') ?>"
                                    data-simbolo-moneda="<?= Url::e($pais['simbolo_moneda'] ?? '') ?>"
                                    data-codigo-moneda="<?= Url::e($pais['codigo_moneda'] ?? '') ?>"
                                    title="Editar país"
                                ><i class="bi bi-pencil-square"></i></button>
                                <button
                                    type="button"
                                    class="btn btn-outline-danger"
                                    data-bs-toggle="modal"
                                    data-bs-target="#deletePaisModal"
                                    data-id="<?= (int) $pais['id'] ?>"
                                    data-nombre="<?= Url::e($pais['nombre']) ?>"
                                    data-monedas="<?= $totalRegistros ?>"
                                    title="Eliminar país"
                                ><i class="bi bi-trash"></i></button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <tr class="d-none" id="paisesEmptyRow">
                    <td colspan="6" class="text-center py-5 text-muted">
                        <i class="bi bi-search fs-3 text-gold d-block mb-2 opacity-50"></i>
                        <div class="mb-2">No se encontraron países que coincidan con los filtros actuales.</div>
                        <button type="button" class="btn btn-sm btn-cs-outline-navy px-3" data-paises-reset>
                            Mostrar todos los países
                        </button>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Crear / Editar País -->
<div class="modal fade" id="paisModal" tabindex="-1" aria-labelledby="paisModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow">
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
                <div class="modal-header modal-header-navy">
                    <h2 class="modal-title h6 fw-bold" id="paisModalLabel"><i class="bi bi-globe2 text-gold me-2"></i>Nuevo País</h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-4">
                    <div data-form-alert></div>
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-sm-8">
                            <label for="paisNombre" class="form-label small fw-semibold text-navy">Nombre del país o emisor <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="paisNombre" name="nombre" maxlength="100" required>
                        </div>
                        <div class="col-12 col-sm-4">
                            <label for="paisCodigoIso" class="form-label small fw-semibold text-navy">ISO</label>
                            <input type="text" class="form-control font-monospace text-uppercase" id="paisCodigoIso" name="codigo_iso" maxlength="5" placeholder="VE" data-uppercase>
                        </div>
                    </div>
                    <div class="row g-3 mb-0">
                        <div class="col-12 col-sm-6">
                            <label for="paisMonedaOficial" class="form-label small fw-semibold text-navy">Moneda Oficial</label>
                            <input type="text" class="form-control" id="paisMonedaOficial" name="moneda_oficial" maxlength="100" placeholder="Ej. Bolívar, Euro francés">
                        </div>
                        <div class="col-6 col-sm-3">
                            <label for="paisSimboloMoneda" class="form-label small fw-semibold text-navy">Símbolo</label>
                            <input type="text" class="form-control font-monospace" id="paisSimboloMoneda" name="simbolo_moneda" maxlength="15" placeholder="Bs, €, $">
                        </div>
                        <div class="col-6 col-sm-3">
                            <label for="paisCodigoMoneda" class="form-label small fw-semibold text-navy">ISO 4217</label>
                            <input type="text" class="form-control font-monospace text-uppercase" id="paisCodigoMoneda" name="codigo_moneda" maxlength="10" placeholder="VES" data-uppercase>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-sm btn-cs-outline-navy" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-sm btn-cs-gold"><i class="bi bi-check-lg me-1"></i>Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Eliminar País -->
<div class="modal fade" id="deletePaisModal" tabindex="-1" aria-labelledby="deletePaisModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow">
            <form method="POST" action="<?= Url::e(Url::to('/paises/eliminar')) ?>">
                <?= Auth::csrfField() ?>
                <input type="hidden" name="id" id="deletePaisId" value="">
                <div class="modal-header modal-header-navy">
                    <h2 class="modal-title h6 fw-bold" id="deletePaisModalLabel"><i class="bi bi-exclamation-triangle text-gold me-2"></i>Eliminar País</h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="mb-2">¿Estás seguro de que deseas eliminar el país <strong id="deletePaisNombre" class="text-navy"></strong>?</p>
                    <div id="deletePaisWarning" class="alert alert-warning small d-none mb-0" role="alert"></div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-sm btn-cs-outline-navy" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-sm btn-danger" id="deletePaisSubmitBtn"><i class="bi bi-trash me-1"></i>Eliminar</button>
                </div>
            </form>
        </div>
    </div>
</div>
