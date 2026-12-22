<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/modules/monedas/_helpers.php';

require_login();

$pdo  = getDB();
$user = current_user();

// Consultas de resumen reales desde la base de datos
$totalMonedas         = (int) $pdo->query('SELECT COALESCE(SUM(cantidad), 0) FROM monedas')->fetchColumn();
$variedadesUnicas     = (int) $pdo->query('SELECT COUNT(*) FROM monedas')->fetchColumn();
$repetidasDisponibles = (int) $pdo->query('SELECT COALESCE(SUM(repetidas), 0) FROM monedas')->fetchColumn();
$ubicacionesCount     = (int) $pdo->query('SELECT COUNT(*) FROM ubicaciones')->fetchColumn();

// Últimas 5 monedas registradas
$ultimasSql = 'SELECT
                   m.id,
                   m.codigo_unico,
                   m.denominacion,
                   m.anio,
                   m.conservacion,
                   m.cantidad,
                   m.repetidas,
                   m.imagen_anverso,
                   p.nombre AS pais_nombre,
                   u.codigo AS ubicacion_codigo
               FROM monedas m
               INNER JOIN paises p ON p.id = m.pais_id
               LEFT JOIN ubicaciones u ON u.id = m.ubicacion_id
               ORDER BY m.creado_en DESC, m.id DESC
               LIMIT 5';
$ultimasMonedas = $pdo->query($ultimasSql)->fetchAll();
$conservaciones = conservacion_catalogo();

// Resumen compacto por País (top países con monedas)
$resumenPaisSql = 'SELECT
                       p.id,
                       p.nombre,
                       p.codigo_iso,
                       COUNT(m.id) AS variedades,
                       COALESCE(SUM(m.cantidad), 0) AS piezas,
                       COALESCE(SUM(m.cantidad * m.valor_estimado), 0) AS valor_total
                   FROM paises p
                   INNER JOIN monedas m ON m.pais_id = p.id
                   GROUP BY p.id, p.nombre, p.codigo_iso
                   ORDER BY piezas DESC, p.nombre ASC
                   LIMIT 8';
$resumenPaises = $pdo->query($resumenPaisSql)->fetchAll();

// Resumen compacto por Ubicación
$resumenUbiSql = 'SELECT
                      u.id,
                      u.codigo,
                      u.nombre,
                      COUNT(m.id) AS variedades,
                      COALESCE(SUM(m.cantidad), 0) AS piezas,
                      COALESCE(SUM(m.cantidad * m.valor_estimado), 0) AS valor_total
                  FROM ubicaciones u
                  LEFT JOIN monedas m ON m.ubicacion_id = u.id
                  GROUP BY u.id, u.codigo, u.nombre
                  ORDER BY piezas DESC, u.codigo ASC
                  LIMIT 8';
$resumenUbicaciones = $pdo->query($resumenUbiSql)->fetchAll();

$pageTitle  = 'Dashboard';
$activePage = 'dashboard';

require __DIR__ . '/includes/header.php';
?>

<!-- Saludo principal -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold text-dark mb-1">
            ¡Hola, <?= e($user['name']) ?>!
        </h1>
        <p class="text-muted mb-0">
            Resumen general de tu inventario numismático y ubicaciones registradas.
        </p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <?php if (can('monedas.crear')): ?>
        <a href="<?= e(url('modules/monedas/crear.php')) ?>" class="btn btn-dark btn-sm d-inline-flex align-items-center gap-1 px-3 py-2">
            <i class="bi bi-plus-lg"></i>
            <span>Nueva Moneda</span>
        </a>
        <?php endif; ?>
        <span class="badge rounded-pill text-bg-light border text-dark px-3 py-2">
            <i class="bi bi-shield-check me-1 text-warning"></i>
            Rol: <?= e(ucfirst($user['role'])) ?>
        </span>
    </div>
</div>

<!-- Tarjetas de resumen (KPIs) -->
<div class="row g-3 g-lg-4 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card kpi-card shadow-sm h-100">
            <div class="card-body p-4 d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase mb-1">Total de Monedas</div>
                    <div class="h2 fw-bold text-dark mb-0"><?= number_format($totalMonedas, 0, ',', '.') ?></div>
                    <small class="text-muted">Suma de existencias</small>
                </div>
                <div class="kpi-icon kpi-icon-amber">
                    <i class="bi bi-coin"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card kpi-card shadow-sm h-100">
            <div class="card-body p-4 d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase mb-1">Variedades Únicas</div>
                    <div class="h2 fw-bold text-dark mb-0"><?= number_format($variedadesUnicas, 0, ',', '.') ?></div>
                    <small class="text-muted">Registros catalogados</small>
                </div>
                <div class="kpi-icon kpi-icon-blue">
                    <i class="bi bi-collection"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card kpi-card shadow-sm h-100">
            <div class="card-body p-4 d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase mb-1">Repetidas Disponibles</div>
                    <div class="h2 fw-bold text-dark mb-0"><?= number_format($repetidasDisponibles, 0, ',', '.') ?></div>
                    <small class="text-muted">Listas para canje o venta</small>
                </div>
                <div class="kpi-icon kpi-icon-emerald">
                    <i class="bi bi-arrow-left-right"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card kpi-card shadow-sm h-100">
            <div class="card-body p-4 d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase mb-1">Ubicaciones Registradas</div>
                    <div class="h2 fw-bold text-dark mb-0"><?= number_format($ubicacionesCount, 0, ',', '.') ?></div>
                    <small class="text-muted">Álbumes, cajas y tubos</small>
                </div>
                <div class="kpi-icon kpi-icon-slate">
                    <i class="bi bi-box-seam"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Últimas 5 monedas registradas -->
<div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white border-bottom py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h2 class="h6 fw-bold mb-0">
            <i class="bi bi-clock-history me-2 text-warning"></i>Últimas 5 monedas registradas
        </h2>
        <div class="d-flex gap-2">
            <a href="<?= e(url('modules/monedas/index.php')) ?>" class="btn btn-sm btn-outline-secondary">
                Ver inventario completo
            </a>
            <?php if (can('monedas.crear')): ?>
            <a href="<?= e(url('modules/monedas/crear.php')) ?>" class="btn btn-sm btn-dark">
                <i class="bi bi-plus-lg me-1"></i>Nueva Moneda
            </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-4" style="width: 60px;">Foto</th>
                    <th>Código</th>
                    <th>País</th>
                    <th>Denominación / Año</th>
                    <th class="text-center">Estado</th>
                    <th class="text-center">Cant. / Rep.</th>
                    <th>Ubicación</th>
                    <th class="text-end pe-4">Ficha</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($ultimasMonedas === []): ?>
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <i class="bi bi-coin fs-2 d-block mb-2 opacity-50"></i>
                            Aún no has registrado monedas en el inventario.
                            <?php if (can('monedas.crear')): ?>
                            <div class="mt-2">
                                <a href="<?= e(url('modules/monedas/crear.php')) ?>" class="btn btn-sm btn-dark">
                                    <i class="bi bi-plus-lg me-1"></i>Registrar primera moneda
                                </a>
                            </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($ultimasMonedas as $m): ?>
                        <?php
                        $thumbUrl = moneda_image_url($m['imagen_anverso']);
                        $consMeta = $conservaciones[$m['conservacion']] ?? $conservaciones['MBC'];
                        ?>
                        <tr>
                            <td class="ps-4">
                                <?php if ($thumbUrl !== null): ?>
                                    <img src="<?= e($thumbUrl) ?>" alt="<?= e($m['codigo_unico']) ?>" class="coin-thumb rounded-3 border">
                                <?php else: ?>
                                    <div class="coin-thumb-placeholder rounded-3 border d-flex align-items-center justify-content-center">
                                        <i class="bi bi-coin text-muted"></i>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="<?= e(url('modules/monedas/ver.php?id=' . (int) $m['id'])) ?>" class="badge text-bg-dark font-monospace text-decoration-none">
                                    <?= e($m['codigo_unico']) ?>
                                </a>
                            </td>
                            <td class="small fw-semibold"><?= e($m['pais_nombre']) ?></td>
                            <td class="small">
                                <span class="fw-semibold text-dark"><?= e($m['denominacion']) ?></span>
                                <span class="text-muted"> &middot; <?= (int) $m['anio'] ?></span>
                            </td>
                            <td class="text-center">
                                <span class="badge rounded-pill <?= e($consMeta['badge']) ?>"><?= e($consMeta['short']) ?></span>
                            </td>
                            <td class="text-center small">
                                <strong><?= (int) $m['cantidad'] ?></strong>
                                <span class="text-muted">/ <?= (int) $m['repetidas'] ?> rep.</span>
                            </td>
                            <td class="small">
                                <?php if (!empty($m['ubicacion_codigo'])): ?>
                                    <span class="badge text-bg-light border text-dark font-monospace"><?= e($m['ubicacion_codigo']) ?></span>
                                <?php else: ?>
                                    <span class="text-muted">&mdash;</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-4">
                                <a href="<?= e(url('modules/monedas/ver.php?id=' . (int) $m['id'])) ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye me-1"></i>Ver
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Resumen compacto por País y por Ubicación -->
<div class="row g-4 mt-1">
    <div class="col-12 col-xl-6">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0">
                    <i class="bi bi-globe-americas me-2 text-primary"></i>Resumen por País
                </h2>
                <a href="<?= e(url('modules/planillas/index.php')) ?>" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-file-earmark-spreadsheet me-1"></i>Ver Planilla Completa
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">País</th>
                            <th class="text-end">Variedades</th>
                            <th class="text-end">Piezas</th>
                            <th class="text-end pe-4">Valor Est.</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($resumenPaises === []): ?>
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted small">Sin monedas registradas por país todavía.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($resumenPaises as $rp): ?>
                                <tr>
                                    <td class="ps-4 small fw-semibold">
                                        <a href="<?= e(url('modules/planillas/index.php?pais_id=' . (int) $rp['id'])) ?>" class="text-decoration-none text-dark">
                                            <?= e($rp['nombre']) ?>
                                        </a>
                                    </td>
                                    <td class="text-end small"><?= number_format((int) $rp['variedades'], 0, ',', '.') ?></td>
                                    <td class="text-end small fw-semibold"><?= number_format((int) $rp['piezas'], 0, ',', '.') ?></td>
                                    <td class="text-end pe-4 small text-nowrap">$<?= number_format((float) $rp['valor_total'], 2, ',', '.') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-6">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0">
                    <i class="bi bi-box-seam me-2 text-success"></i>Resumen por Ubicación
                </h2>
                <a href="<?= e(url('modules/planillas/index.php')) ?>" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-file-earmark-spreadsheet me-1"></i>Ver Planilla Completa
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Ubicación</th>
                            <th class="text-end">Variedades</th>
                            <th class="text-end">Piezas</th>
                            <th class="text-end pe-4">Valor Est.</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($resumenUbicaciones === []): ?>
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted small">Sin ubicaciones registradas todavía.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($resumenUbicaciones as $ru): ?>
                                <tr>
                                    <td class="ps-4 small">
                                        <a href="<?= e(url('modules/planillas/index.php?ubicacion_id=' . (int) $ru['id'])) ?>" class="text-decoration-none text-dark">
                                            <span class="badge text-bg-light border text-dark font-monospace me-1"><?= e($ru['codigo']) ?></span>
                                            <span class="fw-semibold"><?= e($ru['nombre']) ?></span>
                                        </a>
                                    </td>
                                    <td class="text-end small"><?= number_format((int) $ru['variedades'], 0, ',', '.') ?></td>
                                    <td class="text-end small fw-semibold"><?= number_format((int) $ru['piezas'], 0, ',', '.') ?></td>
                                    <td class="text-end pe-4 small text-nowrap">$<?= number_format((float) $ru['valor_total'], 2, ',', '.') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
