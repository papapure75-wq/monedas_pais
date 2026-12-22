<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/_helpers.php';

require_permission('monedas.ver');

$pdo             = getDB();
$paises          = fetch_paises($pdo);
$ubicaciones     = fetch_ubicaciones($pdo);
$conservaciones  = conservacion_catalogo();
$movimientoTipos = movimiento_tipos_catalogo();

// Filtros combinables desde GET
$q              = trim((string) ($_GET['q'] ?? ''));
$paisId         = isset($_GET['pais_id']) && ctype_digit((string) $_GET['pais_id']) ? (int) $_GET['pais_id'] : 0;
$ubicacionId    = isset($_GET['ubicacion_id']) && ctype_digit((string) $_GET['ubicacion_id']) ? (int) $_GET['ubicacion_id'] : 0;
$conservacion   = strtoupper(trim((string) ($_GET['conservacion'] ?? '')));
$soloRepetidas  = isset($_GET['solo_repetidas']) && (string) $_GET['solo_repetidas'] === '1';
$page           = isset($_GET['page']) && ctype_digit((string) $_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$perPage        = 20;

if ($conservacion !== '' && !array_key_exists($conservacion, $conservaciones)) {
    $conservacion = '';
}

$where  = [];
$params = [];

if ($paisId > 0) {
    $where[]            = 'm.pais_id = :pais_id';
    $params[':pais_id'] = $paisId;
}

if ($ubicacionId > 0) {
    $where[]                 = 'm.ubicacion_id = :ubicacion_id';
    $params[':ubicacion_id'] = $ubicacionId;
}

if ($conservacion !== '') {
    $where[]                 = 'm.conservacion = :conservacion';
    $params[':conservacion'] = $conservacion;
}

if ($soloRepetidas) {
    $where[] = 'm.repetidas > 0';
}

if ($q !== '') {
    $like = '%' . $q . '%';
    $where[] = '(
        m.codigo_unico LIKE :q1
        OR m.denominacion LIKE :q2
        OR CAST(m.anio AS CHAR) LIKE :q3
        OR m.ceca LIKE :q4
        OR m.metal LIKE :q5
        OR m.variedad LIKE :q6
        OR m.referencia_catalogo LIKE :q7
    )';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
    $params[':q4'] = $like;
    $params[':q5'] = $like;
    $params[':q6'] = $like;
    $params[':q7'] = $like;
}

$whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

// Conteo total para paginación
$countSql  = "SELECT COUNT(*) FROM monedas m {$whereSql}";
$countStmt = $pdo->prepare($countSql);
foreach ($params as $key => $value) {
    $countStmt->bindValue($key, $value);
}
$countStmt->execute();
$totalRows  = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

// Consulta paginada de monedas
$listSql = "SELECT
                m.id,
                m.codigo_unico,
                m.denominacion,
                m.anio,
                m.ceca,
                m.metal,
                m.variedad,
                m.conservacion,
                m.cantidad,
                m.repetidas,
                m.posicion_exacta,
                m.referencia_catalogo,
                m.valor_estimado,
                m.imagen_anverso,
                p.nombre AS pais_nombre,
                p.codigo_iso AS pais_iso,
                u.codigo AS ubicacion_codigo,
                u.nombre AS ubicacion_nombre
            FROM monedas m
            INNER JOIN paises p ON p.id = m.pais_id
            LEFT JOIN ubicaciones u ON u.id = m.ubicacion_id
            {$whereSql}
            ORDER BY m.creado_en DESC, m.id DESC
            LIMIT :limit OFFSET :offset";

$listStmt = $pdo->prepare($listSql);
foreach ($params as $key => $value) {
    $listStmt->bindValue($key, $value);
}
$listStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$listStmt->execute();
$monedas = $listStmt->fetchAll();

// Helper para construir URLs de paginación conservando filtros
$activeFilters = [];
if ($q !== '') {
    $activeFilters['q'] = $q;
}
if ($paisId > 0) {
    $activeFilters['pais_id'] = (string) $paisId;
}
if ($ubicacionId > 0) {
    $activeFilters['ubicacion_id'] = (string) $ubicacionId;
}
if ($conservacion !== '') {
    $activeFilters['conservacion'] = $conservacion;
}
if ($soloRepetidas) {
    $activeFilters['solo_repetidas'] = '1';
}

$hasActiveFilters = $activeFilters !== [];

$buildPageUrl = static function (int $targetPage) use ($activeFilters): string {
    $query = array_merge($activeFilters, ['page' => $targetPage]);
    return url('modules/monedas/index.php') . '?' . http_build_query($query);
};

$pageTitle  = 'Inventario de Monedas';
$activePage = 'monedas';

require __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold text-dark mb-1">Inventario de Monedas</h1>
        <p class="text-muted mb-0">Catálogo completo de piezas, variedades, conservación y resguardo físico.</p>
    </div>
    <?php if (can('monedas.crear')): ?>
    <a href="<?= e(url('modules/monedas/crear.php')) ?>" class="btn btn-dark d-inline-flex align-items-center gap-2">
        <i class="bi bi-plus-lg"></i>
        <span>Nueva Moneda</span>
    </a>
    <?php endif; ?>
</div>

<!-- Barra de filtros combinables -->
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-3 p-lg-4">
        <form method="GET" action="<?= e(url('modules/monedas/index.php')) ?>" class="row g-3 align-items-end">
            <div class="col-12 col-lg-4">
                <label for="filterQ" class="form-label small fw-semibold mb-1">Buscar</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0">
                        <i class="bi bi-search text-muted"></i>
                    </span>
                    <input
                        type="search"
                        id="filterQ"
                        name="q"
                        class="form-control border-start-0"
                        value="<?= e($q) ?>"
                        placeholder="Código, denominación, año, ceca, metal, variedad, ref..."
                    >
                </div>
            </div>

            <div class="col-12 col-sm-6 col-lg-3">
                <label for="filterPais" class="form-label small fw-semibold mb-1">País / Emisor</label>
                <select id="filterPais" name="pais_id" class="form-select">
                    <option value="">Todos los países</option>
                    <?php foreach ($paises as $p): ?>
                        <option value="<?= (int) $p['id'] ?>" <?= $paisId === (int) $p['id'] ? 'selected' : '' ?>>
                            <?= e($p['nombre']) ?><?= !empty($p['codigo_iso']) ? ' (' . e($p['codigo_iso']) . ')' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-12 col-sm-6 col-lg-3">
                <label for="filterUbicacion" class="form-label small fw-semibold mb-1">Ubicación</label>
                <select id="filterUbicacion" name="ubicacion_id" class="form-select">
                    <option value="">Todas las ubicaciones</option>
                    <?php foreach ($ubicaciones as $u): ?>
                        <option value="<?= (int) $u['id'] ?>" <?= $ubicacionId === (int) $u['id'] ? 'selected' : '' ?>>
                            <?= e($u['codigo']) ?> &mdash; <?= e($u['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-12 col-sm-6 col-lg-2">
                <label for="filterConservacion" class="form-label small fw-semibold mb-1">Conservación</label>
                <select id="filterConservacion" name="conservacion" class="form-select">
                    <option value="">Todas</option>
                    <?php foreach ($conservaciones as $key => $meta): ?>
                        <option value="<?= e($key) ?>" <?= $conservacion === $key ? 'selected' : '' ?>>
                            <?= e($meta['label']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-3 pt-1">
                <div class="form-check form-switch m-0">
                    <input
                        class="form-check-input"
                        type="checkbox"
                        role="switch"
                        id="filterRepetidas"
                        name="solo_repetidas"
                        value="1"
                        <?= $soloRepetidas ? 'checked' : '' ?>
                    >
                    <label class="form-check-label small fw-semibold text-dark" for="filterRepetidas">
                        Solo monedas con repetidas disponibles
                    </label>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <?php if ($hasActiveFilters): ?>
                        <a href="<?= e(url('modules/monedas/index.php')) ?>" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-x-circle me-1"></i>Limpiar filtros
                        </a>
                    <?php endif; ?>
                    <button type="submit" class="btn btn-sm btn-primary px-3">
                        <i class="bi bi-funnel me-1"></i>Filtrar
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Tabla de resultados -->
<div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white border-bottom py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="small text-muted">
            Mostrando <strong><?= count($monedas) ?></strong> de <strong><?= number_format($totalRows, 0, ',', '.') ?></strong> variedad(es)
            <?php if ($hasActiveFilters): ?>
                <span class="badge text-bg-light border ms-1">Filtros activos</span>
            <?php endif; ?>
        </span>
        <span class="small text-muted">
            Página <strong><?= $page ?></strong> de <strong><?= $totalPages ?></strong>
        </span>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-4" style="width: 68px;">Foto</th>
                    <th>Código</th>
                    <th>País</th>
                    <th>Denominación y Año</th>
                    <th>Variedad / Metal</th>
                    <th class="text-center">Estado</th>
                    <th class="text-center">Cant. / Rep.</th>
                    <th>Ubicación</th>
                    <th class="text-end pe-4" style="width: 175px;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($monedas === []): ?>
                    <tr>
                        <td colspan="9" class="text-center py-5 text-muted">
                            <i class="bi bi-coin fs-1 d-block mb-2 opacity-50"></i>
                            <?php if ($hasActiveFilters): ?>
                                No se encontraron monedas con los filtros seleccionados.
                            <?php else: ?>
                                Tu inventario está vacío. Haz clic en <strong>Nueva Moneda</strong> para registrar tu primera pieza.
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($monedas as $m): ?>
                        <?php
                        $thumbUrl = moneda_image_url($m['imagen_anverso']);
                        $consMeta = $conservaciones[$m['conservacion']] ?? $conservaciones['MBC'];
                        ?>
                        <tr>
                            <td class="ps-4">
                                <a href="<?= e(url('modules/monedas/ver.php?id=' . (int) $m['id'])) ?>" class="d-inline-block text-decoration-none" title="Ver ficha">
                                    <?php if ($thumbUrl !== null): ?>
                                        <img
                                            src="<?= e($thumbUrl) ?>"
                                            alt="Anverso <?= e($m['codigo_unico']) ?>"
                                            class="coin-thumb rounded-3 border"
                                        >
                                    <?php else: ?>
                                        <div class="coin-thumb-placeholder rounded-3 border d-flex align-items-center justify-content-center">
                                            <i class="bi bi-coin text-muted fs-5"></i>
                                        </div>
                                    <?php endif; ?>
                                </a>
                            </td>
                            <td>
                                <a href="<?= e(url('modules/monedas/ver.php?id=' . (int) $m['id'])) ?>" class="badge text-bg-dark font-monospace text-decoration-none">
                                    <?= e($m['codigo_unico']) ?>
                                </a>
                                <?php if (!empty($m['referencia_catalogo'])): ?>
                                    <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                        Ref: <?= e($m['referencia_catalogo']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark small"><?= e($m['pais_nombre']) ?></div>
                                <?php if (!empty($m['pais_iso'])): ?>
                                    <span class="text-muted font-monospace" style="font-size: 0.72rem;"><?= e($m['pais_iso']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?= e($m['denominacion']) ?></div>
                                <div class="text-muted small">
                                    Año <?= (int) $m['anio'] ?>
                                    <?php if (!empty($m['ceca'])): ?>
                                        &middot; <?= e($m['ceca']) ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <div class="small text-dark text-truncate" style="max-width: 210px;" title="<?= e($m['variedad']) ?>">
                                    <?= e($m['variedad']) ?>
                                </div>
                                <?php if (!empty($m['metal'])): ?>
                                    <div class="text-muted" style="font-size: 0.76rem;">
                                        <i class="bi bi-gem me-1"></i><?= e($m['metal']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <span class="badge rounded-pill <?= e($consMeta['badge']) ?>" title="<?= e($consMeta['label']) ?>">
                                    <?= e($consMeta['short']) ?>
                                </span>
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
                            <td>
                                <?php if (!empty($m['ubicacion_codigo'])): ?>
                                    <span class="badge text-bg-light border text-dark font-monospace">
                                        <?= e($m['ubicacion_codigo']) ?>
                                    </span>
                                    <?php if (!empty($m['posicion_exacta'])): ?>
                                        <div class="text-muted small mt-1"><?= e($m['posicion_exacta']) ?></div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted small">Sin asignar</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-4">
                                <div class="btn-group btn-group-sm" role="group" aria-label="Acciones">
                                    <a
                                        href="<?= e(url('modules/monedas/ver.php?id=' . (int) $m['id'])) ?>"
                                        class="btn btn-outline-secondary"
                                        title="Ver ficha numismática"
                                    >
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <?php if (can('monedas.editar')): ?>
                                    <a
                                        href="<?= e(url('modules/monedas/editar.php?id=' . (int) $m['id'])) ?>"
                                        class="btn btn-outline-primary"
                                        title="Editar moneda"
                                    >
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                    <?php endif; ?>
                                    <?php if (can('movimientos.crear')): ?>
                                    <button
                                        type="button"
                                        class="btn btn-outline-success"
                                        data-bs-toggle="modal"
                                        data-bs-target="#movimientoModal"
                                        data-moneda-id="<?= (int) $m['id'] ?>"
                                        data-moneda-titulo="<?= e($m['codigo_unico'] . ' — ' . $m['denominacion'] . ' (' . $m['anio'] . ')') ?>"
                                        data-cantidad="<?= (int) $m['cantidad'] ?>"
                                        data-repetidas="<?= (int) $m['repetidas'] ?>"
                                        title="Registrar movimiento"
                                    >
                                        <i class="bi bi-arrow-left-right"></i>
                                    </button>
                                    <?php endif; ?>
                                    <?php if (can('monedas.eliminar')): ?>
                                    <button
                                        type="button"
                                        class="btn btn-outline-danger"
                                        data-bs-toggle="modal"
                                        data-bs-target="#deleteMonedaModal"
                                        data-id="<?= (int) $m['id'] ?>"
                                        data-titulo="<?= e($m['codigo_unico'] . ' — ' . $m['denominacion'] . ' (' . $m['anio'] . ')') ?>"
                                        title="Eliminar moneda"
                                    >
                                        <i class="bi bi-trash"></i>
                                    </button>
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
                    <a class="page-link" href="<?= e($buildPageUrl(max(1, $page - 1))) ?>" aria-label="Anterior">
                        <i class="bi bi-chevron-left"></i>
                    </a>
                </li>
                <?php
                $startPage = max(1, $page - 2);
                $endPage   = min($totalPages, $page + 2);
                for ($p = $startPage; $p <= $endPage; $p++):
                ?>
                    <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                        <a class="page-link" href="<?= e($buildPageUrl($p)) ?>"><?= $p ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= e($buildPageUrl(min($totalPages, $page + 1))) ?>" aria-label="Siguiente">
                        <i class="bi bi-chevron-right"></i>
                    </a>
                </li>
            </ul>
        </nav>
    </div>
    <?php endif; ?>
</div>

<!-- Modal Registrar Movimiento -->
<div class="modal fade" id="movimientoModal" tabindex="-1" aria-labelledby="movimientoModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <form method="POST" action="<?= e(url('modules/monedas/movimientos.php')) ?>" data-validate-form="movimiento" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="moneda_id" id="movMonedaId" value="">
                <input type="hidden" name="redirect_to" value="index">

                <div class="modal-header border-bottom">
                    <h2 class="modal-title h5 fw-bold" id="movimientoModalLabel">
                        <i class="bi bi-arrow-left-right me-1 text-success"></i>Registrar Movimiento
                    </h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body p-4">
                    <div class="p-3 rounded-3 bg-light border mb-3 small">
                        <div class="fw-semibold text-dark" id="movMonedaTitulo"></div>
                        <div class="text-muted mt-1">
                            Stock actual: <strong id="movStockActual">0</strong> &middot;
                            Repetidas: <strong id="movRepActual">0</strong>
                        </div>
                    </div>

                    <div data-form-alert></div>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-sm-6">
                            <label for="movTipo" class="form-label small fw-semibold">Tipo de movimiento</label>
                            <select class="form-select" id="movTipo" name="tipo" required>
                                <?php foreach ($movimientoTipos as $key => $meta): ?>
                                    <option value="<?= e($key) ?>"><?= e($meta['label']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label for="movCantidad" class="form-label small fw-semibold">Cantidad</label>
                            <input
                                type="number"
                                class="form-control"
                                id="movCantidad"
                                name="cantidad"
                                min="1"
                                step="1"
                                value="1"
                                required
                            >
                        </div>
                    </div>

                    <div class="mb-3 d-none" id="movAjusteDireccionGroup">
                        <label for="movDireccion" class="form-label small fw-semibold">Dirección del ajuste</label>
                        <select class="form-select" id="movDireccion" name="direccion">
                            <option value="sumar">Sumar al inventario (+)</option>
                            <option value="restar">Restar del inventario (-)</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="movRepetidas" class="form-label small fw-semibold">
                            Actualizar repetidas <span class="text-muted fw-normal">(opcional)</span>
                        </label>
                        <input
                            type="number"
                            class="form-control"
                            id="movRepetidas"
                            name="nueva_repetidas"
                            min="0"
                            step="1"
                            placeholder="Dejar vacío para mantener ajuste automático"
                        >
                        <div class="form-text">Si lo dejas vacío, se ajustará automáticamente para no superar el nuevo stock.</div>
                    </div>

                    <div class="mb-0">
                        <label for="movObservacion" class="form-label small fw-semibold">Observación</label>
                        <input
                            type="text"
                            class="form-control"
                            id="movObservacion"
                            name="observacion"
                            maxlength="255"
                            placeholder="Ej. Compra en feria numismática, canje con coleccionista..."
                        >
                    </div>
                </div>

                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-dark">
                        <i class="bi bi-check-lg me-1"></i>Registrar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Confirmar Eliminación de Moneda -->
<div class="modal fade" id="deleteMonedaModal" tabindex="-1" aria-labelledby="deleteMonedaModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <form method="POST" action="<?= e(url('modules/monedas/eliminar.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="id" id="deleteMonedaId" value="">

                <div class="modal-header border-bottom">
                    <h2 class="modal-title h5 fw-bold text-danger" id="deleteMonedaModalLabel">
                        <i class="bi bi-exclamation-triangle me-1"></i>Eliminar Moneda
                    </h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body p-4">
                    <p class="mb-2">
                        ¿Estás seguro de que deseas eliminar permanentemente la moneda <strong id="deleteMonedaTitulo"></strong>?
                    </p>
                    <p class="text-muted small mb-0">
                        Esta acción eliminará también su historial de movimientos y sus fotografías asociadas en el servidor.
                    </p>
                </div>

                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-trash me-1"></i>Eliminar definitivamente
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
