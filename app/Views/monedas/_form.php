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

    <!-- Sección 1: Identificación -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white border-bottom py-3 px-4">
            <h2 class="h6 fw-bold mb-0 text-dark"><i class="bi bi-tag me-2 text-warning"></i>1. Identificación</h2>
        </div>
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-12 col-md-4">
                    <label for="pais_id" class="form-label small fw-semibold">País / Emisor <span class="text-danger">*</span></label>
                    <select class="form-select" id="pais_id" name="pais_id" required>
                        <option value="">Selecciona un país...</option>
                        <?php foreach ($paises as $p): ?>
                            <option value="<?= (int) $p['id'] ?>" data-iso="<?= Url::e($p['codigo_iso'] ?? '') ?>" <?= (int) $formData['pais_id'] === (int) $p['id'] ? 'selected' : '' ?>>
                                <?= Url::e($p['nombre']) ?><?= !empty($p['codigo_iso']) ? ' (' . Url::e($p['codigo_iso']) . ')' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-12 col-md-5">
                    <label for="denominacion" class="form-label small fw-semibold">Denominación <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="denominacion" name="denominacion" maxlength="100" value="<?= Url::e($formData['denominacion']) ?>" placeholder="Ej. 5 Bolívares, 1 Dólar Morgan" required>
                </div>

                <div class="col-12 col-md-3">
                    <label for="anio" class="form-label small fw-semibold">Año <span class="text-danger">*</span></label>
                    <input type="number" class="form-control" id="anio" name="anio" min="-3000" max="2100" step="1" value="<?= Url::e((string) $formData['anio']) ?>" required>
                </div>

                <div class="col-12 col-md-6">
                    <label for="codigo_unico" class="form-label small fw-semibold">Código Único <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <input type="text" class="form-control font-monospace text-uppercase" id="codigo_unico" name="codigo_unico" maxlength="50" value="<?= Url::e($formData['codigo_unico']) ?>" placeholder="Ej. VE-1936-5B-01" data-uppercase required>
                        <button type="button" class="btn btn-outline-secondary" id="btnSugerirCodigo"><i class="bi bi-magic me-1"></i>Sugerir código</button>
                    </div>
                </div>

                <div class="col-12 col-md-6">
                    <label for="referencia_catalogo" class="form-label small fw-semibold">Referencia de Catálogo <span class="text-muted fw-normal">(opcional)</span></label>
                    <input type="text" class="form-control" id="referencia_catalogo" name="referencia_catalogo" maxlength="80" value="<?= Url::e($formData['referencia_catalogo']) ?>" placeholder="Ej. KM# 24.2">
                </div>
            </div>
        </div>
    </div>

    <!-- Sección 2: Características Numismáticas -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white border-bottom py-3 px-4">
            <h2 class="h6 fw-bold mb-0 text-dark"><i class="bi bi-gem me-2 text-primary"></i>2. Características Numismáticas</h2>
        </div>
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-12 col-md-4">
                    <label for="ceca" class="form-label small fw-semibold">Ceca / Casa de Moneda</label>
                    <input type="text" class="form-control" id="ceca" name="ceca" maxlength="100" value="<?= Url::e($formData['ceca']) ?>">
                </div>
                <div class="col-12 col-md-4">
                    <label for="metal" class="form-label small fw-semibold">Metal / Aleación</label>
                    <input type="text" class="form-control" id="metal" name="metal" maxlength="80" value="<?= Url::e($formData['metal']) ?>">
                </div>
                <div class="col-12 col-md-4">
                    <label for="conservacion" class="form-label small fw-semibold">Conservación <span class="text-danger">*</span></label>
                    <select class="form-select" id="conservacion" name="conservacion" required>
                        <?php foreach ($conservaciones as $key => $meta): ?>
                            <option value="<?= Url::e($key) ?>" <?= $formData['conservacion'] === $key ? 'selected' : '' ?>><?= Url::e($meta['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label for="variedad" class="form-label small fw-semibold">Variedad <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="variedad" name="variedad" maxlength="255" value="<?= Url::e($formData['variedad']) ?>" required>
                </div>
            </div>
        </div>
    </div>

    <!-- Sección 3: Inventario y Resguardo -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white border-bottom py-3 px-4">
            <h2 class="h6 fw-bold mb-0 text-dark"><i class="bi bi-box-seam me-2 text-success"></i>3. Inventario y Resguardo</h2>
        </div>
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-12 col-sm-6 col-md-3">
                    <label for="cantidad" class="form-label small fw-semibold">Cantidad Total <span class="text-danger">*</span></label>
                    <input type="number" class="form-control" id="cantidad" name="cantidad" min="0" step="1" value="<?= Url::e((string) $formData['cantidad']) ?>" required>
                </div>
                <div class="col-12 col-sm-6 col-md-3">
                    <label for="repetidas" class="form-label small fw-semibold">Repetidas <span class="text-danger">*</span></label>
                    <input type="number" class="form-control" id="repetidas" name="repetidas" min="0" step="1" value="<?= Url::e((string) $formData['repetidas']) ?>" required>
                </div>
                <div class="col-12 col-md-3">
                    <label for="ubicacion_id" class="form-label small fw-semibold">Ubicación Física</label>
                    <select class="form-select" id="ubicacion_id" name="ubicacion_id">
                        <option value="">Sin ubicación asignada</option>
                        <?php foreach ($ubicaciones as $u): ?>
                            <option value="<?= (int) $u['id'] ?>" <?= (string) $formData['ubicacion_id'] === (string) $u['id'] ? 'selected' : '' ?>>
                                <?= Url::e($u['codigo']) ?> &mdash; <?= Url::e($u['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <label for="posicion_exacta" class="form-label small fw-semibold">Posición Exacta</label>
                    <input type="text" class="form-control" id="posicion_exacta" name="posicion_exacta" maxlength="100" value="<?= Url::e($formData['posicion_exacta']) ?>" placeholder="Ej. H03-F2C1">
                </div>
                <div class="col-12 col-sm-6 col-md-4">
                    <label for="valor_estimado" class="form-label small fw-semibold">Valor Estimado (USD)</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light">$</span>
                        <input type="number" class="form-control" id="valor_estimado" name="valor_estimado" min="0" step="0.01" value="<?= Url::e((string) $formData['valor_estimado']) ?>">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Sección 4: Imágenes y Notas -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white border-bottom py-3 px-4">
            <h2 class="h6 fw-bold mb-0 text-dark"><i class="bi bi-images me-2 text-secondary"></i>4. Imágenes y Notas</h2>
        </div>
        <div class="card-body p-4">
            <div class="row g-4 mb-3">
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
                            <label class="form-check-label small text-danger" for="eliminar_anverso">Eliminar fotografía actual del anverso</label>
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
                            <label class="form-check-label small text-danger" for="eliminar_reverso">Eliminar fotografía actual del reverso</label>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="mb-0">
                <label for="notas" class="form-label small fw-semibold">Notas adicionales</label>
                <textarea class="form-control" id="notas" name="notas" rows="3"><?= Url::e($formData['notas']) ?></textarea>
            </div>
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-end gap-2">
        <a href="<?= Url::e(Url::to('/monedas')) ?>" class="btn btn-outline-secondary px-4">Cancelar</a>
        <button type="submit" class="btn btn-dark px-4 fw-semibold">
            <i class="bi bi-check-lg me-1"></i><?= $isEdit ? 'Guardar Cambios' : 'Registrar Moneda' ?>
        </button>
    </div>
</form>
