'use strict';

/**
 * Scripts principales de NumisControl:
 * - Validación en cliente (login, registro, países, ubicaciones, monedas, movimientos).
 * - Conversión automática a mayúsculas en códigos.
 * - Buscador instantáneo y filtros por tipo en tablas.
 * - Modales Bootstrap 5 (Países, Ubicaciones, Movimientos, Eliminación, Lightbox).
 * - Asistente de Código Único y vista previa de fotografías de monedas.
 */
document.addEventListener('DOMContentLoaded', () => {
    initPasswordToggles();
    initUppercaseInputs();
    initFormValidation();
    initTableFilters();
    initPaisesModals();
    initUbicacionesModals();
    initMonedasHelpers();
    initMovimientoModal();
    initDeleteMonedaModal();
    initLightbox();
    initUsuariosTableAndModals();
});

function initPasswordToggles() {
    document.querySelectorAll('[data-toggle-password]').forEach((button) => {
        button.addEventListener('click', () => {
            const targetId = button.getAttribute('data-toggle-password');
            const input = targetId ? document.getElementById(targetId) : null;
            if (!input) return;

            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';

            const icon = button.querySelector('i');
            if (icon) {
                icon.classList.toggle('bi-eye', !isPassword);
                icon.classList.toggle('bi-eye-slash', isPassword);
            }
        });
    });
}

function initUppercaseInputs() {
    document.querySelectorAll('[data-uppercase]').forEach((input) => {
        input.addEventListener('input', () => {
            const start = input.selectionStart;
            const end = input.selectionEnd;
            input.value = input.value.toUpperCase();
            if (start !== null && end !== null) {
                input.setSelectionRange(start, end);
            }
        });
    });
}

function initFormValidation() {
    document.querySelectorAll('form[data-validate-form]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const errors = [];
            const formType = form.getAttribute('data-validate-form');

            form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));

            if (formType === 'register-admin') {
                const nombreInput = form.querySelector('input[name="nombre"]');
                const emailInput = form.querySelector('input[name="email"]');
                const passwordInput = form.querySelector('input[name="password"]');
                const confirmInput = form.querySelector('input[name="password_confirm"]');

                if (nombreInput && nombreInput.value.trim().length < 3) {
                    nombreInput.classList.add('is-invalid');
                    errors.push('El nombre debe tener al menos 3 caracteres.');
                }
                if (emailInput && !isValidEmail(emailInput.value.trim())) {
                    emailInput.classList.add('is-invalid');
                    errors.push('Ingresa un correo electrónico válido.');
                }
                if (passwordInput && passwordInput.value.length < 8) {
                    passwordInput.classList.add('is-invalid');
                    errors.push('La contraseña debe tener al menos 8 caracteres.');
                }
                if (confirmInput && passwordInput && confirmInput.value !== passwordInput.value) {
                    confirmInput.classList.add('is-invalid');
                    errors.push('Las contraseñas no coinciden.');
                }
            } else if (formType === 'login') {
                const emailInput = form.querySelector('input[name="email"]');
                const passwordInput = form.querySelector('input[name="password"]');

                if (emailInput && !isValidEmail(emailInput.value.trim())) {
                    emailInput.classList.add('is-invalid');
                    errors.push('Ingresa un correo electrónico válido.');
                }
                if (passwordInput && passwordInput.value.trim() === '') {
                    passwordInput.classList.add('is-invalid');
                    errors.push('Ingresa tu contraseña.');
                }
            } else if (formType === 'pais') {
                const nombreInput = form.querySelector('input[name="nombre"]');
                const isoInput = form.querySelector('input[name="codigo_iso"]');

                if (nombreInput) {
                    const nombreVal = nombreInput.value.trim();
                    if (nombreVal.length < 2 || nombreVal.length > 100) {
                        nombreInput.classList.add('is-invalid');
                        errors.push('El nombre del país debe tener entre 2 y 100 caracteres.');
                    }
                }
                if (isoInput) {
                    const isoVal = isoInput.value.trim().toUpperCase();
                    isoInput.value = isoVal;
                    if (isoVal !== '' && (isoVal.length > 5 || !/^[A-Z0-9-]+$/.test(isoVal))) {
                        isoInput.classList.add('is-invalid');
                        errors.push('El código ISO debe tener máximo 5 caracteres alfanuméricos en mayúsculas.');
                    }
                }
            } else if (formType === 'ubicacion') {
                const codigoInput = form.querySelector('input[name="codigo"]');
                const nombreInput = form.querySelector('input[name="nombre"]');
                const tipoSelect = form.querySelector('select[name="tipo"]');

                if (codigoInput) {
                    const codigoVal = codigoInput.value.trim().toUpperCase();
                    codigoInput.value = codigoVal;
                    if (codigoVal === '' || codigoVal.length > 50 || !/^[A-Z0-9_-]+$/.test(codigoVal)) {
                        codigoInput.classList.add('is-invalid');
                        errors.push('El código es obligatorio (máx. 50 caracteres, solo letras, números, guion o guion bajo).');
                    }
                }
                if (nombreInput) {
                    const nombreVal = nombreInput.value.trim();
                    if (nombreVal.length < 2 || nombreVal.length > 120) {
                        nombreInput.classList.add('is-invalid');
                        errors.push('El nombre de la ubicación debe tener entre 2 y 120 caracteres.');
                    }
                }
                if (tipoSelect && tipoSelect.value.trim() === '') {
                    tipoSelect.classList.add('is-invalid');
                    errors.push('Selecciona un tipo de contenedor.');
                }
            } else if (formType === 'moneda') {
                const paisSelect = form.querySelector('select[name="pais_id"]');
                const denomInput = form.querySelector('input[name="denominacion"]');
                const anioInput = form.querySelector('input[name="anio"]');
                const codigoInput = form.querySelector('input[name="codigo_unico"]');
                const variedadInput = form.querySelector('input[name="variedad"]');
                const cantidadInput = form.querySelector('input[name="cantidad"]');
                const repetidasInput = form.querySelector('input[name="repetidas"]');
                const valorInput = form.querySelector('input[name="valor_estimado"]');

                if (paisSelect && paisSelect.value === '') {
                    paisSelect.classList.add('is-invalid');
                    errors.push('Selecciona un país o emisor.');
                }
                if (denomInput && denomInput.value.trim() === '') {
                    denomInput.classList.add('is-invalid');
                    errors.push('Ingresa la denominación de la moneda.');
                }
                if (anioInput) {
                    const anio = parseInt(anioInput.value, 10);
                    if (Number.isNaN(anio) || anio < -3000 || anio > 2100) {
                        anioInput.classList.add('is-invalid');
                        errors.push('Ingresa un año válido entre -3000 y 2100.');
                    }
                }
                if (codigoInput) {
                    const cod = codigoInput.value.trim().toUpperCase();
                    codigoInput.value = cod;
                    if (cod === '' || cod.length > 50 || !/^[A-Z0-9._-]+$/.test(cod)) {
                        codigoInput.classList.add('is-invalid');
                        errors.push('Ingresa un código único válido (letras mayúsculas, números, guion, punto o guion bajo).');
                    }
                }
                if (variedadInput && variedadInput.value.trim() === '') {
                    variedadInput.classList.add('is-invalid');
                    errors.push('Indica la variedad (o "Normal" si es emisión estándar).');
                }

                const cantidad = cantidadInput ? parseInt(cantidadInput.value, 10) : NaN;
                const repetidas = repetidasInput ? parseInt(repetidasInput.value, 10) : NaN;

                if (Number.isNaN(cantidad) || cantidad < 0) {
                    if (cantidadInput) cantidadInput.classList.add('is-invalid');
                    errors.push('La cantidad debe ser un entero mayor o igual a 0.');
                }
                if (Number.isNaN(repetidas) || repetidas < 0) {
                    if (repetidasInput) repetidasInput.classList.add('is-invalid');
                    errors.push('Las repetidas deben ser un entero mayor o igual a 0.');
                }
                if (!Number.isNaN(cantidad) && !Number.isNaN(repetidas) && repetidas > cantidad) {
                    if (repetidasInput) repetidasInput.classList.add('is-invalid');
                    errors.push('Las monedas repetidas no pueden ser mayores que la cantidad total.');
                }

                if (valorInput && valorInput.value.trim() !== '') {
                    const val = parseFloat(valorInput.value);
                    if (Number.isNaN(val) || val < 0) {
                        valorInput.classList.add('is-invalid');
                        errors.push('El valor estimado debe ser mayor o igual a 0.');
                    }
                }
            } else if (formType === 'movimiento') {
                const tipoSelect = form.querySelector('select[name="tipo"]');
                const cantidadInput = form.querySelector('input[name="cantidad"]');
                const direccionSelect = form.querySelector('select[name="direccion"]');
                const repInput = form.querySelector('input[name="nueva_repetidas"]');
                const stockActualEl = document.getElementById('movStockActual');

                const stockActual = stockActualEl ? parseInt(stockActualEl.textContent || '0', 10) : 0;
                const tipo = tipoSelect ? tipoSelect.value : '';
                const cantidad = cantidadInput ? parseInt(cantidadInput.value, 10) : NaN;

                if (Number.isNaN(cantidad) || cantidad <= 0) {
                    if (cantidadInput) cantidadInput.classList.add('is-invalid');
                    errors.push('La cantidad del movimiento debe ser mayor a 0.');
                } else {
                    let delta = cantidad;
                    if (tipo === 'salida' || tipo === 'canje') {
                        delta = -cantidad;
                    } else if (tipo === 'ajuste' && direccionSelect && direccionSelect.value === 'restar') {
                        delta = -cantidad;
                    }

                    const nuevoStock = stockActual + delta;
                    if (nuevoStock < 0) {
                        if (cantidadInput) cantidadInput.classList.add('is-invalid');
                        errors.push(`El stock actual (${stockActual}) no puede quedar negativo.`);
                    }

                    if (repInput && repInput.value.trim() !== '') {
                        const nuevasRep = parseInt(repInput.value, 10);
                        if (Number.isNaN(nuevasRep) || nuevasRep < 0 || nuevasRep > nuevoStock) {
                            repInput.classList.add('is-invalid');
                            errors.push(`Las repetidas deben estar entre 0 y el nuevo stock (${Math.max(0, nuevoStock)}).`);
                        }
                    }
                }
            } else if (formType === 'user-create') {
                const nombreInput = form.querySelector('input[name="nombre"]');
                const emailInput = form.querySelector('input[name="email"]');
                const passInput = form.querySelector('input[name="password"]');
                const confirmInput = form.querySelector('input[name="password_confirm"]');

                if (nombreInput && nombreInput.value.trim().length < 3) {
                    nombreInput.classList.add('is-invalid');
                    errors.push('El nombre debe tener al menos 3 caracteres.');
                }
                if (emailInput && !isValidEmail(emailInput.value.trim())) {
                    emailInput.classList.add('is-invalid');
                    errors.push('Ingresa un correo electrónico válido.');
                }
                if (passInput && passInput.value.length < 8) {
                    passInput.classList.add('is-invalid');
                    errors.push('La contraseña debe tener al menos 8 caracteres.');
                }
                if (confirmInput && passInput && confirmInput.value !== passInput.value) {
                    confirmInput.classList.add('is-invalid');
                    errors.push('Las contraseñas no coinciden.');
                }
            } else if (formType === 'user-edit' || formType === 'profile-update') {
                const nombreInput = form.querySelector('input[name="nombre"]');
                const emailInput = form.querySelector('input[name="email"]');

                if (nombreInput && nombreInput.value.trim().length < 3) {
                    nombreInput.classList.add('is-invalid');
                    errors.push('El nombre debe tener al menos 3 caracteres.');
                }
                if (emailInput && !isValidEmail(emailInput.value.trim())) {
                    emailInput.classList.add('is-invalid');
                    errors.push('Ingresa un correo electrónico válido.');
                }
            } else if (formType === 'user-reset-pass') {
                const passInput = form.querySelector('input[name="password"]');
                const confirmInput = form.querySelector('input[name="password_confirm"]');

                if (passInput && passInput.value.length < 8) {
                    passInput.classList.add('is-invalid');
                    errors.push('La nueva contraseña debe tener al menos 8 caracteres.');
                }
                if (confirmInput && passInput && confirmInput.value !== passInput.value) {
                    confirmInput.classList.add('is-invalid');
                    errors.push('Las contraseñas no coinciden.');
                }
            } else if (formType === 'profile-password') {
                const curInput = form.querySelector('input[name="current_password"]');
                const newInput = form.querySelector('input[name="new_password"]');
                const confInput = form.querySelector('input[name="confirm_password"]');

                if (curInput && curInput.value.trim() === '') {
                    curInput.classList.add('is-invalid');
                    errors.push('Ingresa tu contraseña actual.');
                }
                if (newInput && newInput.value.length < 8) {
                    newInput.classList.add('is-invalid');
                    errors.push('La nueva contraseña debe tener al menos 8 caracteres.');
                }
                if (confInput && newInput && confInput.value !== newInput.value) {
                    confInput.classList.add('is-invalid');
                    errors.push('La nueva contraseña y su confirmación no coinciden.');
                }
            }

            const alertContainer = form.querySelector('[data-form-alert]');
            if (errors.length > 0) {
                event.preventDefault();
                event.stopPropagation();
                renderClientAlert(alertContainer, errors);
                if (alertContainer) {
                    alertContainer.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
            } else if (alertContainer) {
                alertContainer.innerHTML = '';
            }
        });
    });
}

function initTableFilters() {
    document.querySelectorAll('[data-table-filter]').forEach((searchInput) => {
        const tableId = searchInput.getAttribute('data-table-filter');
        const table = tableId ? document.getElementById(tableId) : null;
        if (!table) return;

        const typeFilter = document.querySelector(`[data-table-type-filter="${tableId}"]`);
        const countTargetId = table.getAttribute('data-count-target');
        const countEl = countTargetId ? document.getElementById(countTargetId) : null;

        const applyFilter = () => {
            const query = searchInput.value.trim().toLowerCase();
            const selectedType = typeFilter ? typeFilter.value : '';
            const rows = table.querySelectorAll('tbody tr[data-filter-text]');
            const emptyRow = table.querySelector('tbody tr[data-empty-search-row]');

            let visibleCount = 0;

            rows.forEach((row) => {
                const text = row.getAttribute('data-filter-text') || '';
                const rowType = row.getAttribute('data-filter-type') || '';

                const matchesText = query === '' || text.includes(query);
                const matchesType = selectedType === '' || rowType === selectedType;

                const show = matchesText && matchesType;
                row.classList.toggle('d-none', !show);
                if (show) visibleCount++;
            });

            if (emptyRow) {
                emptyRow.classList.toggle('d-none', visibleCount > 0 || rows.length === 0);
            }
            if (countEl) {
                countEl.textContent = String(visibleCount);
            }
        };

        searchInput.addEventListener('input', applyFilter);
        if (typeFilter) {
            typeFilter.addEventListener('change', applyFilter);
        }
    });
}

function initPaisesModals() {
    const paisModal = document.getElementById('paisModal');
    if (paisModal) {
        paisModal.addEventListener('show.bs.modal', (event) => {
            const trigger = event.relatedTarget;
            if (!trigger) return;

            const mode = trigger.getAttribute('data-pais-mode') || 'create';
            const form = paisModal.querySelector('form');
            const titleEl = document.getElementById('paisModalLabel');
            const actionEl = document.getElementById('paisAction');
            const idEl = document.getElementById('paisId');
            const nombreEl = document.getElementById('paisNombre');
            const isoEl = document.getElementById('paisCodigoIso');
            const alertEl = form ? form.querySelector('[data-form-alert]') : null;

            if (form) form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
            if (alertEl) alertEl.innerHTML = '';

            if (mode === 'edit') {
                if (form && form.getAttribute('data-edit-url')) form.action = form.getAttribute('data-edit-url');
                if (titleEl) titleEl.textContent = 'Editar País';
                if (actionEl) actionEl.value = 'update';
                if (idEl) idEl.value = trigger.getAttribute('data-id') || '';
                if (nombreEl) nombreEl.value = trigger.getAttribute('data-nombre') || '';
                if (isoEl) isoEl.value = (trigger.getAttribute('data-codigo-iso') || '').toUpperCase();
            } else {
                if (form && form.getAttribute('data-create-url')) form.action = form.getAttribute('data-create-url');
                if (titleEl) titleEl.textContent = 'Nuevo País';
                if (actionEl) actionEl.value = 'create';
                if (idEl) idEl.value = '';
                if (nombreEl) nombreEl.value = '';
                if (isoEl) isoEl.value = '';
            }
        });
    }

    const deletePaisModal = document.getElementById('deletePaisModal');
    if (deletePaisModal) {
        deletePaisModal.addEventListener('show.bs.modal', (event) => {
            const trigger = event.relatedTarget;
            if (!trigger) return;

            const id = trigger.getAttribute('data-id') || '';
            const nombre = trigger.getAttribute('data-nombre') || '';
            const monedas = parseInt(trigger.getAttribute('data-monedas') || '0', 10);

            const idEl = document.getElementById('deletePaisId');
            const nombreEl = document.getElementById('deletePaisNombre');
            const warningEl = document.getElementById('deletePaisWarning');
            const submitBtn = document.getElementById('deletePaisSubmitBtn');

            if (idEl) idEl.value = id;
            if (nombreEl) nombreEl.textContent = nombre;

            if (warningEl && submitBtn) {
                if (monedas > 0) {
                    warningEl.textContent = `Este país tiene ${monedas} moneda(s) asociada(s) y no podrá eliminarse hasta reasignarlas o eliminarlas.`;
                    warningEl.classList.remove('d-none');
                    submitBtn.disabled = true;
                } else {
                    warningEl.textContent = '';
                    warningEl.classList.add('d-none');
                    submitBtn.disabled = false;
                }
            }
        });
    }
}

function initUbicacionesModals() {
    const ubicacionModal = document.getElementById('ubicacionModal');
    if (ubicacionModal) {
        ubicacionModal.addEventListener('show.bs.modal', (event) => {
            const trigger = event.relatedTarget;
            if (!trigger) return;

            const mode = trigger.getAttribute('data-ubicacion-mode') || 'create';
            const form = ubicacionModal.querySelector('form');
            const titleEl = document.getElementById('ubicacionModalLabel');
            const actionEl = document.getElementById('ubicacionAction');
            const idEl = document.getElementById('ubicacionId');
            const codigoEl = document.getElementById('ubicacionCodigo');
            const nombreEl = document.getElementById('ubicacionNombre');
            const tipoEl = document.getElementById('ubicacionTipo');
            const descEl = document.getElementById('ubicacionDescripcion');
            const alertEl = form ? form.querySelector('[data-form-alert]') : null;

            if (form) form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
            if (alertEl) alertEl.innerHTML = '';

            if (mode === 'edit') {
                if (form && form.getAttribute('data-edit-url')) form.action = form.getAttribute('data-edit-url');
                if (titleEl) titleEl.textContent = 'Editar Ubicación';
                if (actionEl) actionEl.value = 'update';
                if (idEl) idEl.value = trigger.getAttribute('data-id') || '';
                if (codigoEl) codigoEl.value = (trigger.getAttribute('data-codigo') || '').toUpperCase();
                if (nombreEl) nombreEl.value = trigger.getAttribute('data-nombre') || '';
                if (tipoEl) tipoEl.value = trigger.getAttribute('data-tipo') || 'album';
                if (descEl) descEl.value = trigger.getAttribute('data-descripcion') || '';
            } else {
                if (form && form.getAttribute('data-create-url')) form.action = form.getAttribute('data-create-url');
                if (titleEl) titleEl.textContent = 'Nueva Ubicación';
                if (actionEl) actionEl.value = 'create';
                if (idEl) idEl.value = '';
                if (codigoEl) codigoEl.value = '';
                if (nombreEl) nombreEl.value = '';
                if (tipoEl) tipoEl.value = 'album';
                if (descEl) descEl.value = '';
            }
        });
    }

    const deleteUbicacionModal = document.getElementById('deleteUbicacionModal');
    if (deleteUbicacionModal) {
        deleteUbicacionModal.addEventListener('show.bs.modal', (event) => {
            const trigger = event.relatedTarget;
            if (!trigger) return;

            const id = trigger.getAttribute('data-id') || '';
            const codigo = trigger.getAttribute('data-codigo') || '';
            const nombre = trigger.getAttribute('data-nombre') || '';
            const variedades = parseInt(trigger.getAttribute('data-variedades') || '0', 10);

            const idEl = document.getElementById('deleteUbicacionId');
            const nombreEl = document.getElementById('deleteUbicacionNombre');
            const warningEl = document.getElementById('deleteUbicacionWarning');
            const submitBtn = document.getElementById('deleteUbicacionSubmitBtn');

            if (idEl) idEl.value = id;
            if (nombreEl) nombreEl.textContent = `${codigo} - ${nombre}`;

            if (warningEl && submitBtn) {
                if (variedades > 0) {
                    warningEl.textContent = `Esta ubicación tiene ${variedades} variedad(es) de monedas asignada(s) y no podrá eliminarse mientras contenga registros.`;
                    warningEl.classList.remove('d-none');
                    submitBtn.disabled = true;
                } else {
                    warningEl.textContent = '';
                    warningEl.classList.add('d-none');
                    submitBtn.disabled = false;
                }
            }
        });
    }
}

/**
 * Asistente de Código Único y vista previa de imágenes para el formulario de Monedas.
 */
function initMonedasHelpers() {
    const suggestBtn = document.getElementById('btnSugerirCodigo');
    if (suggestBtn) {
        suggestBtn.addEventListener('click', () => {
            const paisSelect = document.getElementById('pais_id');
            const anioInput = document.getElementById('anio');
            const denomInput = document.getElementById('denominacion');
            const codigoInput = document.getElementById('codigo_unico');
            if (!codigoInput) return;

            let iso = 'MON';
            if (paisSelect && paisSelect.selectedIndex > 0) {
                const opt = paisSelect.options[paisSelect.selectedIndex];
                const rawIso = (opt.getAttribute('data-iso') || '').trim().toUpperCase();
                if (rawIso !== '') {
                    iso = rawIso;
                } else {
                    iso = opt.textContent
                        .normalize('NFD')
                        .replace(/[\u0300-\u036f]/g, '')
                        .replace(/[^A-Za-z]/g, '')
                        .slice(0, 3)
                        .toUpperCase() || 'MON';
                }
            }

            const anio = anioInput && anioInput.value.trim() !== ''
                ? anioInput.value.trim().replace(/[^0-9-]/g, '')
                : String(new Date().getFullYear());

            let denomCode = '00';
            if (denomInput && denomInput.value.trim() !== '') {
                const clean = denomInput.value
                    .normalize('NFD')
                    .replace(/[\u0300-\u036f]/g, '')
                    .toUpperCase()
                    .trim();
                const parts = clean.split(/\s+/).filter(Boolean);
                if (parts.length >= 2) {
                    const first = parts[0].replace(/[^A-Z0-9]/g, '').slice(0, 4);
                    const second = parts[1].replace(/[^A-Z0-9]/g, '').slice(0, 1);
                    denomCode = (first + second) || '00';
                } else {
                    denomCode = clean.replace(/[^A-Z0-9]/g, '').slice(0, 4) || '00';
                }
            }

            codigoInput.value = `${iso}-${anio}-${denomCode}-01`.toUpperCase();
            codigoInput.classList.remove('is-invalid');
            codigoInput.focus();
        });
    }

    // Vista previa de imágenes antes de guardar (validando formato y máx. 3 MB)
    document.querySelectorAll('input[type="file"][data-image-preview]').forEach((input) => {
        input.addEventListener('change', () => {
            const previewId = input.getAttribute('data-image-preview');
            const imgEl = previewId ? document.getElementById(previewId) : null;
            const placeholderEl = previewId
                ? document.querySelector(`[data-preview-placeholder="${previewId}"]`)
                : null;

            const file = input.files && input.files[0] ? input.files[0] : null;
            if (!file) return;

            const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
            const maxBytes = 3 * 1024 * 1024;

            if (!allowedTypes.includes(file.type)) {
                input.value = '';
                alert('Formato no permitido. Selecciona una imagen JPG, PNG o WEBP.');
                return;
            }

            if (file.size > maxBytes) {
                input.value = '';
                alert('La imagen excede el tamaño máximo permitido de 3 MB.');
                return;
            }

            const reader = new FileReader();
            reader.onload = (e) => {
                if (imgEl && e.target && typeof e.target.result === 'string') {
                    imgEl.src = e.target.result;
                    imgEl.classList.remove('d-none');
                }
                if (placeholderEl) {
                    placeholderEl.classList.add('d-none');
                }
            };
            reader.readAsDataURL(file);
        });
    });
}

function initMovimientoModal() {
    const movModal = document.getElementById('movimientoModal');
    if (!movModal) return;

    const tipoSelect = document.getElementById('movTipo');
    const dirGroup = document.getElementById('movAjusteDireccionGroup');

    const toggleAjusteDir = () => {
        if (!tipoSelect || !dirGroup) return;
        dirGroup.classList.toggle('d-none', tipoSelect.value !== 'ajuste');
    };

    if (tipoSelect) {
        tipoSelect.addEventListener('change', toggleAjusteDir);
    }

    movModal.addEventListener('show.bs.modal', (event) => {
        const trigger = event.relatedTarget;
        if (!trigger) return;

        const form = movModal.querySelector('form');
        const alertEl = form ? form.querySelector('[data-form-alert]') : null;
        if (form) form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
        if (alertEl) alertEl.innerHTML = '';

        const actionUrl = trigger.getAttribute('data-action-url');
        if (form && actionUrl) form.action = actionUrl;

        const idEl = document.getElementById('movMonedaId');
        const tituloEl = document.getElementById('movMonedaTitulo');
        const stockEl = document.getElementById('movStockActual');
        const repEl = document.getElementById('movRepActual');
        const cantInput = document.getElementById('movCantidad');
        const repInput = document.getElementById('movRepetidas');
        const obsInput = document.getElementById('movObservacion');

        if (idEl) idEl.value = trigger.getAttribute('data-moneda-id') || '';
        if (tituloEl) tituloEl.textContent = trigger.getAttribute('data-moneda-titulo') || '';
        if (stockEl) stockEl.textContent = trigger.getAttribute('data-cantidad') || '0';
        if (repEl) repEl.textContent = trigger.getAttribute('data-repetidas') || '0';
        if (tipoSelect) tipoSelect.value = 'entrada';
        if (cantInput) cantInput.value = '1';
        if (repInput) repInput.value = '';
        if (obsInput) obsInput.value = '';

        toggleAjusteDir();
    });
}

function initDeleteMonedaModal() {
    const delModal = document.getElementById('deleteMonedaModal');
    if (!delModal) return;

    delModal.addEventListener('show.bs.modal', (event) => {
        const trigger = event.relatedTarget;
        if (!trigger) return;

        const form = delModal.querySelector('form');
        const actionUrl = trigger.getAttribute('data-action-url');
        if (form && actionUrl) form.action = actionUrl;

        const idEl = document.getElementById('deleteMonedaId');
        const tituloEl = document.getElementById('deleteMonedaTitulo');

        if (idEl) idEl.value = trigger.getAttribute('data-id') || '';
        if (tituloEl) tituloEl.textContent = trigger.getAttribute('data-titulo') || '';
    });
}

function initLightbox() {
    const modalEl = document.getElementById('lightboxModal');
    const imgEl = document.getElementById('lightboxImage');
    const titleEl = document.getElementById('lightboxModalLabel');
    if (!modalEl || !imgEl || typeof bootstrap === 'undefined') return;

    const modal = new bootstrap.Modal(modalEl);

    document.querySelectorAll('[data-lightbox-src]').forEach((img) => {
        img.addEventListener('click', () => {
            const src = img.getAttribute('data-lightbox-src');
            const title = img.getAttribute('data-lightbox-title') || 'Vista ampliada';
            if (!src) return;

            imgEl.src = src;
            if (titleEl) titleEl.textContent = title;
            modal.show();
        });
    });
}

/**
 * Filtros (texto + rol + estado) y modales del módulo de Gestión de Usuarios.
 */
function initUsuariosTableAndModals() {
    const searchInput = document.querySelector('[data-users-search]');
    const roleFilter = document.querySelector('[data-users-role-filter]');
    const statusFilter = document.querySelector('[data-users-status-filter]');
    const table = document.getElementById('usuariosTable');

    if (table && searchInput) {
        const countEl = document.getElementById('usuariosCount');
        const emptyRow = document.getElementById('usuariosEmptyRow');

        const applyUsersFilter = () => {
            const q = searchInput.value.trim().toLowerCase();
            const role = roleFilter ? roleFilter.value : '';
            const status = statusFilter ? statusFilter.value : '';
            const rows = table.querySelectorAll('tbody tr[data-user-row]');

            let visible = 0;
            rows.forEach((row) => {
                const text = row.getAttribute('data-filter-text') || '';
                const rowRole = row.getAttribute('data-filter-role') || '';
                const rowStatus = row.getAttribute('data-filter-status') || '';

                const match = (q === '' || text.includes(q))
                    && (role === '' || rowRole === role)
                    && (status === '' || rowStatus === status);

                row.classList.toggle('d-none', !match);
                if (match) visible++;
            });

            if (emptyRow) emptyRow.classList.toggle('d-none', visible > 0);
            if (countEl) countEl.textContent = String(visible);
        };

        searchInput.addEventListener('input', applyUsersFilter);
        if (roleFilter) roleFilter.addEventListener('change', applyUsersFilter);
        if (statusFilter) statusFilter.addEventListener('change', applyUsersFilter);
    }

    const editUserModal = document.getElementById('editUserModal');
    if (editUserModal) {
        editUserModal.addEventListener('show.bs.modal', (event) => {
            const trigger = event.relatedTarget;
            if (!trigger) return;

            const form = editUserModal.querySelector('form');
            const alertEl = form ? form.querySelector('[data-form-alert]') : null;
            if (form) form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
            if (alertEl) alertEl.innerHTML = '';

            const idEl = document.getElementById('editUserId');
            const nameEl = document.getElementById('editUserName');
            const emailEl = document.getElementById('editUserEmail');
            const roleEl = document.getElementById('editUserRole');
            const selfNote = document.getElementById('editUserSelfRoleNote');
            const isSelf = trigger.getAttribute('data-is-self') === '1';

            if (idEl) idEl.value = trigger.getAttribute('data-id') || '';
            if (nameEl) nameEl.value = trigger.getAttribute('data-nombre') || '';
            if (emailEl) emailEl.value = trigger.getAttribute('data-email') || '';
            if (roleEl) roleEl.value = trigger.getAttribute('data-rol-id') || '';
            if (selfNote) selfNote.classList.toggle('d-none', !isSelf);
        });
    }

    const resetPassModal = document.getElementById('resetPassModal');
    if (resetPassModal) {
        resetPassModal.addEventListener('show.bs.modal', (event) => {
            const trigger = event.relatedTarget;
            if (!trigger) return;

            const form = resetPassModal.querySelector('form');
            const alertEl = form ? form.querySelector('[data-form-alert]') : null;
            if (form) form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
            if (alertEl) alertEl.innerHTML = '';

            const idEl = document.getElementById('resetPassUserId');
            const nameEl = document.getElementById('resetPassUserName');
            const passEl = document.getElementById('resetNewPass');
            const confEl = document.getElementById('resetNewPassConfirm');

            if (idEl) idEl.value = trigger.getAttribute('data-id') || '';
            if (nameEl) nameEl.textContent = trigger.getAttribute('data-nombre') || '';
            if (passEl) passEl.value = '';
            if (confEl) confEl.value = '';
        });
    }
}

function isValidEmail(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}

function renderClientAlert(container, messages) {
    if (!container) return;

    const listItems = messages
        .map((msg) => `<li>${escapeHtml(msg)}</li>`)
        .join('');

    container.innerHTML = `
        <div class="alert alert-danger alert-dismissible fade show small" role="alert">
            <div class="fw-semibold mb-1">
                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                Por favor corrige los siguientes campos:
            </div>
            <ul class="mb-0 ps-3">${listItems}</ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    `;
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
