<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Url;

$isEdit            = ($formMode ?? 'create') === 'edit';
$currentAnversoUrl = $currentAnversoUrl ?? null;
$currentReversoUrl = $currentReversoUrl ?? null;
?>

<?php if ($errors !== []): ?>
    <div class="alert alert-danger alert-dismissible fade show shadow-sm rounded-4" role="alert">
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
    <div class="cs-card mb-4">
        <div class="card-header bg-transparent border-bottom py-3 px-4">
            <h2 class="h6 fw-bold mb-0 text-navy"><i class="bi bi-coin me-2 text-gold"></i>Datos de la Moneda</h2>
        </div>
        <div class="card-body p-4">
            <div class="row g-3">
                <!-- País con buscador integrado en JS -->
                <div class="col-12 col-md-6">
                    <label for="pais_id" class="form-label small fw-semibold text-navy">País <span class="text-danger">*</span></label>
                    <div class="input-group input-group-sm mb-1">
                        <span class="input-group-text bg-white text-muted"><i class="bi bi-search"></i></span>
                        <input type="search" class="form-control" placeholder="Escribe para buscar entre los <?= count($paises) ?> países..." data-select-search="pais_id">
                    </div>
                    <select class="form-select" id="pais_id" name="pais_id" required>
                        <option value="">&mdash; Selecciona un país &mdash;</option>
                        <?php foreach ($paises as $p): ?>
                            <option
                                value="<?= (int) $p['id'] ?>"
                                data-moneda="<?= Url::e($p['moneda_oficial'] ?? '') ?>"
                                data-simbolo="<?= Url::e($p['simbolo_moneda'] ?? '') ?>"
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
                    <label for="album_id" class="form-label small fw-semibold text-navy">Álbum <span class="text-muted fw-normal">(opcional)</span></label>
                    <select class="form-select mt-md-4" id="album_id" name="album_id">
                        <option value="">Sin álbum asignado</option>
                        <?php foreach ($albumes as $a): ?>
                            <option value="<?= (int) $a['id'] ?>" <?= (string) $formData['album_id'] === (string) $a['id'] ? 'selected' : '' ?>>
                                <?= Url::e($a['nombre']) ?> &mdash; <?= Url::e($a['caracteristica']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Valor + Moneda + Año + Cantidad + Repetidas en la misma fila -->
                <div class="col-6 col-md-3">
                    <label for="valor_facial" class="form-label small fw-semibold text-navy">Valor <span class="text-danger">*</span></label>
                    <input
                        type="text"
                        class="form-control"
                        id="valor_facial"
                        name="valor_facial"
                        maxlength="40"
                        value="<?= Url::e($formData['valor_facial']) ?>"
                        placeholder="Ej. 5, 25, 0.50, 1/2"
                        required
                    >
                </div>

                <div class="col-6 col-md-3">
                    <label for="unidad_moneda" class="form-label small fw-semibold text-navy">Moneda <span class="text-danger">*</span></label>
                    <input
                        type="text"
                        class="form-control font-monospace"
                        id="unidad_moneda"
                        name="unidad_moneda"
                        maxlength="25"
                        value="<?= Url::e($formData['unidad_moneda']) ?>"
                        data-autofilled="<?= $formData['unidad_moneda'] === '' ? 'true' : 'false' ?>"
                        placeholder="Ej. Bs, €, $"
                        required
                    >
                </div>

                <!-- Año -->
                <div class="col-4 col-md-2">
                    <label for="anio" class="form-label small fw-semibold text-navy">Año</label>
                    <input type="number" class="form-control" id="anio" name="anio" min="-3000" max="2100" step="1" value="<?= Url::e((string) $formData['anio']) ?>" placeholder="Ej. 1998">
                </div>

                <!-- Cantidad Total -->
                <div class="col-4 col-md-2">
                    <label for="cantidad" class="form-label small fw-semibold text-navy">Cantidad Total <span class="text-danger">*</span></label>
                    <input type="number" class="form-control" id="cantidad" name="cantidad" min="1" step="1" value="<?= Url::e((string) $formData['cantidad']) ?>" required>
                </div>

                <!-- Repetidas -->
                <div class="col-4 col-md-2">
                    <label for="repetidas" class="form-label small fw-semibold text-navy">Repetidas <span class="text-danger">*</span></label>
                    <input type="number" class="form-control" id="repetidas" name="repetidas" min="0" step="1" value="<?= Url::e((string) $formData['repetidas']) ?>" required>
                </div>

                <!-- Línea de ayuda y vista previa en vivo -->
                <div class="col-12 mt-2">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-2 px-3 rounded-3 bg-light border small">
                        <div id="monedaPaisHint" class="text-muted d-none d-inline-flex align-items-center gap-2">
                            <i class="bi bi-info-circle text-gold"></i>
                            <span id="monedaPaisHintText"></span>
                            <button type="button" id="btnAplicarMonedaPais" class="btn btn-cs-outline-navy btn-sm py-0 px-2" style="font-size: 0.78rem;">
                                Aplicar
                            </button>
                        </div>
                        <div id="denominacionPreview" class="text-muted d-none ms-auto">
                            Se guardará como:
                            <span class="badge badge-cs-gold ms-1 px-2 py-1" id="denominacionPreviewText"></span>
                        </div>
                    </div>
                </div>

                <!-- Descripción -->
                <div class="col-12">
                    <label for="descripcion" class="form-label small fw-semibold text-navy">Descripción y ubicación en el álbum</label>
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

    <!-- Fotografías con Drag & Drop -->
    <div class="cs-card mb-4">
        <div class="card-header bg-transparent border-bottom py-3 px-4">
            <h2 class="h6 fw-bold mb-0 text-navy"><i class="bi bi-images me-2 text-gold"></i>Fotografías (Anverso y Reverso)</h2>
        </div>
        <div class="card-body p-4">
            <div class="row g-4">
                <!-- Anverso -->
                <div class="col-12 col-md-6">
                    <label for="imagen_anverso" class="form-label small fw-semibold text-navy">
                        Anverso <span class="text-muted fw-normal">(JPG, PNG, WEBP &middot; máx. 3 MB)</span>
                    </label>
                    <div class="cs-dropzone d-flex flex-column align-items-center justify-content-center p-3 text-center" data-dropzone="anverso" data-input-id="imagen_anverso" data-preview-id="previewAnverso">
                        <input
                            type="file"
                            class="d-none"
                            id="imagen_anverso"
                            name="imagen_anverso"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                            data-image-preview="previewAnverso"
                        >
                        <div class="cs-dropzone-actions d-flex gap-1 <?= $currentAnversoUrl === null ? 'd-none' : '' ?>" data-dropzone-actions="previewAnverso">
                            <button type="button" class="btn btn-sm btn-light border shadow-sm" data-dropzone-browse="imagen_anverso" title="Cambiar imagen">
                                <i class="bi bi-arrow-repeat text-navy"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-light border shadow-sm" data-dropzone-clear="imagen_anverso" data-preview-id="previewAnverso" title="Quitar selección">
                                <i class="bi bi-x-lg text-danger"></i>
                            </button>
                        </div>
                        <img
                            id="previewAnverso"
                            src="<?= $currentAnversoUrl !== null ? Url::e($currentAnversoUrl) : '' ?>"
                            alt="Vista previa anverso"
                            class="img-fluid rounded-3 <?= $currentAnversoUrl === null ? 'd-none' : '' ?>"
                            style="max-height: 175px; object-fit: contain;"
                        >
                        <div class="py-3 <?= $currentAnversoUrl !== null ? 'd-none' : '' ?>" data-preview-placeholder="previewAnverso">
                            <i class="bi bi-cloud-arrow-up fs-1 text-gold d-block mb-1"></i>
                            <div class="small fw-semibold text-navy">Arrastra la foto del anverso aquí</div>
                            <div class="text-muted" style="font-size: 0.78rem;">o haz clic para examinar tus archivos</div>
                        </div>
                    </div>
                    <?php if ($isEdit && $currentAnversoUrl !== null): ?>
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" id="eliminar_anverso" name="eliminar_anverso" value="1">
                            <label class="form-check-label small text-danger" for="eliminar_anverso">Quitar fotografía actual del anverso al guardar</label>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Reverso -->
                <div class="col-12 col-md-6">
                    <label for="imagen_reverso" class="form-label small fw-semibold text-navy">
                        Reverso <span class="text-muted fw-normal">(JPG, PNG, WEBP &middot; máx. 3 MB)</span>
                    </label>
                    <div class="cs-dropzone d-flex flex-column align-items-center justify-content-center p-3 text-center" data-dropzone="reverso" data-input-id="imagen_reverso" data-preview-id="previewReverso">
                        <input
                            type="file"
                            class="d-none"
                            id="imagen_reverso"
                            name="imagen_reverso"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                            data-image-preview="previewReverso"
                        >
                        <div class="cs-dropzone-actions d-flex gap-1 <?= $currentReversoUrl === null ? 'd-none' : '' ?>" data-dropzone-actions="previewReverso">
                            <button type="button" class="btn btn-sm btn-light border shadow-sm" data-dropzone-browse="imagen_reverso" title="Cambiar imagen">
                                <i class="bi bi-arrow-repeat text-navy"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-light border shadow-sm" data-dropzone-clear="imagen_reverso" data-preview-id="previewReverso" title="Quitar selección">
                                <i class="bi bi-x-lg text-danger"></i>
                            </button>
                        </div>
                        <img
                            id="previewReverso"
                            src="<?= $currentReversoUrl !== null ? Url::e($currentReversoUrl) : '' ?>"
                            alt="Vista previa reverso"
                            class="img-fluid rounded-3 <?= $currentReversoUrl === null ? 'd-none' : '' ?>"
                            style="max-height: 175px; object-fit: contain;"
                        >
                        <div class="py-3 <?= $currentReversoUrl !== null ? 'd-none' : '' ?>" data-preview-placeholder="previewReverso">
                            <i class="bi bi-cloud-arrow-up fs-1 text-gold d-block mb-1"></i>
                            <div class="small fw-semibold text-navy">Arrastra la foto del reverso aquí</div>
                            <div class="text-muted" style="font-size: 0.78rem;">o haz clic para examinar tus archivos</div>
                        </div>
                    </div>
                    <?php if ($isEdit && $currentReversoUrl !== null): ?>
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" id="eliminar_reverso" name="eliminar_reverso" value="1">
                            <label class="form-check-label small text-danger" for="eliminar_reverso">Quitar fotografía actual del reverso al guardar</label>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-end gap-2">
        <a href="<?= Url::e(Url::to('/monedas')) ?>" class="btn btn-cs-outline-navy px-4">Cancelar</a>
        <button type="submit" class="btn btn-cs-gold px-4 fw-semibold">
            <i class="bi bi-check-lg me-1"></i><?= $isEdit ? 'Guardar Cambios' : 'Guardar Moneda' ?>
        </button>
    </div>
</form>
