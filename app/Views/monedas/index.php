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
        <p class="text-muted mb-0">Explora, busca y organiza todas las monedas de tu colección personal.</p>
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
                <label for="filterQ" class="form-label small fw-semibold mb-1">Buscar en toda la colección</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="search" id="filterQ" name="q" class="form-control border-start-0" value="<?= Url::e($filters['q']) ?>" placeholder="País, denominación, año, álbum o descripción (ej. página 4)...">
                </div>
            </div>

            <div class="col-12 col-sm-6 col-lg-3">
                <label for="filterPais" class="form-label small fw-semibold mb-1">País</label>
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
                <label for="filterAlbum" class="form-label small fw-semibold mb-1">Álbum</label>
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
                <label for="filterAnio" class="form-label small fw-semibold mb-1">Año</label>
                <input type="number" id="filterAnio" name="anio" class="form-control" value="<?= Url::e($filters['anio']) ?>" placeholder="Ej. 1998">
            </div>

            <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-3 pt-1">
                <div class="form-check form-switch m-0">
                    <input class="form-check-input" type="checkbox" role="switch" id="filterRepetidas" name="solo_repetidas" value="1" <?= $filters['solo_repetidas'] ? 'checked' : '' ?>>
                    <label class="form-check-label small fw-semibold text-dark" for="filterRepetidas">Solo con repetidas disponibles</label>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <?php if ($hasActiveFilters): ?>
                        <a href="<?= Url::e(Url::to('/monedas')) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-x-circle me-1"></i>Limpiar</a>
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
            Mostrando <strong><?= count($monedas) ?></strong> de <strong><?= number_format($totalRows, 0, ',', '.') ?></strong> registro(s)
            <?php if ($hasActiveFilters): ?><span class="badge text-bg-light border ms-1">Filtros activos</span><?php endif; ?>
        </span>
        <span class="small text-muted">Página <strong><?= $page ?></strong> de <strong><?= $totalPages ?></strong></span>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-4" style="width: 68px;">Foto</th>
                    <th>País</th>
                    <th>Denominación</th>
                    <th class="text-center" style="width: 85px;">Año</th>
                    <th>Álbum</th>
                    <th class="text-center" style="width: 110px;">Cant. / Rep.</th>
                    <th>Descripción</th>
                    <th class="text-end pe-4" style="width: 140px;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($monedas === []): ?>
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <i class="bi bi-coin fs-1 d-block mb-2 opacity-50"></i>
                            <?= $hasActiveFilters ? 'No se encontraron monedas con los filtros seleccionados.' : 'Aún no has agregado monedas a tu colección.' ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($monedas as $m): ?>
                        <?php
                        $thumbUrl = MonedaController::imageUrl($m['imagen_anverso']);
                        $mId      = (int) $m['id'];
                        ?>
                        <tr>
                            <td class="ps-4">
                                <a href="<?= Url::e(Url::to('/monedas/ver/' . $mId)) ?>" class="d-inline-block text-decoration-none">
                                    <?php if ($thumbUrl !== null): ?>
                                        <img src="<?= Url::e($thumbUrl) ?>" alt="<?= Url::e($m['denominacion']) ?>" class="coin-thumb rounded-3 border">
                                    <?php else: ?>
                                        <div class="coin-thumb-placeholder rounded-3 border d-flex align-items-center justify-content-center">
                                            <i class="bi bi-coin text-muted fs-5"></i>
                                        </div>
                                    <?php endif; ?>
                                </a>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark small"><?= Url::e($m['pais_nombre']) ?></div>
                                <?php if (!empty($m['pais_iso'])): ?>
                                    <span class="text-muted font-monospace" style="font-size: 0.72rem;"><?= Url::e($m['pais_iso']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="fw-semibold text-dark">
                                <a href="<?= Url::e(Url::to('/monedas/ver/' . $mId)) ?>" class="text-decoration-none text-dark">
                                    <?= Url::e($m['denominacion']) ?>
                                </a>
                            </td>
                            <td class="text-center small"><?= $m['anio'] !== null ? (int) $m['anio'] : '<span class="text-muted">&mdash;</span>' ?></td>
                            <td class="small">
                                <?php if (!empty($m['album_nombre'])): ?>
                                    <a href="<?= Url::e(Url::to('/albumes/ver/' . (int) $m['album_id'])) ?>" class="badge text-bg-light border text-dark text-decoration-none">
                                        <i class="bi bi-journal-bookmark me-1 text-warning"></i><?= Url::e($m['album_nombre']) ?>
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">Sin álbum</span>
                                <?php endif; ?>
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
                            <td class="small text-muted">
                                <div class="text-truncate" style="max-width: 240px;" title="<?= Url::e($m['descripcion'] ?? '') ?>">
                                    <?= !empty($m['descripcion']) ? Url::e($m['descripcion']) : '&mdash;' ?>
                                </div>
                            </td>
                            <td class="text-end pe-4">
                                <div class="btn-group btn-group-sm" role="group">
                                    <a href="<?= Url::e(Url::to('/monedas/ver/' . $mId)) ?>" class="btn btn-outline-secondary" title="Ver ficha"><i class="bi bi-eye"></i></a>
                                    <?php if (Auth::can('monedas.editar')): ?>
                                    <a href="<?= Url::e(Url::to('/monedas/editar/' . $mId)) ?>" class="btn btn-outline-primary" title="Editar"><i class="bi bi-pencil-square"></i></a>
                                    <?php endif; ?>
                                    <?php if (Auth::can('monedas.eliminar')): ?>
                                    <button
                                        type="button"
                                        class="btn btn-outline-danger"
                                        data-bs-toggle="modal"
                                        data-bs-target="#deleteMonedaModal"
                                        data-action-url="<?= Url::e(Url::to('/monedas/eliminar/' . $mId)) ?>"
                                        data-titulo="<?= Url::e($m['pais_nombre'] . ' — ' . $m['denominacion'] . ($m['anio'] !== null ? ' (' . $m['anio'] . ')' : '')) ?>"
                                        title="Eliminar"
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
                    <p class="mb-2">¿Estás seguro de que deseas eliminar permanentemente <strong id="deleteMonedaTitulo"></strong>?</p>
                    <p class="text-muted small mb-0">También se eliminarán sus fotografías almacenadas en el servidor.</p>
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
