<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Url;

$canManage = Auth::can('catalogos.gestionar');
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h2 fw-bold mb-1" style="color: var(--cs-navy);">Álbumes de la Colección</h1>
        <p class="text-muted small mb-0">Organiza tus monedas por país, época, región, conmemorativas o cualquier criterio personal.</p>
    </div>
    <?php if ($canManage): ?>
    <button type="button" class="btn btn-cs-gold d-inline-flex align-items-center gap-2 px-3" data-bs-toggle="modal" data-bs-target="#albumModal" data-album-mode="create">
        <i class="bi bi-plus-lg"></i><span>Nuevo Álbum</span>
    </button>
    <?php endif; ?>
</div>

<!-- Buscador y filtro -->
<div class="cs-card p-3 px-4 mb-4">
    <div class="row g-2 align-items-center">
        <div class="col-12 col-md-5">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                <input type="search" id="searchAlbumes" class="form-control border-start-0" placeholder="Buscar álbum por nombre, característica o descripción..." data-album-search>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-md-4 col-lg-3">
            <select id="filterCaracteristicaAlbum" class="form-select form-select-sm" data-album-carac-filter>
                <option value="">Todas las características</option>
                <?php foreach ($caracteristicas as $car): ?>
                    <option value="<?= Url::e(mb_strtolower($car)) ?>"><?= Url::e($car) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12 col-sm-6 col-md-3 col-lg-4 text-sm-end">
            <span class="text-muted small">
                Mostrando <strong id="albumesCount"><?= count($albumes) ?></strong> de <?= count($albumes) ?> álbum(es)
            </span>
        </div>
    </div>
</div>

<!-- Tarjetas con estética de lomo de álbum físico -->
<?php if ($albumes === []): ?>
    <div class="cs-card p-5 text-center text-muted">
        <i class="bi bi-journal-bookmark fs-1 d-block mb-2 opacity-25"></i>
        <p class="mb-3">Aún no has creado ningún álbum para tu colección.</p>
        <?php if ($canManage): ?>
            <button type="button" class="btn btn-cs-gold btn-sm px-3" data-bs-toggle="modal" data-bs-target="#albumModal" data-album-mode="create">
                <i class="bi bi-plus-lg me-1"></i>Crear mi primer álbum
            </button>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="row g-3 g-lg-4" id="albumesGrid">
        <?php foreach ($albumes as $alb): ?>
            <?php
            $registros  = (int) $alb['total_registros'];
            $piezas     = (int) $alb['total_piezas'];
            $repetidas  = (int) $alb['total_repetidas'];
            $filterText = mb_strtolower($alb['nombre'] . ' ' . $alb['caracteristica'] . ' ' . ($alb['descripcion'] ?? ''));
            ?>
            <div class="col-12 col-md-6 col-xl-4" data-album-card data-filter-text="<?= Url::e($filterText) ?>" data-filter-carac="<?= Url::e(mb_strtolower($alb['caracteristica'])) ?>">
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

                        <h2 class="h5 fw-bold cs-serif mb-2" style="color: var(--cs-navy);"><?= Url::e($alb['nombre']) ?></h2>

                        <p class="text-muted small mb-4 flex-grow-1">
                            <?= !empty($alb['descripcion']) ? Url::e($alb['descripcion']) : '<span class="fst-italic opacity-75">Sin descripción adicional.</span>' ?>
                        </p>

                        <div class="row g-2 text-center mb-3">
                            <div class="col-4">
                                <div class="p-2 rounded-3" style="background: var(--cs-navy-tint);">
                                    <div class="fw-bold" style="color: var(--cs-navy);"><?= number_format($registros, 0, ',', '.') ?></div>
                                    <div class="text-muted" style="font-size: 0.7rem;">Registros</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="p-2 rounded-3" style="background: var(--cs-navy-tint);">
                                    <div class="fw-bold" style="color: var(--cs-navy);"><?= number_format($piezas, 0, ',', '.') ?></div>
                                    <div class="text-muted" style="font-size: 0.7rem;">Piezas</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="p-2 rounded-3" style="background: var(--cs-gold-tint);">
                                    <div class="fw-bold" style="color: var(--cs-gold-dark);"><?= number_format($repetidas, 0, ',', '.') ?></div>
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

    <div class="cs-card p-4 text-center text-muted d-none mt-3" id="albumesEmptySearch">
        <i class="bi bi-search me-1"></i>No se encontraron álbumes con los filtros aplicados.
    </div>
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
                    <h2 class="modal-title h5 fw-bold" id="albumModalLabel">Nuevo Álbum</h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-4">
                    <div data-form-alert></div>
                    <div class="mb-3">
                        <label for="albumNombre" class="form-label small fw-semibold">Nombre del álbum <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="albumNombre" name="nombre" maxlength="120" placeholder="Ej. Álbum América Latina..." required>
                    </div>
                    <div class="mb-3">
                        <label for="albumCaracteristica" class="form-label small fw-semibold">Característica / Criterio <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="albumCaracteristica" name="caracteristica" list="caracteristicasSugeridas" maxlength="120" placeholder="Ej. Por País, Por Año / Época..." required>
                        <datalist id="caracteristicasSugeridas">
                            <?php foreach ($sugerencias as $sug): ?><option value="<?= Url::e($sug) ?>"></option><?php endforeach; ?>
                        </datalist>
                        <div class="form-text">Elige una sugerencia o escribe tu propia categoría.</div>
                    </div>
                    <div class="mb-0">
                        <label for="albumDescripcion" class="form-label small fw-semibold">Descripción <span class="text-muted fw-normal">(opcional)</span></label>
                        <textarea class="form-control" id="albumDescripcion" name="descripcion" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-cs-navy btn-sm px-3"><i class="bi bi-check-lg me-1"></i>Guardar</button>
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
                    <h2 class="modal-title h6 fw-bold" id="deleteAlbumModalLabel"><i class="bi bi-exclamation-triangle me-1 text-warning"></i>Eliminar Álbum</h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="mb-2">¿Estás seguro de que deseas eliminar el álbum <strong id="deleteAlbumNombre"></strong>?</p>
                    <div id="deleteAlbumWarning" class="alert alert-warning small d-none mb-0" role="alert"></div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger btn-sm px-3" id="deleteAlbumSubmitBtn"><i class="bi bi-trash me-1"></i>Eliminar</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
