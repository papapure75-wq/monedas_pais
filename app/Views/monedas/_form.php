<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Url;

$isEdit            = ($formMode ?? 'create') === 'edit';
$currentAnversoUrl = $currentAnversoUrl ?? null;
$currentReversoUrl = $currentReversoUrl ?? null;
?>

<?php if ($errors !== []): ?>
    <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
        <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>Revisa los siguientes errores:</div>
        <ul class="mb-0 ps-3 small">
            <?php foreach ($errors as $error): ?>
                <li><?= Url::e($error) ?></li>
            <?php endforeach; ?>
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
    </div>
<?php endif; ?>

<form method="POST" action="<?= Url::e($formAction) ?>" enctype="multipart/form-data" data-validate-form="moneda" novalidate>
    <?= Auth::csrfField() ?>
    <div data-form-alert></div>

    <!-- Datos de la Moneda -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white border-bottom py-3 px-4">
            <h2 class="h6 fw-bold mb-0 text-dark"><i class="bi bi-coin me-2 text-warning"></i>Datos de la Moneda</h2>
        </div>
        <div class="card-body p-4">
            <div class="row g-3">
                <!-- País con buscador integrado en JS -->
                <div class="col-12 col-md-6">
                    <label for="pais_id" class="form-label small fw-semibold">País <span class="text-danger">*</span></label>
                    <div class="input-group input-group-sm mb-1">
                        <span class="input-group-text bg-light"><i class="bi bi-search text-muted"></i></span>
                        <input type="search" class="form-control" placeholder="Escribe para buscar entre los <?= count($paises) ?> países..." data-select-search="pais_id">
                    </div>
                    <select class="form-select" id="pais_id" name="pais_id" required>
                        <option value="">&mdash; Selecciona un país &mdash;</option>
                        <?php foreach ($paises as $p): ?>
                            <option
                                value="<?= (int) $p['id'] ?>"
                                data-moneda="<?= Url::e($p['moneda_oficial'] ?? '') ?>"
                                data-codigo-moneda="<?= Url::e($p['codigo_moneda'] ?? '') ?>"
                                <?= (int) $formData['pais_id'] === (int) $p['id'] ? 'selected' : '' ?>
                            >
                                <?= Url::e($p['nombre']) ?><?= !empty($p['codigo_iso']) ? ' (' . Url::e($p['codigo_iso']) . ')' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Álbum -->
                <div class="col-12 col-md-6">
                    <label for="album_id" class="form-label small fw-semibold">Álbum <span class="text-muted fw-normal">(opcional)</span></label>
                    <select class="form-select mt-md-4" id="album_id" name="album_id">
                        <option value="">Sin álbum asignado</option>
                        <?php foreach ($albumes as $a): ?>
                            <option value="<?= (int) $a['id'] ?>" <?= (string) $formData['album_id'] === (string) $a['id'] ? 'selected' : '' ?>>
                                <?= Url::e($a['nombre']) ?> &mdash; <?= Url::e($a['caracteristica']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Denominación -->
                <div class="col-12 col-md-6">
                    <label for="denominacion" class="form-label small fw-semibold">Denominación <span class="text-danger">*</span></label>
                    <input
                        type="text"
                        class="form-control"
                        id="denominacion"
                        name="denominacion"
                        maxlength="100"
                        value="<?= Url::e($formData['denominacion']) ?>"
                        data-autofilled="<?= $formData['denominacion'] === '' ? 'true' : 'false' ?>"
                        placeholder="Ej. 5 Bolívares, 2 Euro francés, 25 Centavos"
                        required
                    >
                    <div id="monedaPaisHint" class="form-text d-none d-flex align-items-center justify-content-between gap-2 mt-1">
                        <span id="monedaPaisHintText"></span>
                        <button type="button" id="btnAplicarMonedaPais" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold">
                            <i class="bi bi-arrow-counterclockwise me-1"></i>Aplicar
                        </button>
                    </div>
                </div>

                <!-- Año -->
                <div class="col-12 col-sm-4 col-md-2">
                    <label for="anio" class="form-label small fw-semibold">Año</label>
                    <input type="number" class="form-control" id="anio" name="anio" min="-3000" max="2100" step="1" value="<?= Url::e((string) $formData['anio']) ?>" placeholder="Ej. 1998">
                </div>

                <!-- Cantidad Total -->
                <div class="col-6 col-sm-4 col-md-2">
                    <label for="cantidad" class="form-label small fw-semibold">Cantidad Total <span class="text-danger">*</span></label>
                    <input type="number" class="form-control" id="cantidad" name="cantidad" min="1" step="1" value="<?= Url::e((string) $formData['cantidad']) ?>" required>
                </div>

                <!-- Repetidas -->
                <div class="col-6 col-sm-4 col-md-2">
                    <label for="repetidas" class="form-label small fw-semibold">Repetidas <span class="text-danger">*</span></label>
                    <input type="number" class="form-control" id="repetidas" name="repetidas" min="0" step="1" value="<?= Url::e((string) $formData['repetidas']) ?>" required>
                </div>

                <!-- Descripción -->
                <div class="col-12">
                    <label for="descripcion" class="form-label small fw-semibold">Descripción y ubicación en el álbum</label>
                    <textarea
                        class="form-control"
                        id="descripcion"
                        name="descripcion"
                        rows="4"
                        placeholder="Ej: Página 4, columna 3 del álbum. Me la regaló mi papá en 2024."
                    ><?= Url::e($formData['descripcion']) ?></textarea>
                </div>
            </div>
        </div>
    </div>

    <!-- Fotografías -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white border-bottom py-3 px-4">
            <h2 class="h6 fw-bold mb-0 text-dark"><i class="bi bi-images me-2 text-primary"></i>Fotografías (Anverso y Reverso)</h2>
        </div>
        <div class="card-body p-4">
            <div class="row g-4">
                <div class="col-12 col-md-6">
                    <label for="imagen_anverso" class="form-label small fw-semibold">Anverso <span class="text-muted fw-normal">(JPG, PNG, WEBP &middot; máx. 3 MB)</span></label>
                    <input type="file" class="form-control mb-2" id="imagen_anverso" name="imagen_anverso" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-image-preview="previewAnverso">
                    <div class="coin-preview-box rounded-3 border bg-light d-flex align-items-center justify-content-center p-2">
                        <img id="previewAnverso" src="<?= $currentAnversoUrl !== null ? Url::e($currentAnversoUrl) : '' ?>" alt="Vista previa anverso" class="img-fluid rounded-2 <?= $currentAnversoUrl === null ? 'd-none' : '' ?>" style="max-height: 180px; object-fit: contain;">
                        <span class="text-muted small <?= $currentAnversoUrl !== null ? 'd-none' : '' ?>" data-preview-placeholder="previewAnverso"><i class="bi bi-image me-1"></i>Sin imagen seleccionada</span>
                    </div>
                    <?php if ($isEdit && $currentAnversoUrl !== null): ?>
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" id="eliminar_anverso" name="eliminar_anverso" value="1">
                            <label class="form-check-label small text-danger" for="eliminar_anverso">Quitar fotografía actual del anverso</label>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="col-12 col-md-6">
                    <label for="imagen_reverso" class="form-label small fw-semibold">Reverso <span class="text-muted fw-normal">(JPG, PNG, WEBP &middot; máx. 3 MB)</span></label>
                    <input type="file" class="form-control mb-2" id="imagen_reverso" name="imagen_reverso" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-image-preview="previewReverso">
                    <div class="coin-preview-box rounded-3 border bg-light d-flex align-items-center justify-content-center p-2">
                        <img id="previewReverso" src="<?= $currentReversoUrl !== null ? Url::e($currentReversoUrl) : '' ?>" alt="Vista previa reverso" class="img-fluid rounded-2 <?= $currentReversoUrl === null ? 'd-none' : '' ?>" style="max-height: 180px; object-fit: contain;">
                        <span class="text-muted small <?= $currentReversoUrl !== null ? 'd-none' : '' ?>" data-preview-placeholder="previewReverso"><i class="bi bi-image me-1"></i>Sin imagen seleccionada</span>
                    </div>
                    <?php if ($isEdit && $currentReversoUrl !== null): ?>
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" id="eliminar_reverso" name="eliminar_reverso" value="1">
                            <label class="form-check-label small text-danger" for="eliminar_reverso">Quitar fotografía actual del reverso</label>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-end gap-2">
        <a href="<?= Url::e(Url::to('/monedas')) ?>" class="btn btn-outline-secondary px-4">Cancelar</a>
        <button type="submit" class="btn btn-dark px-4 fw-semibold">
            <i class="bi bi-check-lg me-1"></i><?= $isEdit ? 'Guardar Cambios' : 'Guardar Moneda' ?>
        </button>
    </div>
</form>
