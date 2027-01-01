<?php
declare(strict_types=1);

use App\Controllers\MonedaController;
use App\Core\Auth;
use App\Core\Flag;
use App\Core\Url;

$hasActiveFilters = $activeFilters !== [];

$buildPageUrl = static function (int $targetPage) use ($queryParams): string {
    $query = array_merge($queryParams, ['page' => $targetPage]);
    return Url::to('/monedas?' . http_build_query($query));
};

$buildRemoveFilterUrl = static function (string $keyToRemove) use ($queryParams): string {
    $remaining = $queryParams;
    unset($remaining[$keyToRemove]);
    return $remaining !== []
        ? Url::to('/monedas?' . http_build_query($remaining))
        : Url::to('/monedas');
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

$rangeStart = $totalRows > 0 ? ($offset + 1) : 0;
$rangeEnd   = $totalRows > 0 ? min($totalRows, $offset + count($monedas)) : 0;

// Ventana deslizante para paginación escalable (1 ... p-2..p+2 ... totalPages)
$pageItems = [];
if ($totalPages > 1) {
    $windowStart = max(2, $page - 2);
    $windowEnd   = min($totalPages - 1, $page + 2);

    $pageItems[] = 1;
    if ($windowStart > 2) {
        $pageItems[] = '...';
    }
    for ($p = $windowStart; $p <= $windowEnd; $p++) {
        $pageItems[] = $p;
    }
    if ($windowEnd < $totalPages - 1) {
        $pageItems[] = '...';
    }
    if ($totalPages > 1) {
        $pageItems[] = $totalPages;
    }
}
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h4 fw-bold text-navy mb-0">Inventario de Monedas</h1>
        <p class="text-muted small mb-0">Explora, filtra y ordena toda tu colección personal.</p>
    </div>

    <!-- Interruptor limpio [Tabla | Galería] (Tabla predeterminada) -->
    <div class="btn-group btn-group-sm bg-white p-1 rounded-3 border shadow-sm" role="group" aria-label="Cambiar vista">
        <button type="button" class="btn btn-sm rounded-2 border-0 btn-cs-navy" data-monedas-view="tabla" title="Vista Tabla">
            <i class="bi bi-list-ul me-1"></i>Tabla
        </button>
        <button type="button" class="btn btn-sm rounded-2 border-0 text-muted" data-monedas-view="galeria" title="Vista Galería">
            <i class="bi bi-grid-3x3-gap me-1"></i>Galería
        </button>
    </div>
</div>

<!-- Barra de filtros minimalista alineada -->
<div class="cs-filter-card mb-3">
    <form method="GET" action="<?= Url::e(Url::to('/monedas')) ?>" class="row g-2 align-items-end">
        <?php if (!Url::usePrettyUrls()): ?>
            <input type="hidden" name="route" value="/monedas">
        <?php endif; ?>
        <?php if ($orden !== 'recientes'): ?>
            <input type="hidden" name="orden" value="<?= Url::e($orden) ?>">
        <?php endif; ?>
        <?php if ($perPage !== 25): ?>
            <input type="hidden" name="per_page" value="<?= $perPage ?>">
        <?php endif; ?>

        <div class="col-12 col-lg-4">
            <label for="filterQ" class="form-label small fw-semibold text-navy mb-1">Buscar</label>
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                <input type="search" id="filterQ" name="q" class="form-control border-start-0" value="<?= Url::e($filters['q']) ?>" placeholder="País, denominación, año, álbum o nota...">
            </div>
        </div>

        <div class="col-12 col-sm-6 col-lg-3">
            <label for="filterPais" class="form-label small fw-semibold text-navy mb-1">País</label>
            <select id="filterPais" name="pais_id" class="form-select js-select-pais" data-placeholder="Todos los países..." data-allow-clear="true">
                <option value="">Todos los países</option>
                <?php foreach ($paises as $p): ?>
                    <option
                        value="<?= (int) $p['id'] ?>"
                        data-iso="<?= Url::e(strtolower((string) ($p['codigo_iso'] ?? ''))) ?>"
                        <?= $filters['pais_id'] === (int) $p['id'] ? 'selected' : '' ?>
                    >
                        <?= Url::e($p['nombre']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-12 col-sm-6 col-lg-2">
            <label for="filterAlbum" class="form-label small fw-semibold text-navy mb-1">Álbum</label>
            <select id="filterAlbum" name="album_id" class="form-select js-select-album" data-placeholder="Todos los álbumes..." data-allow-clear="true">
                <option value="">Todos los álbumes</option>
                <?php foreach ($albumes as $a): ?>
                    <option value="<?= (int) $a['id'] ?>" <?= $filters['album_id'] === (int) $a['id'] ? 'selected' : '' ?>>
                        <?= Url::e($a['nombre']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-6 col-sm-6 col-lg-1">
            <label for="filterAnio" class="form-label small fw-semibold text-navy mb-1">Año</label>
            <input type="number" id="filterAnio" name="anio" class="form-control cs-tabular" value="<?= Url::e($filters['anio']) ?>" placeholder="1998">
        </div>

        <div class="col-6 col-sm-6 col-lg-2 d-grid">
            <button type="submit" class="btn btn-cs-navy btn-filter-submit">
                <i class="bi bi-funnel me-1"></i>Filtrar
            </button>
        </div>

        <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 mt-1 border-top" style="border-color: #EFF2F7 !important;">
            <div class="form-check form-switch m-0">
                <input class="form-check-input" type="checkbox" role="switch" id="filterRepetidas" name="solo_repetidas" value="1" <?= $filters['solo_repetidas'] ? 'checked' : '' ?>>
                <label class="form-check-label small fw-medium text-navy" for="filterRepetidas">Solo con repetidas disponibles</label>
            </div>

            <?php if ($hasActiveFilters): ?>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <?php if ($filters['q'] !== ''): ?>
                        <a href="<?= Url::e($buildRemoveFilterUrl('q')) ?>" class="badge badge-cs-navy rounded-pill px-2 py-1 cs-chip-remove" title="Quitar filtro de texto">
                            <span>“<?= Url::e($filters['q']) ?>”</span><i class="bi bi-x"></i>
                        </a>
                    <?php endif; ?>
                    <?php if ($filters['pais_id'] > 0 && isset($paisNameById[$filters['pais_id']])): ?>
                        <a href="<?= Url::e($buildRemoveFilterUrl('pais_id')) ?>" class="badge badge-cs-gold rounded-pill px-2 py-1 cs-chip-remove" title="Quitar filtro de país">
                            <span><?= Url::e($paisNameById[$filters['pais_id']]) ?></span><i class="bi bi-x"></i>
                        </a>
                    <?php endif; ?>
                    <?php if ($filters['album_id'] > 0 && isset($albumNameById[$filters['album_id']])): ?>
                        <a href="<?= Url::e($buildRemoveFilterUrl('album_id')) ?>" class="badge badge-cs-gold rounded-pill px-2 py-1 cs-chip-remove" title="Quitar filtro de álbum">
                            <span><?= Url::e($albumNameById[$filters['album_id']]) ?></span><i class="bi bi-x"></i>
                        </a>
                    <?php endif; ?>
                    <?php if ($filters['anio'] !== ''): ?>
                        <a href="<?= Url::e($buildRemoveFilterUrl('anio')) ?>" class="badge badge-cs-navy rounded-pill px-2 py-1 cs-chip-remove" title="Quitar filtro de año">
                            <span>Año <?= Url::e($filters['anio']) ?></span><i class="bi bi-x"></i>
                        </a>
                    <?php endif; ?>
                    <?php if ($filters['solo_repetidas']): ?>
                        <a href="<?= Url::e($buildRemoveFilterUrl('solo_repetidas')) ?>" class="badge badge-cs-gold rounded-pill px-2 py-1 cs-chip-remove" title="Quitar filtro de repetidas">
                            <span>Repetidas</span><i class="bi bi-x"></i>
                        </a>
                    <?php endif; ?>
                    <a href="<?= Url::e(Url::to('/monedas')) ?>" class="small text-muted text-decoration-none ms-1">
                        <i class="bi bi-x-circle me-1"></i>Limpiar filtros
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Barra de resultados: conteo + Ordenar por + Mostrar 25/50/100 -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 px-1">
    <div class="small text-muted">
        <?php if ($totalRows > 0): ?>
            Mostrando <strong class="text-navy cs-tabular"><?= number_format($rangeStart, 0, ',', '.') ?>&ndash;<?= number_format($rangeEnd, 0, ',', '.') ?></strong>
            de <strong class="text-navy cs-tabular"><?= number_format($totalRows, 0, ',', '.') ?></strong> moneda<?= $totalRows === 1 ? '' : 's' ?>
        <?php else: ?>
            Mostrando <strong class="text-navy">0</strong> monedas
        <?php endif; ?>
    </div>

    <form method="GET" action="<?= Url::e(Url::to('/monedas')) ?>" class="d-flex flex-wrap align-items-center gap-2" data-auto-submit-form>
        <?php if (!Url::usePrettyUrls()): ?>
            <input type="hidden" name="route" value="/monedas">
        <?php endif; ?>
        <?php foreach ($activeFilters as $k => $v): ?>
            <input type="hidden" name="<?= Url::e($k) ?>" value="<?= Url::e($v) ?>">
        <?php endforeach; ?>

        <div class="d-inline-flex align-items-center gap-1">
            <label for="selectOrden" class="small text-muted text-nowrap mb-0">Ordenar:</label>
            <select id="selectOrden" name="orden" class="form-select form-select-sm" style="width: auto;" data-auto-submit>
                <?php foreach ($orderOptions as $ordKey => $ordLabel): ?>
                    <option value="<?= Url::e($ordKey) ?>" <?= $orden === $ordKey ? 'selected' : '' ?>><?= Url::e($ordLabel) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="d-inline-flex align-items-center gap-1">
            <label for="selectPerPage" class="small text-muted text-nowrap mb-0">Mostrar:</label>
            <select id="selectPerPage" name="per_page" class="form-select form-select-sm cs-tabular" style="width: auto;" data-auto-submit>
                <?php foreach ($allowedPerPage as $pp): ?>
                    <option value="<?= $pp ?>" <?= $perPage === $pp ? 'selected' : '' ?>><?= $pp ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </form>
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

    <!-- VISTA TABLA COMPACTA (Predeterminada) -->
    <div id="monedasTableView" class="cs-card overflow-hidden">
        <div class="table-responsive">
            <table class="table cs-table cs-table-compact align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-3" style="width: 58px;">Foto</th>
                        <th style="width: 120px;">Denominación</th>
                        <th>País</th>
                        <th class="text-center" style="width: 78px;">Año</th>
                        <th>Álbum</th>
                        <th class="text-center" style="width: 112px;">Cant. / Rep.</th>
                        <th>Descripción</th>
                        <th class="text-end pe-3" style="width: 118px;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($monedas as $m): ?>
                        <?php
                        $thumbUrl = MonedaController::imageUrl($m['imagen_anverso']);
                        $mId      = (int) $m['id'];
                        $mTitle   = $m['pais_nombre'] . ' — ' . $m['denominacion'] . ($m['anio'] !== null ? ' (' . $m['anio'] . ')' : '');
                        $repCount = (int) $m['repetidas'];
                        ?>
                        <tr>
                            <td class="ps-3">
                                <?php if ($thumbUrl !== null): ?>
                                    <img
                                        src="<?= Url::e($thumbUrl) ?>"
                                        alt="<?= Url::e($m['denominacion']) ?>"
                                        loading="lazy"
                                        class="coin-thumb-sm coin-thumb-clickable"
                                        data-lightbox-src="<?= Url::e($thumbUrl) ?>"
                                        data-lightbox-title="<?= Url::e($mTitle) ?>"
                                    >
                                <?php else: ?>
                                    <a href="<?= Url::e(Url::to('/monedas/ver/' . $mId)) ?>" class="coin-thumb-sm coin-thumb-placeholder d-inline-flex align-items-center justify-content-center text-decoration-none" title="Sin foto">
                                        <i class="bi bi-coin text-gold"></i>
                                    </a>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="<?= Url::e(Url::to('/monedas/ver/' . $mId)) ?>" class="badge badge-cs-gold text-decoration-none px-2 py-1 cs-tabular">
                                    <?= Url::e($m['denominacion']) ?>
                                </a>
                            </td>
                            <td>
                                <span class="d-inline-flex align-items-center gap-2">
                                    <?= Flag::html($m['pais_iso'] ?? null, (string) $m['pais_nombre'], 'sm') ?>
                                    <span class="fw-semibold text-navy small"><?= Url::e($m['pais_nombre']) ?></span>
                                    <?php if (!empty($m['pais_iso'])): ?>
                                        <span class="badge bg-light text-muted border font-monospace" style="font-size: 0.68rem;"><?= Url::e($m['pais_iso']) ?></span>
                                    <?php endif; ?>
                                </span>
                            </td>
                            <td class="text-center small fw-semibold text-navy cs-tabular">
                                <?= $m['anio'] !== null ? (int) $m['anio'] : '<span class="text-muted fw-normal">&mdash;</span>' ?>
                            </td>
                            <td class="small">
                                <?php if (!empty($m['album_nombre'])): ?>
                                    <a href="<?= Url::e(Url::to('/albumes/ver/' . (int) $m['album_id'])) ?>" class="badge rounded-pill bg-light border text-navy text-decoration-none fw-normal px-2 py-1">
                                        <i class="bi bi-journal-bookmark text-gold me-1"></i><?= Url::e($m['album_nombre']) ?>
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted" style="font-size: 0.78rem;">Sin álbum</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center cs-tabular">
                                <span class="fw-bold text-navy small"><?= number_format((int) $m['cantidad'], 0, ',', '.') ?></span>
                                <?php if ($repCount > 0): ?>
                                    <span class="badge rounded-pill badge-cs-gold ms-1" style="font-size: 0.68rem;" title="Repetidas disponibles">
                                        <?= number_format($repCount, 0, ',', '.') ?> rep.
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="small text-muted">
                                <div class="text-truncate" style="max-width: 240px;" title="<?= Url::e($m['descripcion'] ?? '') ?>">
                                    <?= !empty($m['descripcion']) ? Url::e($m['descripcion']) : '<span class="opacity-50">&mdash;</span>' ?>
                                </div>
                            </td>
                            <td class="text-end pe-3">
                                <div class="btn-group btn-group-sm" role="group">
                                    <a href="<?= Url::e(Url::to('/monedas/ver/' . $mId)) ?>" class="btn btn-cs-outline-navy py-1 px-2" title="Ver ficha"><i class="bi bi-eye"></i></a>
                                    <?php if (Auth::can('monedas.editar')): ?>
                                    <a href="<?= Url::e(Url::to('/monedas/editar/' . $mId)) ?>" class="btn btn-cs-outline-navy py-1 px-2" title="Editar"><i class="bi bi-pencil-square"></i></a>
                                    <?php endif; ?>
                                    <?php if (Auth::can('monedas.eliminar')): ?>
                                    <button
                                        type="button"
                                        class="btn btn-outline-danger py-1 px-2"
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

    <!-- VISTA GALERÍA COMPACTA (Secundaria) -->
    <div id="monedasGalleryView" class="row row-cols-2 row-cols-sm-3 row-cols-lg-4 row-cols-xl-5 g-3 d-none">
        <?php foreach ($monedas as $m): ?>
            <?php
            $thumbUrl = MonedaController::imageUrl($m['imagen_anverso']);
            $mId      = (int) $m['id'];
            $mTitle   = $m['pais_nombre'] . ' — ' . $m['denominacion'] . ($m['anio'] !== null ? ' (' . $m['anio'] . ')' : '');
            $repCount = (int) $m['repetidas'];
            ?>
            <div class="col">
                <div class="cs-card cs-card-hover h-100 d-flex flex-column overflow-hidden">
                    <div class="coin-gallery-media coin-gallery-media-compact d-flex align-items-center justify-content-center p-2">
                        <?php if ($thumbUrl !== null): ?>
                            <img
                                src="<?= Url::e($thumbUrl) ?>"
                                alt="<?= Url::e($m['denominacion']) ?>"
                                loading="lazy"
                                class="coin-thumb-clickable"
                                data-lightbox-src="<?= Url::e($thumbUrl) ?>"
                                data-lightbox-title="<?= Url::e($mTitle) ?>"
                            >
                        <?php else: ?>
                            <a href="<?= Url::e(Url::to('/monedas/ver/' . $mId)) ?>" class="text-decoration-none text-center text-muted">
                                <i class="bi bi-coin fs-1 text-gold opacity-50 d-block"></i>
                            </a>
                        <?php endif; ?>

                        <span class="badge badge-cs-gold position-absolute top-0 start-0 m-2 px-2 py-1 cs-tabular" style="font-size: 0.72rem;">
                            <?= Url::e($m['denominacion']) ?>
                        </span>

                        <?php if ($m['anio'] !== null): ?>
                            <span class="badge badge-cs-navy position-absolute top-0 end-0 m-2 px-2 py-1 cs-tabular" style="font-size: 0.7rem;">
                                <?= (int) $m['anio'] ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <div class="card-body p-2 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                            <a href="<?= Url::e(Url::to('/monedas/ver/' . $mId)) ?>" class="d-inline-flex align-items-center gap-2 fw-bold text-navy text-decoration-none small text-truncate min-w-0" title="<?= Url::e($m['pais_nombre']) ?>">
                                <?= Flag::html($m['pais_iso'] ?? null, (string) $m['pais_nombre'], 'md') ?>
                                <span class="text-truncate"><?= Url::e($m['pais_nombre']) ?></span>
                            </a>
                            <?php if (!empty($m['pais_iso'])): ?>
                                <span class="text-muted font-monospace flex-shrink-0" style="font-size: 0.68rem;"><?= Url::e($m['pais_iso']) ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="mb-2 text-truncate">
                            <?php if (!empty($m['album_nombre'])): ?>
                                <a href="<?= Url::e(Url::to('/albumes/ver/' . (int) $m['album_id'])) ?>" class="text-decoration-none text-muted" style="font-size: 0.72rem;">
                                    <i class="bi bi-journal-bookmark text-gold me-1"></i><?= Url::e($m['album_nombre']) ?>
                                </a>
                            <?php else: ?>
                                <span class="text-muted" style="font-size: 0.72rem;">Sin álbum</span>
                            <?php endif; ?>
                        </div>

                        <div class="d-flex justify-content-between align-items-center pt-2 mt-auto border-top">
                            <div class="cs-tabular" style="font-size: 0.75rem;">
                                <strong class="text-navy"><?= number_format((int) $m['cantidad'], 0, ',', '.') ?></strong>
                                <?php if ($repCount > 0): ?>
                                    <span class="badge rounded-pill badge-cs-gold ms-1" style="font-size: 0.65rem;"><?= $repCount ?> rep.</span>
                                <?php endif; ?>
                            </div>
                            <div class="btn-group btn-group-sm" role="group">
                                <a href="<?= Url::e(Url::to('/monedas/ver/' . $mId)) ?>" class="btn btn-cs-outline-navy py-0 px-1" title="Ver ficha"><i class="bi bi-eye"></i></a>
                                <?php if (Auth::can('monedas.editar')): ?>
                                <a href="<?= Url::e(Url::to('/monedas/editar/' . $mId)) ?>" class="btn btn-cs-outline-navy py-0 px-1" title="Editar"><i class="bi bi-pencil-square"></i></a>
                                <?php endif; ?>
                                <?php if (Auth::can('monedas.eliminar')): ?>
                                <button
                                    type="button"
                                    class="btn btn-outline-danger py-0 px-1"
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

    <!-- Paginación inteligente con ventana deslizante + "Ir a pág." -->
    <?php if ($totalPages > 1): ?>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-3 px-1">
            <div class="small text-muted cs-tabular">
                Página <strong class="text-navy"><?= number_format($page, 0, ',', '.') ?></strong> de <strong class="text-navy"><?= number_format($totalPages, 0, ',', '.') ?></strong>
            </div>

            <nav aria-label="Paginación de inventario">
                <ul class="pagination pagination-sm mb-0 cs-tabular">
                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= Url::e($buildPageUrl(max(1, $page - 1))) ?>">&laquo; Anterior</a>
                    </li>
                    <?php foreach ($pageItems as $item): ?>
                        <?php if ($item === '...'): ?>
                            <li class="page-item disabled"><span class="page-link">&hellip;</span></li>
                        <?php else: ?>
                            <li class="page-item <?= $item === $page ? 'active' : '' ?>">
                                <a class="page-link" href="<?= Url::e($buildPageUrl((int) $item)) ?>"><?= number_format((int) $item, 0, ',', '.') ?></a>
                            </li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= Url::e($buildPageUrl(min($totalPages, $page + 1))) ?>">Siguiente &raquo;</a>
                    </li>
                </ul>
            </nav>

            <?php if ($totalPages > 5): ?>
                <form method="GET" action="<?= Url::e(Url::to('/monedas')) ?>" class="d-inline-flex align-items-center gap-1">
                    <?php if (!Url::usePrettyUrls()): ?>
                        <input type="hidden" name="route" value="/monedas">
                    <?php endif; ?>
                    <?php foreach ($queryParams as $k => $v): ?>
                        <input type="hidden" name="<?= Url::e($k) ?>" value="<?= Url::e($v) ?>">
                    <?php endforeach; ?>
                    <label for="jumpPageInput" class="small text-muted text-nowrap mb-0">Ir a pág.</label>
                    <input
                        type="number"
                        id="jumpPageInput"
                        name="page"
                        class="form-control form-control-sm cs-tabular text-center"
                        style="width: 72px;"
                        min="1"
                        max="<?= $totalPages ?>"
                        value="<?= $page ?>"
                        aria-label="Ir a página"
                    >
                    <button type="submit" class="btn btn-sm btn-cs-outline-navy px-2">Ir</button>
                </form>
            <?php endif; ?>
        </div>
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
