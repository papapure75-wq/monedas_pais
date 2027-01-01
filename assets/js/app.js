'use strict';

/**
 * Scripts principales de CurrenSearch:
 * - Buscador interactivo sin jQuery para selectores de países (~195 países).
 * - Filtros en tiempo real para Álbumes, Países y Usuarios.
 * - Validación en cliente para formularios (login, registro, países, álbumes, monedas, usuarios, perfil).
 * - Modales Bootstrap 5 (Países, Álbumes, Eliminación, Usuarios, Lightbox).
 * - Vista previa de fotografías de monedas (JPG/PNG/WEBP máx. 3 MB).
 */
document.addEventListener('DOMContentLoaded', () => {
    initModalPortals();
    initSidebarToggle();
    initGlobalSearchShortcut();
    initToasts();
    initCountUp();
    initPasswordToggles();
    initUppercaseInputs();
    initTomSelects();
    initSearchableSelects();
    initDenominacionAutofill();
    initFormValidation();
    initPaisesTableAndModals();
    initAlbumesGridAndModals();
    initMonedasViewToggle();
    initDropzones();
    initImagePreviews();
    initCoinShowcase();
    initDeleteMonedaModal();
    initLightbox();
    initConfirmModal();
    initUsuariosTableAndModals();
});

function normalizeText(str) {
    return (str || '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '');
}

/**
 * Portal global de modales Bootstrap 5: mueve cualquier .modal anidado
 * directamente a document.body para evitar conflictos de stacking context.
 */
function initModalPortals() {
    document.querySelectorAll('.modal').forEach((modalEl) => {
        if (modalEl.parentElement !== document.body) {
            document.body.appendChild(modalEl);
        }
    });
}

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

/**
 * Buscador en tiempo real para <select> largos (ej. 195 países) sin jQuery.
 */
function initSearchableSelects() {
    document.querySelectorAll('[data-select-search]').forEach((searchInput) => {
        const selectId = searchInput.getAttribute('data-select-search');
        const select = selectId ? document.getElementById(selectId) : null;
        if (!select) return;

        const allOptions = Array.from(select.options).map((opt) => ({
            value: opt.value,
            text: opt.textContent || '',
            norm: normalizeText(opt.textContent || ''),
            moneda: opt.getAttribute('data-moneda') || '',
            simbolo: opt.getAttribute('data-simbolo') || '',
            codigoMoneda: opt.getAttribute('data-codigo-moneda') || '',
        }));

        searchInput.addEventListener('input', () => {
            const q = normalizeText(searchInput.value.trim());
            const currentVal = select.value;

            select.innerHTML = '';
            const matches = [];

            allOptions.forEach((opt, idx) => {
                if (idx === 0 && opt.value === '') {
                    const o = document.createElement('option');
                    o.value = opt.value;
                    o.textContent = opt.text;
                    select.appendChild(o);
                    return;
                }

                if (q === '' || opt.norm.includes(q)) {
                    const o = document.createElement('option');
                    o.value = opt.value;
                    o.textContent = opt.text;
                    if (opt.moneda) o.setAttribute('data-moneda', opt.moneda);
                    if (opt.simbolo) o.setAttribute('data-simbolo', opt.simbolo);
                    if (opt.codigoMoneda) o.setAttribute('data-codigo-moneda', opt.codigoMoneda);
                    if (opt.value === currentVal) o.selected = true;
                    select.appendChild(o);
                    matches.push(opt);
                }
            });

            if (q !== '' && matches.length === 1 && select.value !== matches[0].value) {
                select.value = matches[0].value;
                select.dispatchEvent(new Event('change', { bubbles: true }));
            }
        });
    });
}

/**
 * Autorrelleno inteligente del símbolo corto de moneda según el país elegido
 * y vista previa en vivo de "valor + moneda".
 */
function initDenominacionAutofill() {
    const paisSelect = document.getElementById('pais_id');
    const valorInput = document.getElementById('valor_facial');
    const unidadInput = document.getElementById('unidad_moneda');
    const hintBox = document.getElementById('monedaPaisHint');
    const hintText = document.getElementById('monedaPaisHintText');
    const applyBtn = document.getElementById('btnAplicarMonedaPais');
    const previewBox = document.getElementById('denominacionPreview');
    const previewText = document.getElementById('denominacionPreviewText');

    if (!paisSelect || !valorInput || !unidadInput || !hintBox || !hintText || !applyBtn) return;

    const getSelectedCurrency = () => {
        let opt = paisSelect.options[paisSelect.selectedIndex];
        if ((!opt || opt.value !== paisSelect.value) && paisSelect.value) {
            opt = Array.from(paisSelect.options).find((o) => o.value === paisSelect.value) || null;
        }
        if (!opt || !opt.value) {
            return { moneda: '', simbolo: '', codigo: '' };
        }
        return {
            moneda: (opt.getAttribute('data-moneda') || '').trim(),
            simbolo: (opt.getAttribute('data-simbolo') || '').trim(),
            codigo: (opt.getAttribute('data-codigo-moneda') || '').trim(),
        };
    };

    const updatePreview = () => {
        if (!previewBox || !previewText) return;
        const val = valorInput.value.trim();
        const uni = unidadInput.value.trim();
        if (val !== '' && uni !== '') {
            previewText.textContent = `${val} ${uni}`;
            previewBox.classList.remove('d-none');
        } else {
            previewText.textContent = '';
            previewBox.classList.add('d-none');
        }
    };

    const updateHint = () => {
        const { moneda, simbolo, codigo } = getSelectedCurrency();
        const shortSymbol = simbolo || codigo;

        if (moneda !== '' || shortSymbol !== '') {
            const parts = [];
            if (shortSymbol !== '') parts.push(shortSymbol);
            if (codigo !== '' && codigo !== shortSymbol) parts.push(codigo);
            const suffix = parts.length > 0 ? ` (${parts.join(' · ')})` : '';

            hintText.textContent = `Moneda del país: ${moneda || shortSymbol}${suffix}`;
            applyBtn.textContent = shortSymbol !== '' ? `Aplicar ${shortSymbol}` : 'Aplicar';
            hintBox.classList.remove('d-none');
        } else {
            hintText.textContent = '';
            hintBox.classList.add('d-none');
        }
    };

    paisSelect.addEventListener('change', () => {
        const { simbolo, codigo } = getSelectedCurrency();
        const shortSymbol = simbolo || codigo;
        updateHint();

        const isAutofilled = unidadInput.getAttribute('data-autofilled') === 'true';
        if (shortSymbol !== '' && (unidadInput.value.trim() === '' || isAutofilled)) {
            unidadInput.value = shortSymbol;
            unidadInput.setAttribute('data-autofilled', 'true');
            unidadInput.classList.remove('is-invalid');
        }
        updatePreview();
    });

    unidadInput.addEventListener('input', () => {
        unidadInput.setAttribute('data-autofilled', 'false');
        updatePreview();
    });

    valorInput.addEventListener('input', updatePreview);

    applyBtn.addEventListener('click', () => {
        const { simbolo, codigo } = getSelectedCurrency();
        const shortSymbol = simbolo || codigo;
        if (shortSymbol === '') return;

        unidadInput.value = shortSymbol;
        unidadInput.setAttribute('data-autofilled', 'true');
        unidadInput.classList.remove('is-invalid');
        updatePreview();
        unidadInput.focus();
    });

    updateHint();
    if (paisSelect.value && unidadInput.value.trim() === '' && unidadInput.getAttribute('data-autofilled') === 'true') {
        const { simbolo, codigo } = getSelectedCurrency();
        const shortSymbol = simbolo || codigo;
        if (shortSymbol !== '') {
            unidadInput.value = shortSymbol;
            unidadInput.setAttribute('data-autofilled', 'true');
        }
    }
    updatePreview();
}

function initFormValidation() {
    document.querySelectorAll('form[data-validate-form]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const errors = [];
            const formType = form.getAttribute('data-validate-form');

            form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));

            if (formType === 'register-admin' || formType === 'user-create') {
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
            } else if (formType === 'login') {
                const emailInput = form.querySelector('input[name="email"]');
                const passInput = form.querySelector('input[name="password"]');

                if (emailInput && !isValidEmail(emailInput.value.trim())) {
                    emailInput.classList.add('is-invalid');
                    errors.push('Ingresa un correo electrónico válido.');
                }
                if (passInput && passInput.value.trim() === '') {
                    passInput.classList.add('is-invalid');
                    errors.push('Ingresa tu contraseña.');
                }
            } else if (formType === 'pais') {
                const nombreInput = form.querySelector('input[name="nombre"]');
                const isoInput = form.querySelector('input[name="codigo_iso"]');

                if (nombreInput && (nombreInput.value.trim().length < 2 || nombreInput.value.trim().length > 100)) {
                    nombreInput.classList.add('is-invalid');
                    errors.push('El nombre del país debe tener entre 2 y 100 caracteres.');
                }
                if (isoInput) {
                    const isoVal = isoInput.value.trim().toUpperCase();
                    isoInput.value = isoVal;
                    if (isoVal !== '' && (isoVal.length > 5 || !/^[A-Z0-9-]+$/.test(isoVal))) {
                        isoInput.classList.add('is-invalid');
                        errors.push('El código ISO debe tener máximo 5 caracteres alfanuméricos en mayúsculas.');
                    }
                }
            } else if (formType === 'album') {
                const nombreInput = form.querySelector('input[name="nombre"]');
                const caracInput = form.querySelector('input[name="caracteristica"]');

                if (nombreInput && (nombreInput.value.trim().length < 2 || nombreInput.value.trim().length > 120)) {
                    nombreInput.classList.add('is-invalid');
                    errors.push('El nombre del álbum debe tener entre 2 y 120 caracteres.');
                }
                if (caracInput && (caracInput.value.trim().length < 2 || caracInput.value.trim().length > 120)) {
                    caracInput.classList.add('is-invalid');
                    errors.push('La característica del álbum debe tener entre 2 y 120 caracteres.');
                }
            } else if (formType === 'moneda') {
                const paisSelect = form.querySelector('select[name="pais_id"]');
                const valorInput = form.querySelector('input[name="valor_facial"]');
                const unidadInput = form.querySelector('input[name="unidad_moneda"]');
                const anioInput = form.querySelector('input[name="anio"]');
                const cantidadInput = form.querySelector('input[name="cantidad"]');
                const repetidasInput = form.querySelector('input[name="repetidas"]');

                if (paisSelect && paisSelect.value === '') {
                    paisSelect.classList.add('is-invalid');
                    errors.push('Selecciona un país.');
                }
                if (valorInput && valorInput.value.trim() === '') {
                    valorInput.classList.add('is-invalid');
                    errors.push('Ingresa el valor de la moneda (ej. 5, 25, 0.50).');
                }
                if (unidadInput && unidadInput.value.trim() === '') {
                    unidadInput.classList.add('is-invalid');
                    errors.push('Ingresa la moneda o símbolo corto (ej. Bs, €, $).');
                }
                if (anioInput && anioInput.value.trim() !== '') {
                    const anio = parseInt(anioInput.value, 10);
                    if (Number.isNaN(anio) || anio < -3000 || anio > 2100) {
                        anioInput.classList.add('is-invalid');
                        errors.push('Ingresa un año válido entre -3000 y 2100.');
                    }
                }

                const cantidad = cantidadInput ? parseInt(cantidadInput.value, 10) : NaN;
                const repetidas = repetidasInput ? parseInt(repetidasInput.value, 10) : NaN;

                if (Number.isNaN(cantidad) || cantidad < 1) {
                    if (cantidadInput) cantidadInput.classList.add('is-invalid');
                    errors.push('La cantidad total debe ser un entero mayor o igual a 1.');
                }
                if (Number.isNaN(repetidas) || repetidas < 0) {
                    if (repetidasInput) repetidasInput.classList.add('is-invalid');
                    errors.push('Las repetidas deben ser un entero mayor o igual a 0.');
                }
                if (!Number.isNaN(cantidad) && !Number.isNaN(repetidas) && repetidas > cantidad) {
                    if (repetidasInput) repetidasInput.classList.add('is-invalid');
                    errors.push('Las monedas repetidas no pueden ser mayores que la cantidad total.');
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

function initPaisesTableAndModals() {
    const searchInput = document.querySelector('[data-paises-search]');
    const statusButtons = document.querySelectorAll('[data-paises-status]');
    const resetButtons = document.querySelectorAll('[data-paises-reset]');
    const table = document.getElementById('paisesTable');

    if (table && searchInput) {
        const countEl = document.getElementById('paisesCount');
        const emptyRow = document.getElementById('paisesEmptyRow');
        const activeBadge = document.getElementById('paisesActiveFilterBadge');
        const resetBtn = document.getElementById('paisesResetFiltersBtn');
        let currentStatus = 'all';

        const statusLabels = {
            owned: 'En mi colección',
            missing: 'No en colección',
        };

        const applyFilter = () => {
            const q = normalizeText(searchInput.value.trim());
            const rows = table.querySelectorAll('tbody tr[data-pais-row]');
            let visible = 0;

            rows.forEach((row) => {
                const text = normalizeText(row.getAttribute('data-filter-text') || '');
                const hasCoins = row.getAttribute('data-has-coins') === '1';

                let matchStatus = true;
                if (currentStatus === 'owned') {
                    matchStatus = hasCoins;
                } else if (currentStatus === 'missing') {
                    matchStatus = !hasCoins;
                }

                const show = (q === '' || text.includes(q)) && matchStatus;
                row.classList.toggle('d-none', !show);
                if (show) {
                    visible++;
                    const numCell = row.querySelector('[data-pais-index]');
                    if (numCell) numCell.textContent = String(visible);
                }
            });

            if (emptyRow) emptyRow.classList.toggle('d-none', visible > 0);
            if (countEl) countEl.textContent = String(visible);

            const hasFilters = q !== '' || currentStatus !== 'all';
            if (resetBtn) resetBtn.classList.toggle('d-none', !hasFilters);

            if (activeBadge) {
                if (currentStatus !== 'all' && statusLabels[currentStatus]) {
                    activeBadge.textContent = statusLabels[currentStatus];
                    activeBadge.classList.remove('d-none');
                } else {
                    activeBadge.textContent = '';
                    activeBadge.classList.add('d-none');
                }
            }
        };

        statusButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                currentStatus = btn.getAttribute('data-paises-status') || 'all';
                statusButtons.forEach((other) => {
                    const isActive = other === btn;
                    other.classList.toggle('is-active', isActive);
                    other.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                });
                applyFilter();
            });
        });

        resetButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                searchInput.value = '';
                currentStatus = 'all';
                statusButtons.forEach((other) => {
                    const isAll = other.getAttribute('data-paises-status') === 'all';
                    other.classList.toggle('is-active', isAll);
                    other.setAttribute('aria-pressed', isAll ? 'true' : 'false');
                });
                applyFilter();
                searchInput.focus();
            });
        });

        searchInput.addEventListener('input', applyFilter);
    }

    const paisModal = document.getElementById('paisModal');
    if (paisModal) {
        paisModal.addEventListener('show.bs.modal', (event) => {
            const trigger = event.relatedTarget;
            if (!trigger) return;

            const mode = trigger.getAttribute('data-pais-mode') || 'create';
            const form = paisModal.querySelector('form');
            const titleEl = document.getElementById('paisModalLabel');
            const idEl = document.getElementById('paisId');
            const nombreEl = document.getElementById('paisNombre');
            const isoEl = document.getElementById('paisCodigoIso');
            const monedaEl = document.getElementById('paisMonedaOficial');
            const simboloEl = document.getElementById('paisSimboloMoneda');
            const codMonedaEl = document.getElementById('paisCodigoMoneda');
            const alertEl = form ? form.querySelector('[data-form-alert]') : null;

            if (form) form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
            if (alertEl) alertEl.innerHTML = '';

            if (mode === 'edit') {
                if (form && form.getAttribute('data-edit-url')) form.action = form.getAttribute('data-edit-url');
                if (titleEl) titleEl.textContent = 'Editar País';
                if (idEl) idEl.value = trigger.getAttribute('data-id') || '';
                if (nombreEl) nombreEl.value = trigger.getAttribute('data-nombre') || '';
                if (isoEl) isoEl.value = (trigger.getAttribute('data-codigo-iso') || '').toUpperCase();
                if (monedaEl) monedaEl.value = trigger.getAttribute('data-moneda-oficial') || '';
                if (simboloEl) simboloEl.value = trigger.getAttribute('data-simbolo-moneda') || '';
                if (codMonedaEl) codMonedaEl.value = (trigger.getAttribute('data-codigo-moneda') || '').toUpperCase();
            } else {
                if (form && form.getAttribute('data-create-url')) form.action = form.getAttribute('data-create-url');
                if (titleEl) titleEl.textContent = 'Nuevo País';
                if (idEl) idEl.value = '';
                if (nombreEl) nombreEl.value = '';
                if (isoEl) isoEl.value = '';
                if (monedaEl) monedaEl.value = '';
                if (simboloEl) simboloEl.value = '';
                if (codMonedaEl) codMonedaEl.value = '';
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
                    warningEl.textContent = `Este país tiene ${monedas} moneda(s) en tu colección y no puede eliminarse.`;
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

function initAlbumesGridAndModals() {
    const searchInput = document.querySelector('[data-album-search]');
    const caracFilter = document.querySelector('[data-album-carac-filter]');
    const grid = document.getElementById('albumesGrid');

    if (grid && searchInput) {
        const countEl = document.getElementById('albumesCount');
        const emptyBox = document.getElementById('albumesEmptySearch');

        const applyFilter = () => {
            const q = normalizeText(searchInput.value.trim());
            const carac = caracFilter ? caracFilter.value : '';
            const cards = grid.querySelectorAll('[data-album-card]');
            let visible = 0;

            cards.forEach((card) => {
                const text = normalizeText(card.getAttribute('data-filter-text') || '');
                const cardCarac = card.getAttribute('data-filter-carac') || '';
                const show = (q === '' || text.includes(q)) && (carac === '' || cardCarac === carac);
                card.classList.toggle('d-none', !show);
                if (show) visible++;
            });

            if (emptyBox) emptyBox.classList.toggle('d-none', visible > 0);
            if (countEl) countEl.textContent = String(visible);
        };

        searchInput.addEventListener('input', applyFilter);
        if (caracFilter) caracFilter.addEventListener('change', applyFilter);
    }

    const albumModal = document.getElementById('albumModal');
    if (albumModal) {
        albumModal.addEventListener('show.bs.modal', (event) => {
            const trigger = event.relatedTarget;
            if (!trigger) return;

            const mode = trigger.getAttribute('data-album-mode') || 'create';
            const form = albumModal.querySelector('form');
            const titleEl = document.getElementById('albumModalLabel');
            const idEl = document.getElementById('albumId');
            const nombreEl = document.getElementById('albumNombre');
            const caracEl = document.getElementById('albumCaracteristica');
            const descEl = document.getElementById('albumDescripcion');
            const alertEl = form ? form.querySelector('[data-form-alert]') : null;

            if (form) form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
            if (alertEl) alertEl.innerHTML = '';

            if (mode === 'edit') {
                if (form && form.getAttribute('data-edit-url')) form.action = form.getAttribute('data-edit-url');
                if (titleEl) titleEl.textContent = 'Editar Álbum';
                if (idEl) idEl.value = trigger.getAttribute('data-id') || '';
                if (nombreEl) nombreEl.value = trigger.getAttribute('data-nombre') || '';
                if (caracEl) caracEl.value = trigger.getAttribute('data-caracteristica') || '';
                if (descEl) descEl.value = trigger.getAttribute('data-descripcion') || '';
            } else {
                if (form && form.getAttribute('data-create-url')) form.action = form.getAttribute('data-create-url');
                if (titleEl) titleEl.textContent = 'Nuevo Álbum';
                if (idEl) idEl.value = '';
                if (nombreEl) nombreEl.value = '';
                if (caracEl) caracEl.value = '';
                if (descEl) descEl.value = '';
            }
        });
    }

    const deleteAlbumModal = document.getElementById('deleteAlbumModal');
    if (deleteAlbumModal) {
        deleteAlbumModal.addEventListener('show.bs.modal', (event) => {
            const trigger = event.relatedTarget;
            if (!trigger) return;

            const id = trigger.getAttribute('data-id') || '';
            const nombre = trigger.getAttribute('data-nombre') || '';
            const registros = parseInt(trigger.getAttribute('data-registros') || '0', 10);

            const idEl = document.getElementById('deleteAlbumId');
            const nombreEl = document.getElementById('deleteAlbumNombre');
            const warningEl = document.getElementById('deleteAlbumWarning');
            const submitBtn = document.getElementById('deleteAlbumSubmitBtn');

            if (idEl) idEl.value = id;
            if (nombreEl) nombreEl.textContent = nombre;

            if (warningEl && submitBtn) {
                if (registros > 0) {
                    warningEl.textContent = `Este álbum contiene ${registros} registro(s) de monedas y no puede eliminarse hasta moverlas o quitarlas.`;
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

function initImagePreviews() {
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
                if (placeholderEl) placeholderEl.classList.add('d-none');
                const actionsEl = previewId
                    ? document.querySelector(`[data-dropzone-actions="${previewId}"]`)
                    : null;
                if (actionsEl) actionsEl.classList.remove('d-none');
            };
            reader.readAsDataURL(file);
        });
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

        const tituloEl = document.getElementById('deleteMonedaTitulo');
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

function initUsuariosTableAndModals() {
    const searchInput = document.querySelector('[data-users-search]');
    const roleFilter = document.querySelector('[data-users-role-filter]');
    const statusFilter = document.querySelector('[data-users-status-filter]');
    const table = document.getElementById('usuariosTable');

    if (table && searchInput) {
        const countEl = document.getElementById('usuariosCount');
        const emptyRow = document.getElementById('usuariosEmptyRow');

        const applyUsersFilter = () => {
            const q = normalizeText(searchInput.value.trim());
            const role = roleFilter ? roleFilter.value : '';
            const status = statusFilter ? statusFilter.value : '';
            const rows = table.querySelectorAll('tbody tr[data-user-row]');
            let visible = 0;

            rows.forEach((row) => {
                const text = normalizeText(row.getAttribute('data-filter-text') || '');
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

    const listItems = messages.map((msg) => `<li>${escapeHtml(msg)}</li>`).join('');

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

/**
 * Colapsar / expandir sidebar en escritorio con persistencia en localStorage.
 */
function initSidebarToggle() {
    const btn = document.getElementById('btnToggleSidebar');
    if (!btn) return;

    try {
        if (localStorage.getItem('cs_sidebar_collapsed') === '1') {
            document.body.classList.add('sidebar-collapsed');
        }
    } catch (_) {
        // Ignorar si localStorage no está disponible
    }

    btn.addEventListener('click', () => {
        const collapsed = document.body.classList.toggle('sidebar-collapsed');
        try {
            localStorage.setItem('cs_sidebar_collapsed', collapsed ? '1' : '0');
        } catch (_) {
            // Ignorar
        }
    });
}

/**
 * Inicializar Bootstrap Toasts flotantes para mensajes flash.
 */
function initToasts() {
    if (typeof bootstrap === 'undefined') return;
    document.querySelectorAll('[data-cs-toast]').forEach((toastEl) => {
        const toast = new bootstrap.Toast(toastEl);
        toast.show();
    });
}

/**
 * Animación numérica count-up suave en tarjetas KPI del Dashboard.
 */
function initCountUp() {
    const elements = document.querySelectorAll('[data-countup]');
    if (elements.length === 0) return;

    const duration = 550;
    const formatNum = (n) => Math.round(n).toLocaleString('es-VE');

    elements.forEach((el) => {
        const target = parseInt(el.getAttribute('data-countup') || '0', 10);
        if (Number.isNaN(target) || target <= 0) {
            el.textContent = formatNum(0);
            return;
        }

        const startTime = performance.now();
        const step = (now) => {
            const progress = Math.min((now - startTime) / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 3);
            el.textContent = formatNum(target * eased);
            if (progress < 1) {
                requestAnimationFrame(step);
            } else {
                el.textContent = formatNum(target);
            }
        };
        requestAnimationFrame(step);
    });
}

/**
 * Alternar entre Vista Tabla (predeterminada) y Vista Galería en /monedas con persistencia.
 */
function initMonedasViewToggle() {
    const buttons = document.querySelectorAll('[data-monedas-view]');
    const galleryEl = document.getElementById('monedasGalleryView');
    const tableEl = document.getElementById('monedasTableView');

    // Envío automático al cambiar Ordenar por / Mostrar por página
    document.querySelectorAll('[data-auto-submit]').forEach((select) => {
        select.addEventListener('change', () => {
            const form = select.closest('form');
            if (form) form.submit();
        });
    });

    if (buttons.length === 0 || !galleryEl || !tableEl) return;

    const applyView = (view) => {
        const isGallery = view === 'galeria';
        tableEl.classList.toggle('d-none', isGallery);
        galleryEl.classList.toggle('d-none', !isGallery);

        buttons.forEach((btn) => {
            const active = btn.getAttribute('data-monedas-view') === (isGallery ? 'galeria' : 'tabla');
            btn.classList.toggle('btn-cs-navy', active);
            btn.classList.toggle('text-muted', !active);
        });
    };

    let savedView = 'tabla';
    try {
        const stored = localStorage.getItem('cs_monedas_view_v2');
        if (stored === 'tabla' || stored === 'galeria') savedView = stored;
    } catch (_) {
        // Ignorar
    }

    applyView(savedView);

    buttons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const view = btn.getAttribute('data-monedas-view') || 'tabla';
            applyView(view);
            try {
                localStorage.setItem('cs_monedas_view_v2', view);
            } catch (_) {
                // Ignorar
            }
        });
    });
}

/**
 * Zonas interactivas Drag & Drop para fotografías de Anverso y Reverso.
 */
function initDropzones() {
    document.querySelectorAll('[data-dropzone]').forEach((zone) => {
        const inputId = zone.getAttribute('data-input-id');
        const input = inputId ? document.getElementById(inputId) : null;
        if (!input) return;

        zone.addEventListener('click', (event) => {
            if (event.target.closest('[data-dropzone-actions]')) return;
            input.click();
        });

        ['dragenter', 'dragover'].forEach((evtName) => {
            zone.addEventListener(evtName, (event) => {
                event.preventDefault();
                event.stopPropagation();
                zone.classList.add('is-dragover');
            });
        });

        ['dragleave', 'drop'].forEach((evtName) => {
            zone.addEventListener(evtName, (event) => {
                event.preventDefault();
                event.stopPropagation();
                zone.classList.remove('is-dragover');
            });
        });

        zone.addEventListener('drop', (event) => {
            const files = event.dataTransfer ? event.dataTransfer.files : null;
            if (!files || files.length === 0) return;

            try {
                const dt = new DataTransfer();
                dt.items.add(files[0]);
                input.files = dt.files;
                input.dispatchEvent(new Event('change', { bubbles: true }));
            } catch (_) {
                // Fallback en navegadores muy antiguos
            }
        });
    });

    document.querySelectorAll('[data-dropzone-browse]').forEach((btn) => {
        btn.addEventListener('click', (event) => {
            event.stopPropagation();
            const inputId = btn.getAttribute('data-dropzone-browse');
            const input = inputId ? document.getElementById(inputId) : null;
            if (input) input.click();
        });
    });

    document.querySelectorAll('[data-dropzone-clear]').forEach((btn) => {
        btn.addEventListener('click', (event) => {
            event.stopPropagation();
            const inputId = btn.getAttribute('data-dropzone-clear');
            const previewId = btn.getAttribute('data-preview-id');
            const input = inputId ? document.getElementById(inputId) : null;
            const imgEl = previewId ? document.getElementById(previewId) : null;
            const placeholderEl = previewId
                ? document.querySelector(`[data-preview-placeholder="${previewId}"]`)
                : null;
            const actionsEl = previewId
                ? document.querySelector(`[data-dropzone-actions="${previewId}"]`)
                : null;

            if (input) input.value = '';
            if (imgEl) {
                imgEl.src = '';
                imgEl.classList.add('d-none');
            }
            if (placeholderEl) placeholderEl.classList.remove('d-none');
            if (actionsEl) actionsEl.classList.add('d-none');

            // Si existe el checkbox de eliminar foto en edición, marcarlo automáticamente
            const removeCheckboxId = inputId === 'imagen_anverso' ? 'eliminar_anverso' : 'eliminar_reverso';
            const removeCheckbox = document.getElementById(removeCheckboxId);
            if (removeCheckbox) removeCheckbox.checked = true;
        });
    });
}

/**
 * Selector interactivo Ambos / Anverso / Reverso en la vitrina de ficha de moneda.
 */
function initCoinShowcase() {
    const buttons = document.querySelectorAll('[data-showcase-tab]');
    const container = document.getElementById('coinShowcaseContainer');
    if (buttons.length === 0 || !container) return;

    const anversoPane = container.querySelector('[data-showcase-pane="anverso"]');
    const reversoPane = container.querySelector('[data-showcase-pane="reverso"]');
    if (!anversoPane || !reversoPane) return;

    buttons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const mode = btn.getAttribute('data-showcase-tab') || 'both';

            buttons.forEach((b) => {
                const isActive = b === btn;
                b.classList.toggle('btn-cs-navy', isActive);
                b.classList.toggle('btn-cs-outline-navy', !isActive);
            });

            if (mode === 'anverso') {
                anversoPane.className = 'col-12';
                reversoPane.className = 'col-12 d-none';
            } else if (mode === 'reverso') {
                anversoPane.className = 'col-12 d-none';
                reversoPane.className = 'col-12';
            } else {
                anversoPane.className = 'col-6';
                reversoPane.className = 'col-6';
            }
        });
    });
}

/**
 * Modal de confirmación Bootstrap 5 reutilizable (reemplaza confirm() nativo).
 */
function initConfirmModal() {
    const modalEl = document.getElementById('csConfirmModal');
    const messageEl = document.getElementById('csConfirmModalMessage');
    const acceptBtn = document.getElementById('csConfirmModalAccept');
    if (!modalEl || !messageEl || !acceptBtn || typeof bootstrap === 'undefined') return;

    const modal = new bootstrap.Modal(modalEl);
    let pendingForm = null;

    document.querySelectorAll('form[data-confirm-message]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (form.dataset.confirmed === '1') {
                form.dataset.confirmed = '0';
                return;
            }
            event.preventDefault();
            pendingForm = form;
            messageEl.textContent = form.getAttribute('data-confirm-message') || '¿Confirmas esta acción?';
            modal.show();
        });
    });

    acceptBtn.addEventListener('click', () => {
        if (!pendingForm) return;
        const formToSubmit = pendingForm;
        pendingForm = null;
        formToSubmit.dataset.confirmed = '1';
        modal.hide();
        formToSubmit.submit();
    });
}

/**
 * Selector unificado con búsqueda integrada (Tom Select) para País y Álbum.
 * Convierte la opción vacía en placeholder real, limpia el campo al teclear
 * y dispara 'change' para mantener intacto el autorrelleno del símbolo de moneda.
 */
function initTomSelects() {
    if (typeof TomSelect === 'undefined') return;

    document.querySelectorAll('select.js-select-pais, select.js-select-album').forEach((selectEl) => {
        if (selectEl.tomselect) return;

        const isPais = selectEl.classList.contains('js-select-pais');
        const allowClear = selectEl.getAttribute('data-allow-clear') === 'true' || !selectEl.required;

        // Extraer placeholder de data-placeholder o del <option value=""> y vaciar su texto
        const emptyOpt = selectEl.querySelector('option[value=""]');
        const emptyText = emptyOpt ? emptyOpt.textContent.trim() : '';
        const placeholder = (selectEl.getAttribute('data-placeholder') || emptyText || 'Seleccionar...').trim();
        if (emptyOpt) {
            emptyOpt.textContent = '';
        }

        // Capturar metadatos ISO de los <option> originales antes de inicializar Tom Select
        const isoMap = {};
        Array.from(selectEl.options).forEach((opt) => {
            if (opt.value) {
                isoMap[opt.value] = (opt.getAttribute('data-iso') || '').trim();
            }
        });

        const plugins = {};
        if (allowClear) {
            plugins.clear_button = { title: 'Limpiar selección' };
        }

        const ts = new TomSelect(selectEl, {
            allowEmptyOption: false,
            create: false,
            selectOnTab: true,
            openOnFocus: true,
            maxOptions: 250,
            placeholder,
            plugins,
            searchField: isPais ? ['text', 'iso'] : ['text'],
            sortField: [{ field: '$order' }],
            onInitialize() {
                if (isPais) {
                    Object.keys(this.options).forEach((val) => {
                        if (isoMap[val]) {
                            this.options[val].iso = isoMap[val];
                        }
                    });
                }
            },
            onType(str) {
                this.wrapper.classList.toggle('cs-ts-typing', Boolean(str && str.length > 0));
            },
            onItemAdd() {
                this.wrapper.classList.remove('cs-ts-typing');
            },
            onClear() {
                this.wrapper.classList.remove('cs-ts-typing');
            },
            onDropdownClose() {
                this.wrapper.classList.remove('cs-ts-typing');
            },
            onChange() {
                selectEl.dispatchEvent(new Event('change', { bubbles: true }));
            },
            render: {
                option(data, escape) {
                    const rawIso = isPais && (data.iso || isoMap[data.value]) ? String(data.iso || isoMap[data.value]).trim() : '';
                    const isoLower = /^[a-zA-Z]{2}$/.test(rawIso) ? rawIso.toLowerCase() : '';
                    const isoUpper = rawIso ? rawIso.toUpperCase() : '';
                    const flagHtml = isoLower
                        ? `<span class="fi fi-${escape(isoLower)} cs-flag cs-flag-sm me-2" aria-hidden="true"></span>`
                        : (isPais ? '<i class="bi bi-globe2 text-muted me-2" aria-hidden="true"></i>' : '');
                    const isoHtml = isoUpper ? `<span class="ts-iso-pill">${escape(isoUpper)}</span>` : '';
                    return `<div class="d-flex align-items-center justify-content-between gap-2"><span class="d-inline-flex align-items-center text-truncate">${flagHtml}<span class="text-truncate">${escape(data.text)}</span></span>${isoHtml}</div>`;
                },
                item(data, escape) {
                    const rawIso = isPais && (data.iso || isoMap[data.value]) ? String(data.iso || isoMap[data.value]).trim() : '';
                    const isoLower = /^[a-zA-Z]{2}$/.test(rawIso) ? rawIso.toLowerCase() : '';
                    const isoUpper = rawIso ? rawIso.toUpperCase() : '';
                    const flagHtml = isoLower
                        ? `<span class="fi fi-${escape(isoLower)} cs-flag cs-flag-sm me-2" aria-hidden="true"></span>`
                        : '';
                    const isoText = isoUpper ? ` <span class="text-muted small">(${escape(isoUpper)})</span>` : '';
                    return `<div class="d-inline-flex align-items-center">${flagHtml}<span>${escape(data.text)}${isoText}</span></div>`;
                },
                no_results() {
                    return '<div class="no-results p-2 text-muted small">No se encontraron coincidencias</div>';
                },
            },
        });

        // Sincronizar clase is-invalid si falla la validación del formulario
        const form = selectEl.closest('form');
        if (form) {
            form.addEventListener('submit', () => {
                if (selectEl.classList.contains('is-invalid')) {
                    ts.wrapper.classList.add('is-invalid');
                } else {
                    ts.wrapper.classList.remove('is-invalid');
                }
            });
        }
    });
}

/**
 * Atajo de teclado '/' para enfocar el buscador global de la barra superior.
 */
function initGlobalSearchShortcut() {
    const input = document.getElementById('globalSearchInput');
    if (!input) return;

    document.addEventListener('keydown', (event) => {
        if (event.key !== '/' || event.ctrlKey || event.metaKey || event.altKey) return;
        const tag = (event.target && event.target.tagName) ? event.target.tagName.toLowerCase() : '';
        if (tag === 'input' || tag === 'textarea' || tag === 'select' || (event.target && event.target.isContentEditable)) {
            return;
        }
        event.preventDefault();
        input.focus();
        input.select();
    });
}
