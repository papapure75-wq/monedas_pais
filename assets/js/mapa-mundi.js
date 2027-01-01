'use strict';

/**
 * Mapa Mundi Interactivo 100 % Local / Offline (D3 v7 + TopoJSON Client v3 + world-atlas 50m).
 */
document.addEventListener('DOMContentLoaded', () => {
    const dataScript = document.getElementById('worldMapDataJson');
    const stageEl = document.getElementById('worldMapStage');
    const svgContainer = document.getElementById('worldMapSvgContainer');

    if (!dataScript || !stageEl || !svgContainer || typeof d3 === 'undefined' || typeof topojson === 'undefined') {
        return;
    }

    let config;
    try {
        config = JSON.parse(dataScript.textContent || '{}');
    } catch (_) {
        return;
    }

    const paises = Array.isArray(config.paises) ? config.paises : [];
    const continentesStats = config.continentes || {};
    const globalStats = config.globalStats || {};

    // Mover offcanvas al body para evitar conflictos de stacking context (incluso con fullscreen)
    const offcanvasEl = document.getElementById('mapaPaisOffcanvas');
    if (offcanvasEl && offcanvasEl.parentElement !== document.body) {
        document.body.appendChild(offcanvasEl);
    }
    const bsOffcanvas = (offcanvasEl && typeof bootstrap !== 'undefined')
        ? new bootstrap.Offcanvas(offcanvasEl)
        : null;

    // Índices rápidos por id y por código ISO numérico (3 dígitos)
    const paisById = new Map();
    const paisByIsoNum = new Map();
    let maxPiezas = 1;

    paises.forEach((p) => {
        p.norm = normalizeStr(`${p.nombre} ${p.iso} ${p.continente} ${p.moneda_oficial} ${p.codigo_moneda}`);
        paisById.set(Number(p.id), p);
        if (p.iso_num) {
            paisByIsoNum.set(String(p.iso_num).padStart(3, '0'), p);
        }
        if (p.piezas > maxPiezas) {
            maxPiezas = p.piezas;
        }
    });

    // Alias históricos en world-atlas: Curazao (531) y Sint Maarten (534) -> Antillas Holandesas (530)
    const antillas = paisByIsoNum.get('530');
    if (antillas) {
        if (!paisByIsoNum.has('531')) paisByIsoNum.set('531', antillas);
        if (!paisByIsoNum.has('534')) paisByIsoNum.set('534', antillas);
    }

    // Estado de interfaz
    let activeContinent = 'ALL';
    let explorerFilter = 'all';
    let explorerQuery = '';
    let selectedPaisId = null;
    let showStars = true;
    let showLabels = true;
    let currentZoomTransform = d3.zoomIdentity;
    let currentZoomK = 1;
    let labelItems = [];
    const detailCache = new Map();
    const featureByPaisId = new Map();

    // Escala de azul marino según cantidad de piezas
    const ownedColor = (piezas) => {
        if (piezas <= 0) return '#E2EAF2';
        const ratio = Math.log1p(piezas) / Math.log1p(Math.max(5, maxPiezas));
        return d3.interpolateRgb('#244D7D', '#0F2238')(Math.min(1, Math.max(0.12, ratio)));
    };

    // Dimensiones internas del lienzo SVG (proyección Natural Earth 1)
    const VIEW_W = 960;
    const VIEW_H = 500;

    const projection = d3.geoNaturalEarth1()
        .scale(174)
        .translate([VIEW_W / 2, VIEW_H / 2 + 12]);

    const geoPath = d3.geoPath().projection(projection);

    const svg = d3.select(svgContainer)
        .append('svg')
        .attr('viewBox', `0 0 ${VIEW_W} ${VIEW_H}`)
        .attr('preserveAspectRatio', 'xMidYMid meet')
        .attr('class', 'cs-world-svg')
        .attr('role', 'img')
        .attr('aria-label', 'Mapa Mundi interactivo de la colección de monedas');

    // Definición de sombra luminosa sutil para estrellas doradas
    const defs = svg.append('defs');
    const glow = defs.append('filter')
        .attr('id', 'csStarGlow')
        .attr('x', '-40%')
        .attr('y', '-40%')
        .attr('width', '180%')
        .attr('height', '180%');
    glow.append('feDropShadow')
        .attr('dx', 0)
        .attr('dy', 0.6)
        .attr('stdDeviation', 1.1)
        .attr('flood-color', '#0F2238')
        .attr('flood-opacity', 0.42);

    const mapRoot = svg.append('g').attr('class', 'cs-map-root');

    // Esfera oceánica y retícula geográfica tenue
    mapRoot.append('path')
        .datum({ type: 'Sphere' })
        .attr('class', 'cs-map-sphere')
        .attr('d', geoPath);

    mapRoot.append('path')
        .datum(d3.geoGraticule10())
        .attr('class', 'cs-map-graticule')
        .attr('d', geoPath);

    const countriesLayer = mapRoot.append('g').attr('class', 'cs-map-countries');
    const bordersLayer = mapRoot.append('g').attr('class', 'cs-map-borders');
    const starsLayer = mapRoot.append('g').attr('class', 'cs-map-stars');
    const labelsLayer = mapRoot.append('g').attr('class', 'cs-map-labels');

    // Comportamiento de zoom y paneo suave
    const zoom = d3.zoom()
        .scaleExtent([1, 14])
        .translateExtent([[-80, -60], [VIEW_W + 80, VIEW_H + 60]])
        .on('zoom', (event) => {
            currentZoomTransform = event.transform;
            currentZoomK = event.transform.k;
            mapRoot.attr('transform', event.transform);
            countriesLayer.selectAll('path.cs-country-path')
                .attr('stroke-width', (d) => {
                    const p = d.pais;
                    const isSel = p && Number(p.id) === selectedPaisId;
                    return (isSel ? 1.5 : 0.55) / currentZoomK;
                });
            bordersLayer.selectAll('path')
                .attr('stroke-width', 0.45 / currentZoomK);
            updateStarsScale();
            updateLabelsLayout();
        });

    svg.call(zoom).on('dblclick.zoom', null);

    // Estrella SVG de 5 puntas centrada en (0, 0)
    const starPathD = buildStarPath(5, 6.2, 2.75);

    function updateStarsScale() {
        const inv = 1 / Math.sqrt(currentZoomK);
        starsLayer.selectAll('g.cs-star-marker')
            .attr('transform', (d) => `translate(${d.proj[0]},${d.proj[1]}) scale(${inv})`);
    }

    // Tooltip flotante
    const tooltipEl = document.getElementById('worldMapTooltip');

    function showTooltip(event, pais, fallbackName) {
        if (!tooltipEl) return;

        if (!pais) {
            if (!fallbackName) {
                hideTooltip();
                return;
            }
            tooltipEl.innerHTML = `
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-globe2 text-muted"></i>
                    <span class="fw-bold text-navy small">${escapeHtml(fallbackName)}</span>
                </div>
            `;
        } else {
            const flagHtml = pais.iso_lower
                ? `<span class="fi fi-${escapeHtml(pais.iso_lower)} cs-flag cs-flag-md"></span>`
                : '<i class="bi bi-globe2 text-muted"></i>';
            const badgeHtml = pais.registros > 0
                ? `<span class="badge rounded-pill badge-cs-gold cs-tabular">${formatInt(pais.piezas)} ${pais.piezas === 1 ? 'moneda' : 'monedas'}${pais.repetidas > 0 ? ` (${formatInt(pais.repetidas)} rep.)` : ''}</span>`
                : '<span class="badge rounded-pill bg-light text-muted border">Aún sin monedas</span>';

            tooltipEl.innerHTML = `
                <div class="d-flex align-items-center gap-2 mb-1">
                    ${flagHtml}
                    <div class="lh-sm">
                        <div class="fw-bold text-navy small">${escapeHtml(pais.nombre)}</div>
                        <div class="text-muted" style="font-size: 0.7rem;">${escapeHtml(pais.continente || '')}${pais.iso ? ` · ${escapeHtml(pais.iso)}` : ''}</div>
                    </div>
                </div>
                <div>${badgeHtml}</div>
            `;
        }

        tooltipEl.classList.remove('d-none');
        positionTooltip(event);
    }

    function positionTooltip(event) {
        if (!tooltipEl || tooltipEl.classList.contains('d-none')) return;
        const rect = stageEl.getBoundingClientRect();
        const relX = event.clientX - rect.left;
        const relY = event.clientY - rect.top;
        const ttW = tooltipEl.offsetWidth || 190;
        const ttH = tooltipEl.offsetHeight || 64;

        let left = relX + 14;
        let top = relY - ttH - 10;

        if (left + ttW > rect.width - 10) {
            left = Math.max(10, relX - ttW - 14);
        }
        if (top < 10) {
            top = Math.min(rect.height - ttH - 10, relY + 16);
        }

        tooltipEl.style.left = `${left}px`;
        tooltipEl.style.top = `${top}px`;
    }

    function hideTooltip() {
        if (tooltipEl) tooltipEl.classList.add('d-none');
    }

    // Cargar geometría mundial 100 % local
    const loadingEl = document.getElementById('worldMapLoading');

    d3.json(config.topoJsonUrl)
        .then((worldTopo) => {
            if (loadingEl) loadingEl.classList.add('d-none');

            const geoCollection = topojson.feature(worldTopo, worldTopo.objects.countries);
            const features = geoCollection.features || [];

            features.forEach((feat) => {
                const rawId = feat.id !== undefined && feat.id !== null ? String(feat.id).padStart(3, '0') : '';
                const matched = rawId ? paisByIsoNum.get(rawId) || null : null;
                feat.pais = matched;
                if (matched && !featureByPaisId.has(Number(matched.id))) {
                    featureByPaisId.set(Number(matched.id), feat);
                }
            });

            // Dibujar polígonos de países
            countriesLayer.selectAll('path.cs-country-path')
                .data(features)
                .join('path')
                .attr('class', (d) => {
                    const classes = ['cs-country-path'];
                    if (d.pais) {
                        classes.push('is-clickable');
                        classes.push(d.pais.registros > 0 ? 'is-owned' : 'is-empty');
                    }
                    return classes.join(' ');
                })
                .attr('data-pais-id', (d) => (d.pais ? d.pais.id : ''))
                .attr('d', geoPath)
                .attr('fill', (d) => (d.pais ? ownedColor(d.pais.piezas) : '#E6ECF3'))
                .attr('stroke', '#FFFFFF')
                .attr('stroke-width', 0.55)
                .on('mouseenter', function (event, d) {
                    if (d.pais) {
                        d3.select(this)
                            .raise()
                            .attr('stroke', '#C5A059')
                            .attr('stroke-width', 1.4 / currentZoomK);
                    }
                    showTooltip(event, d.pais, d.properties ? d.properties.name : '');
                })
                .on('mousemove', (event) => {
                    positionTooltip(event);
                })
                .on('mouseleave', function (_event, d) {
                    const isSel = d.pais && Number(d.pais.id) === selectedPaisId;
                    d3.select(this)
                        .attr('stroke', isSel ? '#C5A059' : '#FFFFFF')
                        .attr('stroke-width', (isSel ? 1.5 : 0.55) / currentZoomK);
                    hideTooltip();
                })
                .on('click', (event, d) => {
                    event.stopPropagation();
                    if (d.pais) {
                        selectAndOpenPais(d.pais, { fly: false });
                    }
                });

            // Dibujar estrellas doradas sobre cada país con al menos 1 moneda
            const starData = paises
                .filter((p) => p.registros > 0 && p.lat !== null && p.lng !== null)
                .map((p) => {
                    const proj = projection([Number(p.lng), Number(p.lat)]);
                    return proj ? { pais: p, proj } : null;
                })
                .filter(Boolean);

            const starGroups = starsLayer.selectAll('g.cs-star-marker')
                .data(starData, (d) => d.pais.id)
                .join('g')
                .attr('class', 'cs-star-marker')
                .attr('transform', (d) => `translate(${d.proj[0]},${d.proj[1]})`)
                .style('cursor', 'pointer')
                .on('mouseenter', (event, d) => {
                    showTooltip(event, d.pais, d.pais.nombre);
                })
                .on('mousemove', (event) => {
                    positionTooltip(event);
                })
                .on('mouseleave', () => {
                    hideTooltip();
                })
                .on('click', (event, d) => {
                    event.stopPropagation();
                    selectAndOpenPais(d.pais, { fly: true });
                });

            starGroups.append('circle')
                .attr('class', 'cs-star-pulse')
                .attr('r', 7.5);

            starGroups.append('path')
                .attr('class', 'cs-star-shape')
                .attr('d', starPathD)
                .attr('filter', 'url(#csStarGlow)');

            // Construir etiquetas de nombres para todos los países (centroide del polígono principal o coordenadas)
            const starPosByPaisId = new Map();
            starData.forEach((sd) => starPosByPaisId.set(Number(sd.pais.id), sd.proj));

            labelItems = paises.map((p) => {
                const pid = Number(p.id);
                const feat = featureByPaisId.get(pid) || null;
                let anchor = null;
                let mainArea = 0;

                if (feat) {
                    const best = computeMainPolygonCentroidAndArea(feat, geoPath);
                    if (best) {
                        anchor = best.centroid;
                        mainArea = best.area;
                    }
                }

                if ((!anchor || Number.isNaN(anchor[0]) || Number.isNaN(anchor[1])) && p.lng !== null && p.lat !== null) {
                    anchor = projection([Number(p.lng), Number(p.lat)]);
                }

                if (!anchor || Number.isNaN(anchor[0]) || Number.isNaN(anchor[1])) {
                    return null;
                }

                // Si el país tiene estrella dorada, anclar debajo de su estrella cuando estén próximos para que formen un par limpio
                const starProj = starPosByPaisId.get(pid) || null;
                let hasNearbyStar = false;
                if (starProj) {
                    const dist = Math.hypot(anchor[0] - starProj[0], anchor[1] - starProj[1]);
                    if (dist < 52) {
                        anchor = [starProj[0], starProj[1]];
                        hasNearbyStar = true;
                    }
                }

                return {
                    pais: p,
                    id: pid,
                    label: p.nombre,
                    charLen: p.nombre.length,
                    x: anchor[0],
                    y: anchor[1],
                    area: mainArea,
                    owned: p.registros > 0,
                    starProj,
                    hasNearbyStar,
                    el: null,
                };
            }).filter(Boolean);

            // Orden de prioridad visual: seleccionados -> con monedas (mayor área/piezas) -> mayor superficie geográfica
            labelItems.sort((a, b) => {
                if (a.owned !== b.owned) return a.owned ? -1 : 1;
                if (a.owned && b.owned && b.area !== a.area) return b.area - a.area;
                return b.area - a.area;
            });

            labelsLayer.selectAll('text.cs-country-label')
                .data(labelItems, (d) => d.id)
                .join('text')
                .attr('class', (d) => `cs-country-label ${d.owned ? 'is-owned' : 'is-empty'}`)
                .attr('text-anchor', 'middle')
                .attr('dominant-baseline', 'central')
                .text((d) => d.label)
                .each(function (d) {
                    d.el = this;
                })
                .on('mouseenter', (event, d) => {
                    showTooltip(event, d.pais, d.pais.nombre);
                })
                .on('mousemove', (event) => {
                    positionTooltip(event);
                })
                .on('mouseleave', () => {
                    hideTooltip();
                })
                .on('click', (event, d) => {
                    event.stopPropagation();
                    selectAndOpenPais(d.pais, { fly: false });
                });

            updateLabelsLayout();
        })
        .catch(() => {
            if (loadingEl) {
                loadingEl.innerHTML = '<span class="small text-danger"><i class="bi bi-exclamation-triangle me-1"></i>No se pudo cargar la cartografía local.</span>';
            }
        });

    // Presets geográficos por continente (cajas [lngMin, latMin, lngMax, latMax])
    const continentGeoBoxes = {
        'América': [[-155, -56], [-32, 70]],
        'Europa': [[-24, 35], [46, 70]],
        'Asia': [[26, -11], [148, 60]],
        'África': [[-19, -36], [53, 38]],
        'Oceanía': [[111, -47], [179.5, 16]],
    };

    function flyToContinent(contName) {
        if (contName === 'ALL' || !continentGeoBoxes[contName]) {
            svg.transition()
                .duration(750)
                .ease(d3.easeCubicInOut)
                .call(zoom.transform, d3.zoomIdentity);
            return;
        }

        const [[lng0, lat0], [lng1, lat1]] = continentGeoBoxes[contName];
        const samplePoints = [
            [lng0, lat0], [lng1, lat0], [lng0, lat1], [lng1, lat1],
            [(lng0 + lng1) / 2, lat0], [(lng0 + lng1) / 2, lat1],
            [lng0, (lat0 + lat1) / 2], [lng1, (lat0 + lat1) / 2],
        ];

        let minX = Infinity;
        let minY = Infinity;
        let maxX = -Infinity;
        let maxY = -Infinity;

        samplePoints.forEach((pt) => {
            const pr = projection(pt);
            if (!pr) return;
            if (pr[0] < minX) minX = pr[0];
            if (pr[1] < minY) minY = pr[1];
            if (pr[0] > maxX) maxX = pr[0];
            if (pr[1] > maxY) maxY = pr[1];
        });

        const dx = Math.max(20, maxX - minX);
        const dy = Math.max(20, maxY - minY);
        const cx = (minX + maxX) / 2;
        const cy = (minY + maxY) / 2;

        const scale = Math.max(1.2, Math.min(7.5, 0.86 / Math.max(dx / VIEW_W, dy / VIEW_H)));
        const tx = VIEW_W / 2 - scale * cx;
        const ty = VIEW_H / 2 - scale * cy;

        svg.transition()
            .duration(750)
            .ease(d3.easeCubicInOut)
            .call(zoom.transform, d3.zoomIdentity.translate(tx, ty).scale(scale));
    }

    function flyToPais(pais) {
        const feat = featureByPaisId.get(Number(pais.id));
        let targetScale = 6.2;
        let cx = null;
        let cy = null;

        if (feat) {
            const bounds = geoPath.bounds(feat);
            const dx = bounds[1][0] - bounds[0][0];
            const dy = bounds[1][1] - bounds[0][1];

            // Si cruza el antimeridiano o tiene territorios ultramarinos muy dispersos (ej. Rusia, Francia, EE.UU.)
            if (dx > 0 && dy > 0 && dx < VIEW_W * 0.52) {
                cx = (bounds[0][0] + bounds[1][0]) / 2;
                cy = (bounds[0][1] + bounds[1][1]) / 2;
                targetScale = Math.max(2.2, Math.min(9.5, 0.52 / Math.max(dx / VIEW_W, dy / VIEW_H)));
            }
        }

        if (cx === null || cy === null) {
            if (pais.lng !== null && pais.lat !== null) {
                const pr = projection([Number(pais.lng), Number(pais.lat)]);
                if (pr) {
                    cx = pr[0];
                    cy = pr[1];
                    targetScale = feat ? 3.5 : 7.0;
                }
            }
        }

        if (cx === null || cy === null) return;

        const tx = VIEW_W / 2 - targetScale * cx;
        const ty = VIEW_H / 2 - targetScale * cy;

        svg.transition()
            .duration(750)
            .ease(d3.easeCubicInOut)
            .call(zoom.transform, d3.zoomIdentity.translate(tx, ty).scale(targetScale));
    }

    function highlightSelectedPolygon(paisId) {
        selectedPaisId = Number(paisId);
        countriesLayer.selectAll('path.cs-country-path')
            .classed('is-selected', (d) => Boolean(d.pais && Number(d.pais.id) === selectedPaisId))
            .attr('stroke', (d) => (d.pais && Number(d.pais.id) === selectedPaisId ? '#C5A059' : '#FFFFFF'))
            .attr('stroke-width', (d) => ((d.pais && Number(d.pais.id) === selectedPaisId ? 1.6 : 0.55) / currentZoomK));

        labelsLayer.selectAll('text.cs-country-label')
            .classed('is-selected', (d) => d.id === selectedPaisId);
        updateLabelsLayout();

        document.querySelectorAll('[data-explorer-pais-id]').forEach((rowEl) => {
            const isSel = Number(rowEl.getAttribute('data-explorer-pais-id')) === selectedPaisId;
            rowEl.classList.toggle('is-selected', isSel);
        });
    }

    function selectAndOpenPais(pais, opts = { fly: true }) {
        if (!pais) return;
        highlightSelectedPolygon(pais.id);
        if (opts.fly) {
            flyToPais(pais);
        }
        openPaisOffcanvas(pais);
    }

    // =========================================================================
    // Barra de Continentes + Panel Explorador de Continente
    // =========================================================================
    const continentBtns = document.querySelectorAll('[data-map-continent]');
    const explorerTitleEl = document.getElementById('explorerContinentTitle');
    const explorerBadgeEl = document.getElementById('explorerContinentBadge');
    const explorerBarEl = document.getElementById('explorerContinentBar');
    const explorerTabs = document.querySelectorAll('[data-explorer-filter]');
    const explorerSearchInput = document.getElementById('explorerSearchInput');
    const explorerListEl = document.getElementById('explorerCountriesList');
    const expCountAll = document.getElementById('expCountAll');
    const expCountOwned = document.getElementById('expCountOwned');
    const expCountMissing = document.getElementById('expCountMissing');

    function renderExplorer() {
        if (!explorerListEl) return;

        // Actualizar cabecera y progreso del continente
        if (activeContinent === 'ALL') {
            const c = Number(globalStats.paises_conquistados || 0);
            const t = Number(globalStats.total_paises || paises.length);
            const pct = Number(globalStats.porcentaje_mundial || 0);
            if (explorerTitleEl) explorerTitleEl.textContent = 'Todo el Mundo';
            if (explorerBadgeEl) explorerBadgeEl.textContent = `${c} / ${t} (${formatPct(pct)}%)`;
            if (explorerBarEl) explorerBarEl.style.width = `${Math.min(100, Math.max(0, pct))}%`;
        } else {
            const st = continentesStats[activeContinent] || { conquistados: 0, total: 0, porcentaje: 0 };
            if (explorerTitleEl) explorerTitleEl.textContent = activeContinent;
            if (explorerBadgeEl) explorerBadgeEl.textContent = `${st.conquistados} / ${st.total} (${formatPct(st.porcentaje)}%)`;
            if (explorerBarEl) explorerBarEl.style.width = `${Math.min(100, Math.max(0, st.porcentaje))}%`;
        }

        // Filtrar países por continente activo
        const scopeList = activeContinent === 'ALL'
            ? paises
            : paises.filter((p) => p.continente === activeContinent);

        const ownedInScope = scopeList.filter((p) => p.registros > 0).length;
        const missingInScope = scopeList.length - ownedInScope;

        if (expCountAll) expCountAll.textContent = String(scopeList.length);
        if (expCountOwned) expCountOwned.textContent = String(ownedInScope);
        if (expCountMissing) expCountMissing.textContent = String(missingInScope);

        const q = normalizeStr(explorerQuery);
        const filtered = scopeList
            .filter((p) => {
                if (explorerFilter === 'owned' && p.registros <= 0) return false;
                if (explorerFilter === 'missing' && p.registros > 0) return false;
                if (q !== '' && !p.norm.includes(q)) return false;
                return true;
            })
            .sort((a, b) => {
                // Primero los que tienen monedas (mayor cantidad primero) cuando estamos en "Todos" o "Con monedas"
                if ((b.registros > 0) !== (a.registros > 0)) {
                    return b.registros > 0 ? 1 : -1;
                }
                if (a.registros > 0 && b.registros > 0 && b.piezas !== a.piezas) {
                    return b.piezas - a.piezas;
                }
                return a.nombre.localeCompare(b.nombre, 'es');
            });

        if (filtered.length === 0) {
            explorerListEl.innerHTML = `
                <div class="text-center py-5 px-3 text-muted small">
                    <i class="bi bi-globe2 fs-3 text-gold d-block mb-2 opacity-50"></i>
                    No hay países que coincidan con este filtro.
                </div>
            `;
            return;
        }

        explorerListEl.innerHTML = filtered.map((p) => {
            const flagHtml = p.iso_lower
                ? `<span class="fi fi-${escapeHtml(p.iso_lower)} cs-flag cs-flag-md"></span>`
                : '<i class="bi bi-globe2 text-muted"></i>';
            const hasCoins = p.registros > 0;
            const isSel = Number(p.id) === selectedPaisId;

            const rightHtml = hasCoins
                ? `<span class="d-inline-flex align-items-center gap-1 flex-shrink-0">
                        <span class="text-gold" title="País en tu colección">★</span>
                        <span class="badge rounded-pill badge-cs-navy cs-tabular">${formatInt(p.piezas)} ${p.piezas === 1 ? 'pza' : 'pzas'}</span>
                   </span>`
                : '<span class="badge rounded-pill bg-light text-muted border fw-normal flex-shrink-0" style="font-size: 0.7rem;">Faltante</span>';

            return `
                <button
                    type="button"
                    class="cs-explorer-item ${hasCoins ? 'is-owned' : ''} ${isSel ? 'is-selected' : ''}"
                    data-explorer-pais-id="${Number(p.id)}"
                >
                    <span class="d-inline-flex align-items-center gap-2 min-w-0">
                        ${flagHtml}
                        <span class="text-start min-w-0">
                            <span class="d-block fw-semibold text-navy small text-truncate">${escapeHtml(p.nombre)}</span>
                            <span class="d-block text-muted" style="font-size: 0.69rem;">
                                ${escapeHtml(p.continente)}${p.iso ? ` · ${escapeHtml(p.iso)}` : ''}${p.simbolo_moneda ? ` · ${escapeHtml(p.simbolo_moneda)}` : ''}
                            </span>
                        </span>
                    </span>
                    ${rightHtml}
                </button>
            `;
        }).join('');

        explorerListEl.querySelectorAll('[data-explorer-pais-id]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const pid = Number(btn.getAttribute('data-explorer-pais-id'));
                const targetPais = paisById.get(pid);
                if (targetPais) {
                    selectAndOpenPais(targetPais, { fly: true });
                }
            });
        });
    }

    continentBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            activeContinent = btn.getAttribute('data-map-continent') || 'ALL';
            continentBtns.forEach((other) => {
                const isAct = other === btn;
                other.classList.toggle('is-active', isAct);
                other.setAttribute('aria-selected', isAct ? 'true' : 'false');
            });
            flyToContinent(activeContinent);
            renderExplorer();
        });
    });

    explorerTabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            explorerFilter = tab.getAttribute('data-explorer-filter') || 'all';
            explorerTabs.forEach((other) => other.classList.toggle('is-active', other === tab));
            renderExplorer();
        });
    });

    if (explorerSearchInput) {
        explorerSearchInput.addEventListener('input', () => {
            explorerQuery = explorerSearchInput.value.trim();
            renderExplorer();
        });
    }

    renderExplorer();

    // =========================================================================
    // Controles Flotantes sobre el Mapa (Buscador rápido, Zoom, Estrellas, Fullscreen)
    // =========================================================================
    const btnZoomIn = document.getElementById('btnMapZoomIn');
    const btnZoomOut = document.getElementById('btnMapZoomOut');
    const btnReset = document.getElementById('btnMapReset');
    const btnToggleStars = document.getElementById('btnMapToggleStars');
    const btnToggleLabels = document.getElementById('btnMapToggleLabels');
    const btnFullscreen = document.getElementById('btnMapFullscreen');
    const mapCardEl = document.getElementById('worldMapCard');

    if (btnZoomIn) {
        btnZoomIn.addEventListener('click', () => {
            svg.transition().duration(280).call(zoom.scaleBy, 1.5);
        });
    }
    if (btnZoomOut) {
        btnZoomOut.addEventListener('click', () => {
            svg.transition().duration(280).call(zoom.scaleBy, 1 / 1.5);
        });
    }
    if (btnReset) {
        btnReset.addEventListener('click', () => {
            activeContinent = 'ALL';
            continentBtns.forEach((b) => {
                const isAll = b.getAttribute('data-map-continent') === 'ALL';
                b.classList.toggle('is-active', isAll);
                b.setAttribute('aria-selected', isAll ? 'true' : 'false');
            });
            flyToContinent('ALL');
            renderExplorer();
        });
    }
    if (btnToggleStars) {
        btnToggleStars.addEventListener('click', () => {
            showStars = !showStars;
            starsLayer.classed('d-none', !showStars);
            btnToggleStars.classList.toggle('is-star-on', showStars);
            btnToggleStars.setAttribute('aria-pressed', showStars ? 'true' : 'false');
            updateLabelsLayout();
        });
    }
    if (btnToggleLabels) {
        btnToggleLabels.addEventListener('click', () => {
            showLabels = !showLabels;
            labelsLayer.classed('d-none', !showLabels);
            btnToggleLabels.classList.toggle('is-label-on', showLabels);
            btnToggleLabels.setAttribute('aria-pressed', showLabels ? 'true' : 'false');
            if (showLabels) {
                updateLabelsLayout();
            }
        });
    }
    if (btnFullscreen && mapCardEl) {
        btnFullscreen.addEventListener('click', () => {
            if (!document.fullscreenElement) {
                if (mapCardEl.requestFullscreen) {
                    mapCardEl.requestFullscreen().catch(() => {});
                }
            } else if (document.exitFullscreen) {
                document.exitFullscreen().catch(() => {});
            }
        });

        document.addEventListener('fullscreenchange', () => {
            const isFs = Boolean(document.fullscreenElement);
            const icon = btnFullscreen.querySelector('i');
            if (icon) {
                icon.classList.toggle('bi-arrows-fullscreen', !isFs);
                icon.classList.toggle('bi-fullscreen-exit', isFs);
            }
        });
    }

    // Buscador flotante "Ir a un país..."
    const quickInput = document.getElementById('mapQuickSearchInput');
    const quickDropdown = document.getElementById('mapQuickSearchResults');
    const quickWrap = document.getElementById('mapQuickSearchWrap');

    if (quickInput && quickDropdown) {
        let currentMatches = [];

        const renderQuickResults = () => {
            const q = normalizeStr(quickInput.value.trim());
            if (q === '') {
                currentMatches = [];
                quickDropdown.classList.add('d-none');
                quickDropdown.innerHTML = '';
                return;
            }

            currentMatches = paises
                .filter((p) => p.norm.includes(q))
                .sort((a, b) => {
                    const aStarts = normalizeStr(a.nombre).startsWith(q) ? 0 : 1;
                    const bStarts = normalizeStr(b.nombre).startsWith(q) ? 0 : 1;
                    if (aStarts !== bStarts) return aStarts - bStarts;
                    return b.piezas - a.piezas || a.nombre.localeCompare(b.nombre, 'es');
                })
                .slice(0, 8);

            if (currentMatches.length === 0) {
                quickDropdown.innerHTML = '<div class="p-2 px-3 small text-muted">Sin coincidencias</div>';
                quickDropdown.classList.remove('d-none');
                return;
            }

            quickDropdown.innerHTML = currentMatches.map((p) => {
                const flagHtml = p.iso_lower
                    ? `<span class="fi fi-${escapeHtml(p.iso_lower)} cs-flag cs-flag-sm"></span>`
                    : '<i class="bi bi-globe2 text-muted"></i>';
                const pill = p.registros > 0
                    ? `<span class="badge rounded-pill badge-cs-gold cs-tabular">${formatInt(p.piezas)}</span>`
                    : '<span class="text-muted" style="font-size: 0.7rem;">0</span>';

                return `
                    <button type="button" class="cs-map-search-option" data-quick-pais-id="${Number(p.id)}">
                        <span class="d-inline-flex align-items-center gap-2 text-truncate">
                            ${flagHtml}
                            <span class="text-truncate fw-semibold text-navy small">${escapeHtml(p.nombre)}</span>
                        </span>
                        ${pill}
                    </button>
                `;
            }).join('');

            quickDropdown.classList.remove('d-none');

            quickDropdown.querySelectorAll('[data-quick-pais-id]').forEach((optBtn) => {
                optBtn.addEventListener('click', () => {
                    const pid = Number(optBtn.getAttribute('data-quick-pais-id'));
                    const target = paisById.get(pid);
                    quickDropdown.classList.add('d-none');
                    quickInput.value = target ? target.nombre : '';
                    if (target) {
                        selectAndOpenPais(target, { fly: true });
                    }
                });
            });
        };

        quickInput.addEventListener('input', renderQuickResults);
        quickInput.addEventListener('focus', renderQuickResults);
        quickInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && currentMatches.length > 0) {
                e.preventDefault();
                const first = currentMatches[0];
                quickDropdown.classList.add('d-none');
                quickInput.value = first.nombre;
                selectAndOpenPais(first, { fly: true });
            } else if (e.key === 'Escape') {
                quickDropdown.classList.add('d-none');
            }
        });

        document.addEventListener('click', (e) => {
            if (quickWrap && !quickWrap.contains(e.target)) {
                quickDropdown.classList.add('d-none');
            }
        });
    }

    // =========================================================================
    // Panel Lateral Offcanvas (fetch /mapa-mundi/pais/{id})
    // =========================================================================
    const offFlagEl = document.getElementById('offcanvasPaisFlag');
    const offTitleEl = document.getElementById('mapaPaisOffcanvasLabel');
    const offMetaEl = document.getElementById('offcanvasPaisMeta');
    const offKpiRegEl = document.getElementById('offcanvasKpiRegistros');
    const offKpiPzasEl = document.getElementById('offcanvasKpiPiezas');
    const offKpiRepEl = document.getElementById('offcanvasKpiRepetidas');
    const offCurrencyEl = document.getElementById('offcanvasCurrencyHint');
    const offListEl = document.getElementById('offcanvasMonedasContainer');
    const offBtnInv = document.getElementById('offcanvasBtnInventario');
    const offBtnCrear = document.getElementById('offcanvasBtnCrear');

    function buildDetailUrl(paisId) {
        const base = String(config.detalleUrlBase || '/mapa-mundi/pais');
        if (base.includes('?')) {
            const [prefix, qs] = base.split('?', 2);
            const params = new URLSearchParams(qs);
            const routeVal = params.get('route');
            if (routeVal) {
                params.set('route', `${routeVal.replace(/\/$/, '')}/${paisId}`);
                return `${prefix}?${params.toString()}`;
            }
        }
        return `${base.replace(/\/$/, '')}/${paisId}`;
    }

    function buildQueryUrl(baseUrl, paramName, paramVal) {
        const sep = baseUrl.includes('?') ? '&' : '?';
        return `${baseUrl}${sep}${encodeURIComponent(paramName)}=${encodeURIComponent(paramVal)}`;
    }

    function openPaisOffcanvas(pais) {
        // Si estamos en fullscreen sobre la tarjeta del mapa, salir primero para que el Offcanvas sea visible
        if (document.fullscreenElement && document.exitFullscreen) {
            document.exitFullscreen().catch(() => {});
        }

        if (offFlagEl) {
            offFlagEl.innerHTML = pais.iso_lower
                ? `<span class="fi fi-${escapeHtml(pais.iso_lower)} cs-flag cs-flag-lg"></span>`
                : '<i class="bi bi-globe2 fs-3 text-gold"></i>';
        }
        if (offTitleEl) offTitleEl.textContent = pais.nombre;
        if (offMetaEl) {
            const parts = [];
            if (pais.continente) parts.push(pais.continente);
            if (pais.iso) parts.push(pais.iso);
            if (pais.moneda_oficial) parts.push(pais.moneda_oficial);
            offMetaEl.textContent = parts.join(' · ');
        }
        if (offKpiRegEl) offKpiRegEl.textContent = formatInt(pais.registros);
        if (offKpiPzasEl) offKpiPzasEl.textContent = formatInt(pais.piezas);
        if (offKpiRepEl) offKpiRepEl.textContent = formatInt(pais.repetidas);

        if (offCurrencyEl) {
            const symParts = [];
            if (pais.simbolo_moneda) symParts.push(pais.simbolo_moneda);
            if (pais.codigo_moneda && pais.codigo_moneda !== pais.simbolo_moneda) symParts.push(pais.codigo_moneda);
            offCurrencyEl.textContent = symParts.join(' · ');
        }

        const invUrl = buildQueryUrl(config.inventarioUrl || '/monedas', 'pais_id', pais.id);
        const crearUrl = buildQueryUrl(config.crearMonedaUrl || '/monedas/crear', 'pais_id', pais.id);
        if (offBtnInv) offBtnInv.href = invUrl;
        if (offBtnCrear) offBtnCrear.href = crearUrl;

        if (bsOffcanvas) {
            bsOffcanvas.show();
        }

        if (!offListEl) return;

        if (detailCache.has(pais.id)) {
            renderOffcanvasCoins(detailCache.get(pais.id), pais, crearUrl);
            return;
        }

        offListEl.innerHTML = `
            <div class="text-center py-5 text-muted small">
                <div class="spinner-border spinner-border-sm text-navy mb-2" role="status"></div>
                <div>Cargando monedas de ${escapeHtml(pais.nombre)}...</div>
            </div>
        `;

        fetch(buildDetailUrl(pais.id), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        })
            .then((res) => res.json())
            .then((payload) => {
                if (!payload || !payload.ok) {
                    throw new Error((payload && payload.error) || 'Error al consultar el país.');
                }
                detailCache.set(pais.id, payload);
                if (payload.pais) {
                    if (offBtnInv && payload.pais.url_inventario) offBtnInv.href = payload.pais.url_inventario;
                    if (offBtnCrear && payload.pais.url_crear) offBtnCrear.href = payload.pais.url_crear;
                }
                renderOffcanvasCoins(payload, pais, (payload.pais && payload.pais.url_crear) || crearUrl);
            })
            .catch(() => {
                offListEl.innerHTML = `
                    <div class="alert alert-warning small">
                        No fue posible cargar el detalle de monedas en este momento.
                    </div>
                `;
            });
    }

    function renderOffcanvasCoins(payload, pais, crearUrl) {
        if (!offListEl) return;
        const list = Array.isArray(payload.monedas) ? payload.monedas : [];
        const canCreate = Boolean(payload.can_create ?? config.canCreateMoneda);

        if (list.length === 0) {
            const ctaBtn = canCreate
                ? `<a href="${escapeHtml(crearUrl)}" class="btn btn-cs-gold btn-sm px-3 mt-2">
                        <i class="bi bi-plus-lg me-1"></i>Registrar mi primera moneda de ${escapeHtml(pais.nombre)}
                   </a>`
                : '';

            offListEl.innerHTML = `
                <div class="cs-map-empty-state text-center p-4 rounded-4 my-2">
                    <div class="cs-map-empty-icon mx-auto mb-2">
                        <i class="bi bi-compass text-gold fs-2"></i>
                    </div>
                    <h3 class="h6 fw-bold text-navy mb-1">Territorio por conquistar</h3>
                    <p class="text-muted small mb-2">
                        Aún no tienes monedas registradas de <strong>${escapeHtml(pais.nombre)}</strong> en tu colección.
                    </p>
                    ${ctaBtn}
                </div>
            `;
            return;
        }

        offListEl.innerHTML = `
            <div class="d-flex flex-column gap-2">
                ${list.map((m) => {
                    const thumb = m.imagen_anverso_url
                        ? `<img src="${escapeHtml(m.imagen_anverso_url)}" alt="${escapeHtml(m.denominacion)}" class="coin-thumb-sm flex-shrink-0" loading="lazy">`
                        : `<span class="coin-thumb-sm coin-thumb-placeholder d-inline-flex align-items-center justify-content-center flex-shrink-0"><i class="bi bi-coin text-gold"></i></span>`;

                    const albumHtml = m.album_nombre
                        ? `<span class="text-muted text-truncate" style="font-size: 0.72rem;"><i class="bi bi-journal-bookmark text-gold me-1"></i>${escapeHtml(m.album_nombre)}</span>`
                        : '';

                    const repHtml = m.repetidas > 0
                        ? `<span class="badge rounded-pill badge-cs-gold" style="font-size: 0.66rem;">${formatInt(m.repetidas)} rep.</span>`
                        : '';

                    const descHtml = m.descripcion
                        ? `<div class="text-muted text-truncate mt-1" style="font-size: 0.72rem;">${escapeHtml(m.descripcion)}</div>`
                        : '';

                    return `
                        <a href="${escapeHtml(m.url_ver)}" class="cs-offcanvas-coin-item text-decoration-none p-2 rounded-3 d-flex align-items-center gap-3">
                            ${thumb}
                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex flex-wrap align-items-center gap-1 mb-1">
                                    <span class="badge badge-cs-gold cs-tabular">${escapeHtml(m.denominacion)}</span>
                                    ${m.anio !== null ? `<span class="badge bg-light text-navy border cs-tabular">${Number(m.anio)}</span>` : ''}
                                    <span class="small fw-bold text-navy ms-auto cs-tabular">${formatInt(m.cantidad)} pza${m.cantidad === 1 ? '' : 's'}</span>
                                    ${repHtml}
                                </div>
                                <div class="d-flex align-items-center justify-content-between gap-2">
                                    ${albumHtml}
                                    <span class="small text-navy fw-semibold ms-auto" style="font-size: 0.72rem;">Ver ficha &rarr;</span>
                                </div>
                                ${descHtml}
                            </div>
                        </a>
                    `;
                }).join('')}
            </div>
        `;
    }

    // =========================================================================
    // Posicionamiento progresivo sin colisiones para nombres de países
    // =========================================================================
    function computeMainPolygonCentroidAndArea(feature, pathGen) {
        if (!feature || !feature.geometry) return null;
        const geom = feature.geometry;
        if (geom.type === 'Polygon') {
            return {
                centroid: pathGen.centroid(feature),
                area: pathGen.area(feature),
            };
        }
        if (geom.type === 'MultiPolygon' && Array.isArray(geom.coordinates)) {
            let bestArea = -1;
            let bestCentroid = null;
            geom.coordinates.forEach((polyCoords) => {
                const subFeat = { type: 'Feature', geometry: { type: 'Polygon', coordinates: polyCoords } };
                const a = pathGen.area(subFeat);
                if (a > bestArea) {
                    bestArea = a;
                    bestCentroid = pathGen.centroid(subFeat);
                }
            });
            if (bestCentroid) {
                return { centroid: bestCentroid, area: bestArea };
            }
        }
        return {
            centroid: pathGen.centroid(feature),
            area: pathGen.area(feature),
        };
    }

    function updateLabelsLayout() {
        if (!showLabels || labelItems.length === 0) return;

        const k = currentZoomK;
        const tx = currentZoomTransform.x;
        const ty = currentZoomTransform.y;

        // Umbral progresivo de área para países sin monedas según nivel de zoom
        let minEmptyArea = 28;
        if (k >= 4.2) minEmptyArea = 0;
        else if (k >= 2.4) minEmptyArea = 1.2;
        else if (k >= 1.45) minEmptyArea = 7;

        const occupied = [];

        // Reservar cajas pequeñas de las estrellas visibles para que ningún texto tape una estrella
        if (showStars) {
            const starR = 5.5 * Math.sqrt(k);
            labelItems.forEach((it) => {
                if (it.starProj) {
                    const sx = it.starProj[0] * k + tx;
                    const sy = it.starProj[1] * k + ty;
                    occupied.push({
                        x0: sx - starR,
                        y0: sy - starR,
                        x1: sx + starR,
                        y1: sy + starR,
                    });
                }
            });
        }

        // Ordenar poniendo primero el país seleccionado si existe
        const ordered = selectedPaisId !== null
            ? [
                ...labelItems.filter((it) => it.id === selectedPaisId),
                ...labelItems.filter((it) => it.id !== selectedPaisId),
            ]
            : labelItems;

        ordered.forEach((it) => {
            if (!it.el) return;
            const isSel = it.id === selectedPaisId;

            if (!isSel && !it.owned && it.area < minEmptyArea) {
                it.el.setAttribute('visibility', 'hidden');
                return;
            }

            const screenFont = isSel ? 11.2 : (it.owned ? 10.2 : (it.area >= 220 ? 9.8 : 9.0));
            const starOffsetScreenY = (showStars && it.hasNearbyStar) ? (6.2 * Math.sqrt(k) + screenFont * 0.58 + 1.8) : 0;

            const sx = it.x * k + tx;
            const sy = it.y * k + ty + starOffsetScreenY;

            // Descartar etiquetas fuera del viewport visible para liberar espacio a países vecinos
            if (sx < -40 || sx > VIEW_W + 40 || sy < -20 || sy > VIEW_H + 20) {
                it.el.setAttribute('visibility', 'hidden');
                return;
            }

            const halfW = (it.charLen * screenFont * 0.29) + 3;
            const halfH = screenFont * 0.52 + 1.2;
            const box = {
                x0: sx - halfW,
                y0: sy - halfH,
                x1: sx + halfW,
                y1: sy + halfH,
            };

            let collides = false;
            if (!isSel) {
                for (let i = 0; i < occupied.length; i++) {
                    const ob = occupied[i];
                    if (box.x0 < ob.x1 && box.x1 > ob.x0 && box.y0 < ob.y1 && box.y1 > ob.y0) {
                        collides = true;
                        break;
                    }
                }
            }

            if (collides) {
                it.el.setAttribute('visibility', 'hidden');
                return;
            }

            occupied.push(box);

            const svgY = it.y + (starOffsetScreenY / k);
            it.el.setAttribute('x', it.x.toFixed(2));
            it.el.setAttribute('y', svgY.toFixed(2));
            it.el.setAttribute('font-size', `${(screenFont / k).toFixed(3)}px`);
            it.el.setAttribute('stroke-width', `${((it.owned || isSel ? 2.6 : 2.3) / k).toFixed(3)}px`);
            it.el.setAttribute('visibility', 'visible');
        });
    }

    // =========================================================================
    // Helpers puros
    // =========================================================================
    function buildStarPath(points, outerR, innerR) {
        let path = '';
        const step = Math.PI / points;
        for (let i = 0; i < 2 * points; i++) {
            const r = i % 2 === 0 ? outerR : innerR;
            const angle = i * step - Math.PI / 2;
            const x = (Math.cos(angle) * r).toFixed(2);
            const y = (Math.sin(angle) * r).toFixed(2);
            path += (i === 0 ? `M${x},${y}` : `L${x},${y}`);
        }
        return `${path}Z`;
    }

    function normalizeStr(s) {
        return String(s || '')
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '');
    }

    function formatInt(n) {
        return Math.round(Number(n || 0)).toLocaleString('es-VE');
    }

    function formatPct(n) {
        return Number(n || 0).toFixed(1).replace('.', ',');
    }

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = String(str ?? '');
        return div.innerHTML;
    }
});
