<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';

require_permission('catalogos.gestionar');

$pdo = getDB();

// Procesar acciones POST (Crear, Editar, Eliminar) con validación CSRF y PRG
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? null;
    $action    = (string) ($_POST['action'] ?? '');

    if (!verify_csrf_token(is_string($csrfToken) ? $csrfToken : null)) {
        set_flash('danger', 'Token de seguridad inválido o expirado. Inténtalo nuevamente.');
        redirect('modules/paises/index.php');
    }

    if ($action === 'create' || $action === 'update') {
        $id        = (int) ($_POST['id'] ?? 0);
        $nombre    = trim((string) ($_POST['nombre'] ?? ''));
        $codigoIso = mb_strtoupper(trim((string) ($_POST['codigo_iso'] ?? '')));

        if ($nombre === '' || mb_strlen($nombre) < 2 || mb_strlen($nombre) > 100) {
            set_flash('danger', 'El nombre del país debe tener entre 2 y 100 caracteres.');
            redirect('modules/paises/index.php');
        }

        if ($codigoIso !== '' && (mb_strlen($codigoIso) > 5 || !preg_match('/^[A-Z0-9-]+$/', $codigoIso))) {
            set_flash('danger', 'El código ISO debe tener máximo 5 caracteres alfanuméricos en mayúsculas.');
            redirect('modules/paises/index.php');
        }

        $isoValue = $codigoIso === '' ? null : $codigoIso;

        if ($action === 'create') {
            $dupStmt = $pdo->prepare('SELECT id FROM paises WHERE nombre = :nombre LIMIT 1');
            $dupStmt->execute([':nombre' => $nombre]);

            if ($dupStmt->fetch()) {
                set_flash('danger', 'Ya existe un país registrado con el nombre "' . $nombre . '".');
                redirect('modules/paises/index.php');
            }

            $insertStmt = $pdo->prepare('INSERT INTO paises (nombre, codigo_iso) VALUES (:nombre, :codigo_iso)');
            $insertStmt->execute([
                ':nombre'     => $nombre,
                ':codigo_iso' => $isoValue,
            ]);

            set_flash('success', 'País "' . $nombre . '" registrado correctamente.');
            redirect('modules/paises/index.php');
        }

        // action === 'update'
        if ($id <= 0) {
            set_flash('danger', 'Identificador de país inválido.');
            redirect('modules/paises/index.php');
        }

        $existsStmt = $pdo->prepare('SELECT id FROM paises WHERE id = :id LIMIT 1');
        $existsStmt->execute([':id' => $id]);
        if (!$existsStmt->fetch()) {
            set_flash('danger', 'El país seleccionado no existe.');
            redirect('modules/paises/index.php');
        }

        $dupStmt = $pdo->prepare('SELECT id FROM paises WHERE nombre = :nombre AND id <> :id LIMIT 1');
        $dupStmt->execute([
            ':nombre' => $nombre,
            ':id'     => $id,
        ]);

        if ($dupStmt->fetch()) {
            set_flash('danger', 'Ya existe otro país registrado con el nombre "' . $nombre . '".');
            redirect('modules/paises/index.php');
        }

        $updateStmt = $pdo->prepare('UPDATE paises SET nombre = :nombre, codigo_iso = :codigo_iso WHERE id = :id');
        $updateStmt->execute([
            ':nombre'     => $nombre,
            ':codigo_iso' => $isoValue,
            ':id'         => $id,
        ]);

        set_flash('success', 'País "' . $nombre . '" actualizado correctamente.');
        redirect('modules/paises/index.php');
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);

        if ($id <= 0) {
            set_flash('danger', 'Identificador de país inválido.');
            redirect('modules/paises/index.php');
        }

        $paisStmt = $pdo->prepare('SELECT id, nombre FROM paises WHERE id = :id LIMIT 1');
        $paisStmt->execute([':id' => $id]);
        $pais = $paisStmt->fetch();

        if (!$pais) {
            set_flash('danger', 'El país que intentas eliminar no existe.');
            redirect('modules/paises/index.php');
        }

        // Verificar si existen monedas asociadas antes de eliminar
        $countStmt = $pdo->prepare('SELECT COUNT(*) FROM monedas WHERE pais_id = :id');
        $countStmt->execute([':id' => $id]);
        $monedasAsociadas = (int) $countStmt->fetchColumn();

        if ($monedasAsociadas > 0) {
            set_flash(
                'warning',
                sprintf(
                    'No se puede eliminar "%s" porque tiene %d %s en el inventario.',
                    $pais['nombre'],
                    $monedasAsociadas,
                    $monedasAsociadas === 1 ? 'moneda asociada' : 'monedas asociadas'
                )
            );
            redirect('modules/paises/index.php');
        }

        $deleteStmt = $pdo->prepare('DELETE FROM paises WHERE id = :id');
        $deleteStmt->execute([':id' => $id]);

        set_flash('success', 'País "' . $pais['nombre'] . '" eliminado correctamente.');
        redirect('modules/paises/index.php');
    }

    set_flash('danger', 'Acción no reconocida.');
    redirect('modules/paises/index.php');
}

// Listado de países con conteo real de monedas asociadas
$sql = 'SELECT
            p.id,
            p.nombre,
            p.codigo_iso,
            COUNT(m.id) AS total_monedas
        FROM paises p
        LEFT JOIN monedas m ON m.pais_id = p.id
        GROUP BY p.id, p.nombre, p.codigo_iso
        ORDER BY p.nombre ASC';
$paises = $pdo->query($sql)->fetchAll();

$pageTitle  = 'Países / Emisores';
$activePage = 'paises';

require __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold text-dark mb-1">Países / Emisores</h1>
        <p class="text-muted mb-0">Administra el catálogo de países y emisores numismáticos.</p>
    </div>
    <button
        type="button"
        class="btn btn-dark d-inline-flex align-items-center gap-2"
        data-bs-toggle="modal"
        data-bs-target="#paisModal"
        data-pais-mode="create"
    >
        <i class="bi bi-plus-lg"></i>
        <span>Nuevo País</span>
    </button>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white border-bottom py-3 px-4">
        <div class="row g-2 align-items-center">
            <div class="col-12 col-md-6 col-lg-5">
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0">
                        <i class="bi bi-search text-muted"></i>
                    </span>
                    <input
                        type="search"
                        id="searchPaises"
                        class="form-control border-start-0"
                        placeholder="Buscar por nombre o código ISO..."
                        data-table-filter="paisesTable"
                        aria-label="Buscar países"
                    >
                </div>
            </div>
            <div class="col-12 col-md-6 col-lg-7 text-md-end">
                <span class="text-muted small">
                    Mostrando <strong id="paisesCount"><?= count($paises) ?></strong> de <?= count($paises) ?> país(es)
                </span>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="paisesTable" data-count-target="paisesCount">
            <thead class="table-light">
                <tr>
                    <th class="ps-4" style="width: 70px;">#</th>
                    <th>País / Emisor</th>
                    <th style="width: 140px;">Código ISO</th>
                    <th class="text-center" style="width: 190px;">Monedas Asociadas</th>
                    <th class="text-end pe-4" style="width: 160px;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($paises === []): ?>
                    <tr>
                        <td colspan="5" class="text-center py-5 text-muted">
                            <i class="bi bi-globe-americas fs-2 d-block mb-2 opacity-50"></i>
                            No hay países registrados todavía.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($paises as $index => $pais): ?>
                        <?php $totalMonedas = (int) $pais['total_monedas']; ?>
                        <tr data-filter-text="<?= e(mb_strtolower($pais['nombre'] . ' ' . ($pais['codigo_iso'] ?? ''))) ?>">
                            <td class="ps-4 text-muted small"><?= $index + 1 ?></td>
                            <td class="fw-semibold text-dark"><?= e($pais['nombre']) ?></td>
                            <td>
                                <?php if (!empty($pais['codigo_iso'])): ?>
                                    <span class="badge text-bg-light border text-dark font-monospace">
                                        <?= e($pais['codigo_iso']) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted small">&mdash;</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <span class="badge rounded-pill <?= $totalMonedas > 0 ? 'text-bg-primary' : 'text-bg-secondary bg-opacity-25 text-dark' ?>">
                                    <?= number_format($totalMonedas, 0, ',', '.') ?>
                                </span>
                            </td>
                            <td class="text-end pe-4">
                                <div class="btn-group btn-group-sm" role="group" aria-label="Acciones para <?= e($pais['nombre']) ?>">
                                    <button
                                        type="button"
                                        class="btn btn-outline-primary"
                                        data-bs-toggle="modal"
                                        data-bs-target="#paisModal"
                                        data-pais-mode="edit"
                                        data-id="<?= (int) $pais['id'] ?>"
                                        data-nombre="<?= e($pais['nombre']) ?>"
                                        data-codigo-iso="<?= e($pais['codigo_iso'] ?? '') ?>"
                                        title="Editar país"
                                    >
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                    <button
                                        type="button"
                                        class="btn btn-outline-danger"
                                        data-bs-toggle="modal"
                                        data-bs-target="#deletePaisModal"
                                        data-id="<?= (int) $pais['id'] ?>"
                                        data-nombre="<?= e($pais['nombre']) ?>"
                                        data-monedas="<?= $totalMonedas ?>"
                                        title="Eliminar país"
                                    >
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <tr class="d-none" data-empty-search-row>
                        <td colspan="5" class="text-center py-4 text-muted">
                            <i class="bi bi-search me-1"></i>
                            No se encontraron países que coincidan con tu búsqueda.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Crear / Editar País -->
<div class="modal fade" id="paisModal" tabindex="-1" aria-labelledby="paisModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <form method="POST" action="<?= e(url('modules/paises/index.php')) ?>" data-validate-form="pais" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" id="paisAction" value="create">
                <input type="hidden" name="id" id="paisId" value="">

                <div class="modal-header border-bottom">
                    <h2 class="modal-title h5 fw-bold" id="paisModalLabel">Nuevo País</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body p-4">
                    <div data-form-alert></div>

                    <div class="mb-3">
                        <label for="paisNombre" class="form-label small fw-semibold">
                            Nombre del país o emisor <span class="text-danger">*</span>
                        </label>
                        <input
                            type="text"
                            class="form-control"
                            id="paisNombre"
                            name="nombre"
                            maxlength="100"
                            placeholder="Ej. Argentina, Imperio Romano..."
                            required
                        >
                    </div>

                    <div class="mb-0">
                        <label for="paisCodigoIso" class="form-label small fw-semibold">
                            Código ISO <span class="text-muted fw-normal">(opcional, máx. 5 caracteres)</span>
                        </label>
                        <input
                            type="text"
                            class="form-control font-monospace text-uppercase"
                            id="paisCodigoIso"
                            name="codigo_iso"
                            maxlength="5"
                            placeholder="Ej. VE, US, ES"
                            data-uppercase
                        >
                    </div>
                </div>

                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-dark" id="paisSubmitBtn">
                        <i class="bi bi-check-lg me-1"></i>Guardar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Confirmar Eliminación de País -->
<div class="modal fade" id="deletePaisModal" tabindex="-1" aria-labelledby="deletePaisModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <form method="POST" action="<?= e(url('modules/paises/index.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" id="deletePaisId" value="">

                <div class="modal-header border-bottom">
                    <h2 class="modal-title h5 fw-bold text-danger" id="deletePaisModalLabel">
                        <i class="bi bi-exclamation-triangle me-1"></i>Eliminar País
                    </h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body p-4">
                    <p class="mb-2">
                        ¿Estás seguro de que deseas eliminar el país <strong id="deletePaisNombre"></strong>?
                    </p>
                    <div id="deletePaisWarning" class="alert alert-warning small d-none mb-0" role="alert"></div>
                </div>

                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger" id="deletePaisSubmitBtn">
                        <i class="bi bi-trash me-1"></i>Eliminar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
