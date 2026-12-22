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

// Etiquetas legibles para los chips de filtros activos
$paisNameById = [];
foreach ($paises as $p) {
    $paisNameById[(int) $p['id']] = $p['nombre'];
}
$albumNameById = [];
foreach ($albumes as $a) {
    $albumNameById[(int) $a['id']] = $a['nombre'];
}
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold text-navy mb-1">Inventario de Monedas</h1>
        <p class="text-muted mb-0">Explora, busca y organiza todas las piezas de tu colección personal.</p>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <!-- Selector Galería / Tabla -->
        <div class="btn-group btn-group-sm bg-white p-1 rounded-3 border shadow-sm" role="group" aria-label="Cambiar vista">
            <button type="button" class="btn btn-sm rounded-2 border-0" data-monedas-view="gallery" title="Vista Galería">
                <i class="bi bi-grid-3x3-gap me-1"></i>Galería
            </button>
            <button type="button" class="btn btn-sm rounded-2 border-0" data-monedas-view="table" title="Vista Tabla">
                <i class="bi bi-list-ul me-1"></i>Tabla
            </button>
        </div>

        <?php if (Auth::can('monedas.crear')): ?>
        <a href="<?= Url::e(Url::to('/monedas/crear')) ?>" class="btn btn-cs-gold d-inline-flex align-items-center gap-2">
            <i class="bi bi-plus-lg"></i><span>Nueva Moneda</span>
        </a>
        <?php endif; ?>
    </div>
</div>

<!-- Barra de filtros combinables -->
<div class="cs-card mb-4">
    <div class="card-body p-3 p-lg-4">
        <form method="GET" action="<?= Url::e(Url::to('/monedas')) ?>" class="row g-3 align-items-end">
            <?php if (!Url::usePrettyUrls()): ?>
                <input type="hidden" name="route" value="/monedas">
            <?php endif; ?>

            <div class="col-12 col-lg-4">
                <label for="filterQ" class="form-label small fw-semibold text-navy mb-1">Buscar en toda la colección</label>
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                    <input type="search" id="filterQ" name="q" class="form-control border-start-0" value="<?= Url::e($filters['q']) ?>" placeholder="País, denominación, año, álbum o descripción...">
                </div>
            </div>

            <div class="col-12 col-sm-6 col-lg-3">
                <label for="filterPais" class="form-label small fw-semibold text-navy mb-1">País</label>
                <input type="search" class="form-control form-control-sm mb-1" placeholder="Filtrar país..." data-select-search="filterPais">
                <select id="filterPais" name="pais_id" class="form-select form-select-sm">
                    <option value="">Todos los países</option>
                    <?php foreach ($paises as $p): ?>
                        <option value="<?= (int) $p['id'] ?>" <?= $filters['pais_id'] === (int) $p['id'] ? 'selected' : '' ?>>
                            <?= Url::e($p['nombre']) ?><?= !empty($p['codigo_iso']) ? ' (' . Url::e($p['codigo_iso']) . ')' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-12 col-sm-6 col-lg-3">
                <label for="filterAlbum" class="form-label small fw-semibold text-navy mb-1">Álbum</label>
                <select id="filterAlbum" name="album_id" class="form-select">
                    <option value="">Todos los álbumes</option>
                    <?php foreach ($albumes as $a): ?>
                        <option value="<?= (int) $a['id'] ?>" <?= $filters['album_id'] === (int) $a['id'] ? 'selected' : '' ?>>
                            <?= Url::e($a['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-12 col-sm-6 col-lg-2">
                <label for="filterAnio" class="form-label small fw-semibold text-navy mb-1">Año</label>
                <input type="number" id="filterAnio" name="anio" class="form-control" value="<?= Url::e($filters['anio']) ?>" placeholder="Ej. 1998">
            </div>

            <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-3 pt-1">
                <div class="form-check form-switch m-0">
                    <input class="form-check-input" type="checkbox" role="switch" id="filterRepetidas" name="solo_repetidas" value="1" <?= $filters['solo_repetidas'] ? 'checked' : '' ?>>
                    <label class="form-check-label small fw-semibold text-navy" for="filterRepetidas">Solo con repetidas disponibles</label>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <?php if ($hasActiveFilters): ?>
                        <a href="<?= Url::e(Url::to('/monedas')) ?>" class="btn btn-sm btn-cs-outline-navy"><i class="bi bi-x-circle me-1"></i>Limpiar</a>
                    <?php endif; ?>
                    <button type="submit" class="btn btn-sm btn-cs-navy px-3"><i class="bi bi-funnel me-1"></i>Filtrar</button>
                </div>
            </div>
        </form>

        <!-- Chips de filtros activos -->
        <?php if ($hasActiveFilters): ?>
            <div class="d-flex flex-wrap align-items-center gap-2 mt-3 pt-3 border-top">
                <span class="small text-muted fw-semibold"><i class="bi bi-sliders me-1"></i>Activos:</span>
                <?php if ($filters['q'] !== ''): ?>
                    <span class="badge badge-cs-navy rounded-pill px-3 py-1">Texto: “<?= Url::e($filters['q']) ?>”</span>
                <?php endif; ?>
                <?php if ($filters['pais_id'] > 0 && isset($paisNameById[$filters['pais_id']])): ?>
                    <span class="badge badge-cs-gold rounded-pill px-3 py-1"><i class="bi bi-globe2 me-1"></i><?= Url::e($paisNameById[$filters['pais_id']]) ?></span>
                <?php endif; ?>
                <?php if ($filters['album_id'] > 0 && isset($albumNameById[$filters['album_id']])): ?>
                    <span class="badge badge-cs-gold rounded-pill px-3 py-1"><i class="bi bi-journal-bookmark me-1"></i><?= Url::e($albumNameById[$filters['album_id']]) ?></span>
                <?php endif; ?>
                <?php if ($filters['anio'] !== ''): ?>
                    <span class="badge badge-cs-navy rounded-pill px-3 py-1">Año: <?= Url::e($filters['anio']) ?></span>
                <?php endif; ?>
                <?php if ($filters['solo_repetidas']): ?>
                    <span class="badge rounded-pill text-bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-3 py-1">Solo repetidas</span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Encabezado de conteo -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 px-1">
    <span class="small text-muted">
        Mostrando <strong class="text-navy"><?= count($monedas) ?></strong> de <strong class="text-navy"><?= number_format($totalRows, 0, ',', '.') ?></strong> registro(s)
    </span>
    <span class="small text-muted">Página <strong class="text-navy"><?= $page ?></strong> de <strong class="text-navy"><?= $totalPages ?></strong></span>
</div>

<?php if ($monedas === []): ?>
    <div class="cs-card text-center py-5 px-4">
        <i class="bi bi-coin fs-1 text-gold d-block mb-2 opacity-75"></i>
        <h2 class="h5 fw-bold text-navy mb-1">Sin monedas para mostrar</h2>
        <p class="text-muted small mb-3">
            <?= $hasActiveFilters ? 'No se encontraron monedas con los filtros seleccionados.' : 'Aún no has agregado monedas a tu colección.' ?>
        </p>
        <?php if ($hasActiveFilters): ?>
            <a href="<?= Url::e(Url::to('/monedas')) ?>" class="btn btn-sm btn-cs-outline-navy">Ver toda la colección</a>
        <?php elseif (Auth::can('monedas.crear')): ?>
            <a href="<?= Url::e(Url::to('/monedas/crear')) ?>" class="btn btn-sm btn-cs-gold"><i class="bi bi-plus-lg me-1"></i>Agregar primera moneda</a>
        <?php endif; ?>
    </div>
<?php else: ?>

    <!-- VISTA GALERÍA -->
    <div id="monedasGalleryView" class="row g-4">
        <?php foreach ($monedas as $m): ?>
            <?php
            $thumbUrl = MonedaController::imageUrl($m['imagen_anverso']);
            $mId      = (int) $m['id'];
            $mTitle   = $m['pais_nombre'] . ' — ' . $m['denominacion'] . ($m['anio'] !== null ? ' (' . $m['anio'] . ')' : '');
            ?>
            <div class="col-12 col-sm-6 col-xl-4 col-xxl-3">
                <div class="cs-card cs-card-hover h-100 d-flex flex-column overflow-hidden">
                    <div class="coin-gallery-media d-flex align-items-center justify-content-center p-3">
                        <?php if ($thumbUrl !== null): ?>
                            <img
                                src="<?= Url::e($thumbUrl) ?>"
                                alt="<?= Url::e($m['denominacion']) ?>"
                                class="coin-thumb-clickable"
                                data-lightbox-src="<?= Url::e($thumbUrl) ?>"
                                data-lightbox-title="<?= Url::e($mTitle) ?>"
                            >
                        <?php else: ?>
                            <a href="<?= Url::e(Url::to('/monedas/ver/' . $mId)) ?>" class="text-decoration-none text-center text-muted">
                                <i class="bi bi-coin display-4 text-gold opacity-50 d-block"></i>
                                <span class="small">Sin foto</span>
                            </a>
                        <?php endif; ?>

                        <span class="badge badge-cs-gold position-absolute top-0 start-0 m-2 px-2 py-1 shadow-sm">
                            <?= Url::e($m['denominacion']) ?>
                        </span>

                        <?php if ($m['anio'] !== null): ?>
                            <span class="badge badge-cs-navy position-absolute top-0 end-0 m-2 px-2 py-1">
                                <?= (int) $m['anio'] ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <div class="card-body p-3 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                            <a href="<?= Url::e(Url::to('/monedas/ver/' . $mId)) ?>" class="fw-bold text-navy text-decoration-none">
                                <?= Url::e($m['pais_nombre']) ?>
                            </a>
                            <?php if (!empty($m['pais_iso'])): ?>
                                <span class="text-muted font-monospace small"><?= Url::e($m['pais_iso']) ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="mb-2">
                            <?php if (!empty($m['album_nombre'])): ?>
                                <a href="<?= Url::e(Url::to('/albumes/ver/' . (int) $m['album_id'])) ?>" class="badge bg-light text-navy border text-decoration-none fw-normal">
                                    <i class="bi bi-journal-bookmark text-gold me-1"></i><?= Url::e($m['album_nombre']) ?>
                                </a>
                            <?php else: ?>
                                <span class="badge bg-light text-muted border fw-normal">Sin álbum</span>
                            <?php endif; ?>
                        </div>

                        <p class="small text-muted mb-3 flex-grow-1" style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                            <?= !empty($m['descripcion']) ? Url::e($m['descripcion']) : '<span class="fst-italic opacity-75">Sin descripción registrada.</span>' ?>
                        </p>

                        <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                            <div class="small">
                                <span class="fw-bold text-navy"><?= number_format((int) $m['cantidad'], 0, ',', '.') ?></span>
                                <span class="text-muted">pza(s)</span>
                                <?php if ((int) $m['repetidas'] > 0): ?>
                                    <span class="badge rounded-pill text-bg-success bg-opacity-10 text-success border border-success border-opacity-25 ms-1">
                                        <?= number_format((int) $m['repetidas'], 0, ',', '.') ?> rep.
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="btn-group btn-group-sm" role="group">
                                <a href="<?= Url::e(Url::to('/monedas/ver/' . $mId)) ?>" class="btn btn-cs-outline-navy" title="Ver ficha"><i class="bi bi-eye"></i></a>
                                <?php if (Auth::can('monedas.editar')): ?>
                                <a href="<?= Url::e(Url::to('/monedas/editar/' . $mId)) ?>" class="btn btn-cs-outline-navy" title="Editar"><i class="bi bi-pencil-square"></i></a>
                                <?php endif; ?>
                                <?php if (Auth::can('monedas.eliminar')): ?>
                                <button
                                    type="button"
                                    class="btn btn-outline-danger"
                                    data-bs-toggle="modal"
                                    data-bs-target="#deleteMonedaModal"
                                    data-action-url="<?= Url::e(Url::to('/monedas/eliminar/' . $mId)) ?>"
                                    data-titulo="<?= Url::e($mTitle) ?>"
                                    title="Eliminar"
                                ><i class="bi bi-trash"></i></button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- VISTA TABLA -->
    <div id="monedasTableView" class="cs-card d-none">
        <div class="table-responsive">
            <table class="table cs-table align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4" style="width: 70px;">Foto</th>
                        <th>País</th>
                        <th>Denominación</th>
                        <th class="text-center" style="width: 85px;">Año</th>
                        <th>Álbum</th>
                        <th class="text-center" style="width: 115px;">Cant. / Rep.</th>
                        <th>Descripción</th>
                        <th class="text-end pe-4" style="width: 140px;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($monedas as $m): ?>
                        <?php
                        $thumbUrl = MonedaController::imageUrl($m['imagen_anverso']);
                        $mId      = (int) $m['id'];
                        $mTitle   = $m['pais_nombre'] . ' — ' . $m['denominacion'] . ($m['anio'] !== null ? ' (' . $m['anio'] . ')' : '');
                        ?>
                        <tr>
                            <td class="ps-4">
                                <?php if ($thumbUrl !== null): ?>
                                    <img
                                        src="<?= Url::e($thumbUrl) ?>"
                                        alt="<?= Url::e($m['denominacion']) ?>"
                                        class="coin-thumb coin-thumb-clickable"
                                        data-lightbox-src="<?= Url::e($thumbUrl) ?>"
                                        data-lightbox-title="<?= Url::e($mTitle) ?>"
                                    >
                                <?php else: ?>
                                    <a href="<?= Url::e(Url::to('/monedas/ver/' . $mId)) ?>" class="coin-thumb-placeholder d-inline-flex align-items-center justify-content-center text-decoration-none">
                                        <i class="bi bi-coin text-gold fs-5"></i>
                                    </a>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="fw-semibold text-navy small"><?= Url::e($m['pais_nombre']) ?></div>
                                <?php if (!empty($m['pais_iso'])): ?>
                                    <span class="text-muted font-monospace" style="font-size: 0.72rem;"><?= Url::e($m['pais_iso']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="<?= Url::e(Url::to('/monedas/ver/' . $mId)) ?>" class="badge badge-cs-gold text-decoration-none px-2 py-1">
                                    <?= Url::e($m['denominacion']) ?>
                                </a>
                            </td>
                            <td class="text-center small fw-semibold text-navy"><?= $m['anio'] !== null ? (int) $m['anio'] : '<span class="text-muted fw-normal">&mdash;</span>' ?></td>
                            <td class="small">
                                <?php if (!empty($m['album_nombre'])): ?>
                                    <a href="<?= Url::e(Url::to('/albumes/ver/' . (int) $m['album_id'])) ?>" class="badge bg-light border text-navy text-decoration-none">
                                        <i class="bi bi-journal-bookmark me-1 text-gold"></i><?= Url::e($m['album_nombre']) ?>
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">Sin álbum</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <div class="fw-bold text-navy"><?= number_format((int) $m['cantidad'], 0, ',', '.') ?></div>
                                <?php if ((int) $m['repetidas'] > 0): ?>
                                    <span class="badge rounded-pill text-bg-success bg-opacity-10 text-success border border-success border-opacity-25" style="font-size: 0.7rem;">
                                        <?= number_format((int) $m['repetidas'], 0, ',', '.') ?> rep.
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted" style="font-size: 0.72rem;">0 rep.</span>
                                <?php endif; ?>
                            </td>
                            <td class="small text-muted">
                                <div class="text-truncate" style="max-width: 240px;" title="<?= Url::e($m['descripcion'] ?? '') ?>">
                                    <?= !empty($m['descripcion']) ? Url::e($m['descripcion']) : '&mdash;' ?>
                                </div>
                            </td>
                            <td class="text-end pe-4">
                                <div class="btn-group btn-group-sm" role="group">
                                    <a href="<?= Url::e(Url::to('/monedas/ver/' . $mId)) ?>" class="btn btn-cs-outline-navy" title="Ver ficha"><i class="bi bi-eye"></i></a>
                                    <?php if (Auth::can('monedas.editar')): ?>
                                    <a href="<?= Url::e(Url::to('/monedas/editar/' . $mId)) ?>" class="btn btn-cs-outline-navy" title="Editar"><i class="bi bi-pencil-square"></i></a>
                                    <?php endif; ?>
                                    <?php if (Auth::can('monedas.eliminar')): ?>
                                    <button
                                        type="button"
                                        class="btn btn-outline-danger"
                                        data-bs-toggle="modal"
                                        data-bs-target="#deleteMonedaModal"
                                        data-action-url="<?= Url::e(Url::to('/monedas/eliminar/' . $mId)) ?>"
                                        data-titulo="<?= Url::e($mTitle) ?>"
                                        title="Eliminar"
                                    ><i class="bi bi-trash"></i></button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if ($totalPages > 1): ?>
        <nav aria-label="Paginación de inventario" class="mt-4">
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
    <?php endif; ?>

<?php endif; ?>

<?php if (Auth::can('monedas.eliminar')): ?>
<div class="modal fade" id="deleteMonedaModal" tabindex="-1" aria-labelledby="deleteMonedaModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow">
            <form method="POST" action="" id="deleteMonedaForm">
                <?= Auth::csrfField() ?>
                <div class="modal-header modal-header-navy">
                    <h2 class="modal-title h6 fw-bold" id="deleteMonedaModalLabel"><i class="bi bi-exclamation-triangle text-gold me-2"></i>Eliminar Moneda</h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="mb-2">¿Estás seguro de que deseas eliminar permanentemente <strong id="deleteMonedaTitulo" class="text-navy"></strong>?</p>
                    <p class="text-muted small mb-0">También se eliminarán sus fotografías almacenadas en el servidor.</p>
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
