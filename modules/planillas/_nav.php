<?php
declare(strict_types=1);

/**
 * Cabecera común de Planillas y Reportes:
 * - Título y botones de Imprimir / Exportar CSV (ocultos al imprimir)
 * - Pestañas de navegación Bootstrap Nav Tabs (ocultas al imprimir)
 * - Encabezado formal visible exclusivamente en @media print
 *
 * Variables esperadas:
 * - $planillaTab ('maestra'|'variedades'|'repetidas'|'movimientos')
 * - $planillaTitulo (string)
 * - $planillaSubtitulo (string)
 * - $exportUrl (string)
 * - $filtrosResumen (string[])
 */
$user = current_user();
$filtrosTexto = $filtrosResumen !== [] ? implode(' | ', $filtrosResumen) : 'Ninguno (todos los registros)';
?>

<!-- Encabezado visible SOLO al imprimir -->
<div class="print-only-header mb-3 pb-2 border-bottom border-dark">
    <div class="d-flex justify-content-between align-items-end">
        <div>
            <div class="fw-bold text-uppercase" style="font-size: 13pt;">NumisControl &mdash; <?= e($planillaTitulo) ?></div>
            <div style="font-size: 9pt;"><strong>Filtros aplicados:</strong> <?= e($filtrosTexto) ?></div>
        </div>
        <div class="text-end" style="font-size: 8.5pt;">
            <div><strong>Emitido por:</strong> <?= e($user['name'] ?? 'Sistema') ?></div>
            <div><strong>Fecha:</strong> <?= e(date('d/m/Y H:i')) ?></div>
        </div>
    </div>
</div>

<!-- Cabecera de pantalla (oculta al imprimir) -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3 no-print">
    <div>
        <h1 class="h3 fw-bold text-dark mb-1"><?= e($planillaTitulo) ?></h1>
        <p class="text-muted mb-0"><?= e($planillaSubtitulo) ?></p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-outline-dark btn-sm d-inline-flex align-items-center gap-1" onclick="window.print()">
            <i class="bi bi-printer"></i>
            <span>Imprimir / Guardar PDF</span>
        </button>
        <a href="<?= e($exportUrl) ?>" class="btn btn-success btn-sm d-inline-flex align-items-center gap-1">
            <i class="bi bi-file-earmark-spreadsheet"></i>
            <span>Exportar Excel (CSV)</span>
        </a>
    </div>
</div>

<!-- Pestañas de navegación entre las 4 planillas -->
<ul class="nav nav-tabs mb-4 no-print" role="tablist">
    <li class="nav-item" role="presentation">
        <a class="nav-link <?= $planillaTab === 'maestra' ? 'active fw-semibold' : '' ?>" href="<?= e(url('modules/planillas/index.php')) ?>">
            <i class="bi bi-table me-1"></i>Planilla Maestra
        </a>
    </li>
    <li class="nav-item" role="presentation">
        <a class="nav-link <?= $planillaTab === 'variedades' ? 'active fw-semibold' : '' ?>" href="<?= e(url('modules/planillas/variedades.php')) ?>">
            <i class="bi bi-diagram-3 me-1"></i>Variedades Agrupadas
        </a>
    </li>
    <li class="nav-item" role="presentation">
        <a class="nav-link <?= $planillaTab === 'repetidas' ? 'active fw-semibold' : '' ?>" href="<?= e(url('modules/planillas/repetidas.php')) ?>">
            <i class="bi bi-arrow-left-right me-1"></i>Repetidas / Canje
        </a>
    </li>
    <li class="nav-item" role="presentation">
        <a class="nav-link <?= $planillaTab === 'movimientos' ? 'active fw-semibold' : '' ?>" href="<?= e(url('modules/planillas/movimientos.php')) ?>">
            <i class="bi bi-clock-history me-1"></i>Movimientos
        </a>
    </li>
</ul>
