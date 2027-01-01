<?php
declare(strict_types=1);

use App\Core\Url;

$conquistados   = (int) $globalStats['paises_conquistados'];
$totalPaises    = (int) $globalStats['total_paises'];
$faltantes      = (int) $globalStats['paises_faltantes'];
$pctMundial     = (float) $globalStats['porcentaje_mundial'];
$totalPiezas    = (int) $globalStats['total_piezas'];
$totalRegistros = (int) $globalStats['total_registros'];
$contAlcanzados = (int) $globalStats['continentes_alcanzados'];
$contTotal      = (int) $globalStats['total_continentes'];

$continentIcons = [
    'América' => 'bi-globe-americas',
    'Europa'  => 'bi-globe-europe-africa',
    'Asia'    => 'bi-globe-central-south-asia',
    'África'  => 'bi-compass',
    'Oceanía' => 'bi-tsunami',
];

$configPayload = [
    'topoJsonUrl'     => Url::asset('vendor/world-map/countries-50m.json?v=' . APP_ASSET_VERSION),
    'detalleUrlBase'  => Url::to('/mapa-mundi/pais'),
    'inventarioUrl'   => Url::to('/monedas'),
    'crearMonedaUrl'  => Url::to('/monedas/crear'),
    'canCreateMoneda' => (bool) $canCreateMoneda,
    'globalStats'     => $globalStats,
    'continentes'     => $continentesStats,
    'paises'          => $mapaPaises,
];
?>

<!-- 1. Cabecera editorial compacta de progreso mundial -->
<div class="cs-card cs-map-hero p-3 p-lg-4 mb-3">
    <div class="row g-3 align-items-center">
        <div class="col-12 col-lg-6">
            <div class="d-inline-flex align-items-center gap-2 px-2 py-1 rounded-pill mb-2 cs-map-kicker">
                <i class="bi bi-compass-fill text-gold"></i>
                <span>Atlas Numismático Personal</span>
            </div>
            <h1 class="h3 fw-bold text-navy mb-1">Mapa Mundi</h1>
            <p class="text-muted small mb-0">
                Explora la presencia geográfica de tu colección a través de los cinco continentes e inspecciona las monedas de cada país.
            </p>
        </div>

        <div class="col-12 col-lg-6">
            <div class="cs-map-meter-box p-3 rounded-4">
                <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2 mb-2">
                    <div class="small fw-semibold text-navy">
                        <i class="bi bi-award-fill text-gold me-1"></i>
                        <strong class="cs-tabular"><?= number_format($conquistados, 0, ',', '.') ?></strong> de
                        <strong class="cs-tabular"><?= number_format($totalPaises, 0, ',', '.') ?></strong> países conquistados
                    </div>
                    <span class="badge rounded-pill badge-cs-gold px-3 py-1 cs-tabular">
                        <?= number_format($pctMundial, 1, ',', '.') ?>% del mundo
                    </span>
                </div>

                <div class="cs-map-progress mb-2" role="progressbar" aria-valuenow="<?= $conquistados ?>" aria-valuemin="0" aria-valuemax="<?= $totalPaises ?>">
                    <div class="cs-map-progress-bar" style="width: <?= min(100, max(2, $pctMundial)) ?>%;"></div>
                </div>

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small text-muted cs-tabular">
                    <span><i class="bi bi-globe2 text-navy me-1"></i><strong class="text-navy"><?= $contAlcanzados ?> / <?= $contTotal ?></strong> continentes alcanzados</span>
                    <span><i class="bi bi-coin text-gold me-1"></i><strong class="text-navy"><?= number_format($totalPiezas, 0, ',', '.') ?></strong> piezas (<strong class="text-navy"><?= number_format($totalRegistros, 0, ',', '.') ?></strong> reg.)</span>
                    <span><i class="bi bi-flag text-muted me-1"></i><strong class="text-navy"><?= number_format($faltantes, 0, ',', '.') ?></strong> por descubrir</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 2. Barra interactiva de Continentes -->
<div class="cs-continent-grid mb-3" role="tablist" aria-label="Seleccionar continente">
    <button
        type="button"
        class="cs-continent-pill is-active"
        data-map-continent="ALL"
        aria-selected="true"
    >
        <div class="d-flex justify-content-between align-items-center w-100 mb-1">
            <span class="fw-bold small d-inline-flex align-items-center gap-1">
                <i class="bi bi-globe2"></i><span>Todo el Mundo</span>
            </span>
            <span class="cs-continent-ratio cs-tabular"><?= $conquistados ?> / <?= $totalPaises ?></span>
        </div>
        <div class="cs-continent-mini-bar">
            <span style="width: <?= min(100, max(0, $pctMundial)) ?>%;"></span>
        </div>
    </button>

    <?php foreach ($continentesStats as $contNombre => $st): ?>
        <?php $icon = $continentIcons[$contNombre] ?? 'bi-globe'; ?>
        <button
            type="button"
            class="cs-continent-pill"
            data-map-continent="<?= Url::e($contNombre) ?>"
            aria-selected="false"
        >
            <div class="d-flex justify-content-between align-items-center w-100 mb-1">
                <span class="fw-bold small d-inline-flex align-items-center gap-1">
                    <i class="bi <?= Url::e($icon) ?>"></i><span><?= Url::e($contNombre) ?></span>
                </span>
                <span class="cs-continent-ratio cs-tabular"><?= (int) $st['conquistados'] ?> / <?= (int) $st['total'] ?></span>
            </div>
            <div class="cs-continent-mini-bar">
                <span style="width: <?= min(100, max(0, (float) $st['porcentaje'])) ?>%;"></span>
            </div>
        </button>
    <?php endforeach; ?>
</div>

<!-- 3 & 4. Escenario del Mapa Interactivo + Panel Explorador de Continentes -->
<div class="row g-3 align-items-stretch">
    <!-- Escenario del Mapa (D3 geoNaturalEarth1 + d3.zoom) -->
    <div class="col-12 col-xl-8">
        <div class="cs-card cs-map-stage-card h-100 d-flex flex-column overflow-hidden" id="worldMapCard">
            <div class="cs-map-canvas-wrap flex-grow-1 position-relative" id="worldMapStage">
                <!-- Buscador flotante "Ir a un país..." -->
                <div class="cs-map-floating-search" id="mapQuickSearchWrap">
                    <div class="input-group input-group-sm shadow-sm">
                        <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                        <input
                            type="search"
                            id="mapQuickSearchInput"
                            class="form-control border-start-0"
                            placeholder="Ir a un país..."
                            autocomplete="off"
                            aria-label="Buscar y volar a un país en el mapa"
                        >
                    </div>
                    <div class="cs-map-search-dropdown shadow d-none" id="mapQuickSearchResults"></div>
                </div>

                <!-- Controles flotantes de cámara, estrellas y pantalla completa -->
                <div class="cs-map-floating-controls d-flex flex-column gap-1" role="toolbar" aria-label="Controles del mapa">
                    <button type="button" class="cs-map-ctrl-btn" id="btnMapZoomIn" title="Acercar (+)"><i class="bi bi-plus-lg"></i></button>
                    <button type="button" class="cs-map-ctrl-btn" id="btnMapZoomOut" title="Alejar (−)"><i class="bi bi-dash-lg"></i></button>
                    <button type="button" class="cs-map-ctrl-btn" id="btnMapReset" title="Restablecer vista mundial"><i class="bi bi-globe2"></i></button>
                    <button type="button" class="cs-map-ctrl-btn is-star-on" id="btnMapToggleStars" title="Mostrar u ocultar estrellas doradas" aria-pressed="true"><i class="bi bi-star-fill"></i></button>
                    <button type="button" class="cs-map-ctrl-btn is-label-on" id="btnMapToggleLabels" title="Mostrar u ocultar nombres de países" aria-pressed="true"><i class="bi bi-fonts"></i></button>
                    <button type="button" class="cs-map-ctrl-btn" id="btnMapFullscreen" title="Pantalla completa"><i class="bi bi-arrows-fullscreen"></i></button>
                </div>

                <!-- Leyenda flotante compacta -->
                <div class="cs-map-floating-legend">
                    <span class="cs-legend-item">
                        <span class="cs-legend-swatch cs-legend-empty"></span>
                        <span>Sin monedas</span>
                    </span>
                    <span class="cs-legend-item">
                        <span class="cs-legend-swatch cs-legend-owned"></span>
                        <span>Con monedas</span>
                    </span>
                    <span class="cs-legend-item">
                        <span class="cs-legend-star">★</span>
                        <span>Ubicación con piezas</span>
                    </span>
                </div>

                <!-- Estado de carga local del TopoJSON -->
                <div class="cs-map-loading" id="worldMapLoading">
                    <div class="spinner-border spinner-border-sm text-navy me-2" role="status" aria-hidden="true"></div>
                    <span class="small fw-semibold text-navy">Cargando cartografía mundial offline...</span>
                </div>

                <!-- Contenedor SVG D3 -->
                <div id="worldMapSvgContainer" class="w-100 h-100"></div>

                <!-- Tooltip flotante -->
                <div class="cs-map-tooltip d-none" id="worldMapTooltip" role="tooltip"></div>
            </div>
        </div>
    </div>

    <!-- Panel Explorador de Continente -->
    <div class="col-12 col-xl-4">
        <div class="cs-card h-100 d-flex flex-column overflow-hidden">
            <div class="p-3 border-bottom" style="background: linear-gradient(180deg, #FFFFFF 0%, #FAFBFD 100%);">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                    <h2 class="h6 fw-bold text-navy mb-0 d-flex align-items-center gap-2">
                        <i class="bi bi-compass text-gold"></i>
                        <span id="explorerContinentTitle">Todo el Mundo</span>
                    </h2>
                    <span class="badge rounded-pill badge-cs-navy cs-tabular" id="explorerContinentBadge">
                        <?= $conquistados ?> / <?= $totalPaises ?> (<?= number_format($pctMundial, 1, ',', '.') ?>%)
                    </span>
                </div>
                <div class="cs-map-progress cs-map-progress-sm mb-3">
                    <div class="cs-map-progress-bar" id="explorerContinentBar" style="width: <?= min(100, max(0, $pctMundial)) ?>%;"></div>
                </div>

                <!-- Pestañas compactas: Todos | Con monedas | Faltantes -->
                <div class="cs-explorer-tabs mb-2" role="group" aria-label="Filtrar países del explorador">
                    <button type="button" class="cs-explorer-tab is-active" data-explorer-filter="all">
                        <span>Todos</span>
                        <span class="cs-explorer-tab-count cs-tabular" id="expCountAll"><?= $totalPaises ?></span>
                    </button>
                    <button type="button" class="cs-explorer-tab" data-explorer-filter="owned">
                        <i class="bi bi-star-fill text-gold"></i>
                        <span>Con monedas</span>
                        <span class="cs-explorer-tab-count cs-tabular" id="expCountOwned"><?= $conquistados ?></span>
                    </button>
                    <button type="button" class="cs-explorer-tab" data-explorer-filter="missing">
                        <span>Faltantes</span>
                        <span class="cs-explorer-tab-count cs-tabular" id="expCountMissing"><?= $faltantes ?></span>
                    </button>
                </div>

                <!-- Mini buscador interno -->
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                    <input
                        type="search"
                        id="explorerSearchInput"
                        class="form-control border-start-0"
                        placeholder="Filtrar países de esta vista..."
                        aria-label="Filtrar países en el panel explorador"
                    >
                </div>
            </div>

            <div class="cs-explorer-list flex-grow-1 overflow-auto" id="explorerCountriesList"></div>
        </div>
    </div>
</div>

<!-- 5. Panel Lateral (Offcanvas Bootstrap 5) de Detalle de País -->
<div class="offcanvas offcanvas-end cs-map-offcanvas" tabindex="-1" id="mapaPaisOffcanvas" aria-labelledby="mapaPaisOffcanvasLabel">
    <div class="offcanvas-header modal-header-navy py-3 px-4">
        <div class="d-flex align-items-center gap-3 min-w-0">
            <div id="offcanvasPaisFlag" class="flex-shrink-0"></div>
            <div class="min-w-0">
                <h2 class="h5 fw-bold text-white mb-0 text-truncate" id="mapaPaisOffcanvasLabel">País</h2>
                <div class="small text-white-50 text-truncate" id="offcanvasPaisMeta"></div>
            </div>
        </div>
        <button type="button" class="btn-close btn-close-white ms-2" data-bs-dismiss="offcanvas" aria-label="Cerrar"></button>
    </div>

    <div class="offcanvas-body p-3 p-sm-4 d-flex flex-column">
        <!-- 3 mini tarjetas KPI del país -->
        <div class="row g-2 mb-3">
            <div class="col-4">
                <div class="p-2 rounded-3 border text-center" style="background: var(--cs-navy-tint);">
                    <div class="text-muted" style="font-size: 0.72rem;">Registros</div>
                    <div class="h5 fw-bold text-navy mb-0 cs-tabular" id="offcanvasKpiRegistros">0</div>
                </div>
            </div>
            <div class="col-4">
                <div class="p-2 rounded-3 border text-center" style="background: rgba(197, 160, 89, 0.11); border-color: var(--cs-border-gold) !important;">
                    <div class="text-muted" style="font-size: 0.72rem;">Piezas Totales</div>
                    <div class="h5 fw-bold text-navy mb-0 cs-tabular" id="offcanvasKpiPiezas">0</div>
                </div>
            </div>
            <div class="col-4">
                <div class="p-2 rounded-3 border text-center" style="background: rgba(25, 135, 84, 0.06);">
                    <div class="text-muted" style="font-size: 0.72rem;">Repetidas</div>
                    <div class="h5 fw-bold text-success mb-0 cs-tabular" id="offcanvasKpiRepetidas">0</div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="small fw-bold text-navy text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.06em;">
                Monedas en tu colección
            </span>
            <span class="small text-muted" id="offcanvasCurrencyHint"></span>
        </div>

        <div id="offcanvasMonedasContainer" class="flex-grow-1 overflow-auto pe-1"></div>
    </div>

    <div class="offcanvas-footer border-top p-3 bg-light d-flex flex-wrap gap-2">
        <a href="#" id="offcanvasBtnInventario" class="btn btn-cs-outline-navy btn-sm flex-grow-1">
            <i class="bi bi-collection me-1"></i>Ver todas en Inventario
        </a>
        <?php if ($canCreateMoneda): ?>
        <a href="#" id="offcanvasBtnCrear" class="btn btn-cs-gold btn-sm flex-grow-1">
            <i class="bi bi-plus-lg me-1"></i>Agregar moneda
        </a>
        <?php endif; ?>
    </div>
</div>

<script id="worldMapDataJson" type="application/json"><?= json_encode($configPayload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
