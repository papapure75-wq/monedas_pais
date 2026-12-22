<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Url;

$canManage        = Auth::can('catalogos.gestionar');
$hasActiveFilters = $activeFilters !== [];

$total      = (int) $paginacion['total'];
$page       = (int) $paginacion['page'];
$totalPages = (int) $paginacion['total_pages'];
$from       = (int) $paginacion['from'];
$to         = (int) $paginacion['to'];

$buildPageUrl = static function (int $targetPage) use ($activeFilters): string {
    $query = array_merge($activeFilters, ['page' => $targetPage]);
    return Url::to('/albumes?' . http_build_query($query));
};

// Ventana deslizante inteligente: 1 ... p-1 [p] p+1 ... totalPages
$pageItems = [];
if ($totalPages > 1) {
    $windowStart = max(2, $page - 1);
    $windowEnd   = min($totalPages - 1, $page + 1);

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
    $pageItems[] = $totalPages;
}
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h2 fw-bold mb-1 text-navy">Álbumes de la Colección</h1>
        <p class="text-muted small mb-0">Organiza tus monedas por país, época, región, conmemorativas o cualquier criterio personal.</p>
    </div>
    <?php if ($canManage): ?>
    <button type="button" class="btn btn-cs-gold d-inline-flex align-items-center gap-2 px-3" data-bs-toggle="modal" data-bs-target="#albumModal" data-album-mode="create">
        <i class="bi bi-plus-lg"></i><span>Nuevo Álbum</span>
    </button>
    <?php endif; ?>
</div>

<!-- Buscador y filtro conectados al servidor (GET) -->
<div class="cs-filter-card mb-3">
    <form method="GET" action="<?= Url::e(Url::to('/albumes')) ?>" class="row g-2 align-items-end">
        <?php if (!Url::usePrettyUrls()): ?>
            <input type="hidden" name="route" value="/albumes">
        <?php endif; ?>

        <div class="col-12 col-md-5 col-lg-5">
            <label for="searchAlbumes" class="form-label small fw-semibold text-navy mb-1">Buscar álbum</label>
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                <input
                    type="search"
                    id="searchAlbumes"
                    name="q"
                    class="form-control border-start-0"
                    value="<?= Url::e($filtros['q']) ?>"
                    placeholder="Buscar álbum por nombre, característica o descripción..."
                >
            </div>
        </div>

        <div class="col-12 col-sm-6 col-md-4 col-lg-4">
            <label for="filterCaracteristicaAlbum" class="form-label small fw-semibold text-navy mb-1">Característica</label>
            <select id="filterCaracteristicaAlbum" name="caracteristica" class="form-select" onchange="this.form.submit()">
                <option value="">Todas las características</option>
                <?php foreach ($caracteristicas as $car): ?>
                    <option value="<?= Url::e($car) ?>" <?= $filtros['caracteristica'] === $car ? 'selected' : '' ?>>
                        <?= Url::e($car) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-12 col-sm-6 col-md-3 col-lg-3 d-flex align-items-center gap-2">
            <button type="submit" class="btn btn-cs-navy btn-filter-submit flex-grow-1">
                <i class="bi bi-search me-1"></i>Buscar
            </button>
            <?php if ($hasActiveFilters): ?>
                <a href="<?= Url::e(Url::to('/albumes')) ?>" class="btn btn-cs-outline-navy btn-filter-submit d-inline-flex align-items-center px-3" title="Limpiar filtros">
                    Limpiar
                </a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Resumen real de resultados -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 px-1">
    <div class="small text-muted cs-tabular">
        <?php if ($total > 0): ?>
            Mostrando <strong class="text-navy"><?= number_format($from, 0, ',', '.') ?>&ndash;<?= number_format($to, 0, ',', '.') ?></strong>
            de <strong class="text-navy"><?= number_format($total, 0, ',', '.') ?></strong> álbum<?= $total === 1 ? '' : 'es' ?>
            &middot; Página <strong class="text-navy"><?= number_format($page, 0, ',', '.') ?></strong> de <strong class="text-navy"><?= number_format($totalPages, 0, ',', '.') ?></strong>
        <?php else: ?>
            Mostrando <strong class="text-navy">0</strong> álbumes
        <?php endif; ?>
    </div>
</div>

<!-- Grilla fija 3x3 (9 tarjetas por página en escritorio) -->
<?php if ($albumes === []): ?>
    <div class="cs-card p-5 text-center text-muted">
        <i class="bi bi-journal-bookmark fs-1 text-gold d-block mb-2 opacity-50"></i>
        <?php if ($hasActiveFilters): ?>
            <p class="mb-3">No se encontraron álbumes que coincidan con tu búsqueda.</p>
            <a href="<?= Url::e(Url::to('/albumes')) ?>" class="btn btn-cs-outline-navy btn-sm px-3">Ver todos los álbumes</a>
        <?php else: ?>
            <p class="mb-3">Aún no has creado ningún álbum para tu colección.</p>
            <?php if ($canManage): ?>
                <button type="button" class="btn btn-cs-gold btn-sm px-3" data-bs-toggle="modal" data-bs-target="#albumModal" data-album-mode="create">
                    <i class="bi bi-plus-lg me-1"></i>Crear mi primer álbum
                </button>
            <?php endif; ?>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4" id="albumesGrid">
        <?php foreach ($albumes as $alb): ?>
            <?php
            $registros = (int) $alb['total_registros'];
            $piezas    = (int) $alb['total_piezas'];
            $repetidas = (int) $alb['total_repetidas'];
            ?>
            <div class="col">
                <div class="cs-card cs-card-hover cs-album-card h-100 d-flex flex-column">
                    <div class="card-body p-4 d-flex flex-column flex-grow-1">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <span class="badge rounded-pill badge-cs-gold">
                                <i class="bi bi-bookmark-star me-1"></i><?= Url::e($alb['caracteristica']) ?>
                            </span>
                            <?php if ($canManage): ?>
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-light border-0 text-primary" data-bs-toggle="modal" data-bs-target="#albumModal" data-album-mode="edit" data-id="<?= (int) $alb['id'] ?>" data-nombre="<?= Url::e($alb['nombre']) ?>" data-caracteristica="<?= Url::e($alb['caracteristica']) ?>" data-descripcion="<?= Url::e($alb['descripcion'] ?? '') ?>" title="Editar álbum"><i class="bi bi-pencil-square"></i></button>
                                <button type="button" class="btn btn-light border-0 text-danger" data-bs-toggle="modal" data-bs-target="#deleteAlbumModal" data-id="<?= (int) $alb['id'] ?>" data-nombre="<?= Url::e($alb['nombre']) ?>" data-registros="<?= $registros ?>" title="Eliminar álbum"><i class="bi bi-trash"></i></button>
                            </div>
                            <?php endif; ?>
                        </div>

                        <h2 class="h5 fw-semibold mb-2 text-navy"><?= Url::e($alb['nombre']) ?></h2>

                        <p class="text-muted small mb-4 flex-grow-1">
                            <?= !empty($alb['descripcion']) ? Url::e($alb['descripcion']) : '<span class="fst-italic opacity-75">Sin descripción adicional.</span>' ?>
                        </p>

                        <div class="row g-2 text-center mb-3 cs-tabular">
                            <div class="col-4">
                                <div class="p-2 rounded-3" style="background: var(--cs-navy-tint);">
                                    <div class="fw-bold text-navy"><?= number_format($registros, 0, ',', '.') ?></div>
                                    <div class="text-muted" style="font-size: 0.7rem;">Registros</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="p-2 rounded-3" style="background: var(--cs-navy-tint);">
                                    <div class="fw-bold text-navy"><?= number_format($piezas, 0, ',', '.') ?></div>
                                    <div class="text-muted" style="font-size: 0.7rem;">Piezas</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="p-2 rounded-3" style="background: var(--cs-gold-tint);">
                                    <div class="fw-bold text-gold"><?= number_format($repetidas, 0, ',', '.') ?></div>
                                    <div class="text-muted" style="font-size: 0.7rem;">Repetidas</div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex gap-2">
                            <a href="<?= Url::e(Url::to('/albumes/ver/' . (int) $alb['id'])) ?>" class="btn btn-cs-navy btn-sm flex-grow-1">
                                <i class="bi bi-collection me-1"></i>Ver monedas
                            </a>
                            <?php if (Auth::can('monedas.crear')): ?>
                            <a href="<?= Url::e(Url::to('/monedas/crear?album_id=' . (int) $alb['id'])) ?>" class="btn btn-cs-outline-navy btn-sm" title="Agregar moneda a este álbum">
                                <i class="bi bi-plus-lg"></i>
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Paginación escalable con ventana deslizante y salto directo "Ir a pág." -->
    <?php if ($totalPages > 1): ?>
        <div class="cs-card mt-4 py-3 px-3 px-md-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="small text-muted cs-tabular">
                Página <strong class="text-navy"><?= number_format($page, 0, ',', '.') ?></strong> de <strong class="text-navy"><?= number_format($totalPages, 0, ',', '.') ?></strong>
            </div>

            <nav aria-label="Paginación de álbumes">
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

            <form method="GET" action="<?= Url::e(Url::to('/albumes')) ?>" class="d-inline-flex align-items-center gap-1">
                <?php if (!Url::usePrettyUrls()): ?>
                    <input type="hidden" name="route" value="/albumes">
                <?php endif; ?>
                <?php foreach ($activeFilters as $k => $v): ?>
                    <input type="hidden" name="<?= Url::e($k) ?>" value="<?= Url::e($v) ?>">
                <?php endforeach; ?>
                <label for="jumpAlbumPage" class="small text-muted text-nowrap mb-0">Ir a pág.</label>
                <input
                    type="number"
                    id="jumpAlbumPage"
                    name="page"
                    class="form-control form-control-sm cs-tabular text-center"
                    style="width: 72px;"
                    min="1"
                    max="<?= $totalPages ?>"
                    value="<?= $page ?>"
                    aria-label="Ir a página de álbumes"
                >
                <button type="submit" class="btn btn-sm btn-cs-outline-navy px-2">Ir</button>
            </form>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php if ($canManage): ?>
<!-- Modal Crear / Editar Álbum -->
<div class="modal fade" id="albumModal" tabindex="-1" aria-labelledby="albumModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow">
            <form method="POST" action="<?= Url::e(Url::to('/albumes/crear')) ?>" data-create-url="<?= Url::e(Url::to('/albumes/crear')) ?>" data-edit-url="<?= Url::e(Url::to('/albumes/editar')) ?>" data-validate-form="album" novalidate>
                <?= Auth::csrfField() ?>
                <input type="hidden" name="id" id="albumId" value="">
                <div class="modal-header modal-header-navy">
                    <h2 class="modal-title h6 fw-bold" id="albumModalLabel">Nuevo Álbum</h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-4">
                    <div data-form-alert></div>
                    <div class="mb-3">
                        <label for="albumNombre" class="form-label small fw-semibold text-navy">Nombre del álbum <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="albumNombre" name="nombre" maxlength="120" placeholder="Ej. Álbum América Latina..." required>
                    </div>
                    <div class="mb-3">
                        <label for="albumCaracteristica" class="form-label small fw-semibold text-navy">Característica / Criterio <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="albumCaracteristica" name="caracteristica" list="caracteristicasSugeridas" maxlength="120" placeholder="Ej. Por País, Por Año / Época..." required>
                        <datalist id="caracteristicasSugeridas">
                            <?php foreach ($sugerencias as $sug): ?><option value="<?= Url::e($sug) ?>"></option><?php endforeach; ?>
                        </datalist>
                        <div class="form-text">Elige una sugerencia o escribe tu propia categoría.</div>
                    </div>
                    <div class="mb-0">
                        <label for="albumDescripcion" class="form-label small fw-semibold text-navy">Descripción <span class="text-muted fw-normal">(opcional)</span></label>
                        <textarea class="form-control" id="albumDescripcion" name="descripcion" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-sm btn-cs-outline-navy" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-sm btn-cs-gold px-3"><i class="bi bi-check-lg me-1"></i>Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Eliminar Álbum -->
<div class="modal fade" id="deleteAlbumModal" tabindex="-1" aria-labelledby="deleteAlbumModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow">
            <form method="POST" action="<?= Url::e(Url::to('/albumes/eliminar')) ?>">
                <?= Auth::csrfField() ?>
                <input type="hidden" name="id" id="deleteAlbumId" value="">
                <div class="modal-header modal-header-navy">
                    <h2 class="modal-title h6 fw-bold" id="deleteAlbumModalLabel"><i class="bi bi-exclamation-triangle me-1 text-gold"></i>Eliminar Álbum</h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="mb-2">¿Estás seguro de que deseas eliminar el álbum <strong id="deleteAlbumNombre" class="text-navy"></strong>?</p>
                    <div id="deleteAlbumWarning" class="alert alert-warning small d-none mb-0" role="alert"></div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-sm btn-cs-outline-navy" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-sm btn-danger px-3" id="deleteAlbumSubmitBtn"><i class="bi bi-trash me-1"></i>Eliminar</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
