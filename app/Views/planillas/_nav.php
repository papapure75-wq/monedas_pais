<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Url;

$user         = Auth::currentUser();
$filtrosTexto = $filtrosResumen !== [] ? implode(' | ', $filtrosResumen) : 'Ninguno (toda la colección)';
?>

<!-- Encabezado visible SOLO al imprimir -->
<div class="print-only-header mb-3 pb-2 border-bottom border-dark">
    <div class="d-flex justify-content-between align-items-end">
        <div class="d-flex align-items-center gap-2">
            <img src="<?= Url::e(Url::asset('img/emblema-currensearch.png?v=' . APP_ASSET_VERSION)) ?>" alt="<?= Url::e(APP_NAME) ?>" class="print-brand-emblem">
            <div>
                <div class="fw-bold" style="font-size: 13pt; color: #0F2238;"><?= Url::e(APP_NAME) ?> &mdash; <?= Url::e($planillaTitulo) ?></div>
                <div style="font-size: 9pt;"><strong>Filtros aplicados:</strong> <?= Url::e($filtrosTexto) ?></div>
            </div>
        </div>
        <div class="text-end" style="font-size: 8.5pt;">
            <div><strong>Emitido por:</strong> <?= Url::e($user['name'] ?? 'Sistema') ?></div>
            <div><strong>Fecha:</strong> <?= Url::e(date('d/m/Y H:i')) ?></div>
        </div>
    </div>
</div>

<!-- Cabecera de pantalla -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3 no-print">
    <div>
        <h1 class="h3 fw-bold text-navy mb-1"><?= Url::e($planillaTitulo) ?></h1>
        <p class="text-muted mb-0"><?= Url::e($planillaSubtitulo) ?></p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-cs-outline-navy btn-sm d-inline-flex align-items-center gap-1" onclick="window.print()">
            <i class="bi bi-printer"></i><span>Imprimir / Guardar PDF</span>
        </button>
        <a href="<?= Url::e($exportUrl) ?>" class="btn btn-cs-gold btn-sm d-inline-flex align-items-center gap-1">
            <i class="bi bi-file-earmark-spreadsheet"></i><span>Exportar Excel (CSV)</span>
        </a>
    </div>
</div>

<!-- 3 Pestañas con subrayado dorado -->
<ul class="nav cs-nav-tabs mb-4 no-print" role="tablist">
    <li class="nav-item">
        <a class="nav-link <?= $planillaTab === 'general' ? 'active' : '' ?>" href="<?= Url::e(Url::to('/planillas')) ?>">
            <i class="bi bi-table me-1"></i>Planilla General
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $planillaTab === 'albumes' ? 'active' : '' ?>" href="<?= Url::e(Url::to('/planillas/albumes')) ?>">
            <i class="bi bi-journal-bookmark me-1"></i>Por Álbum
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $planillaTab === 'repetidas' ? 'active' : '' ?>" href="<?= Url::e(Url::to('/planillas/repetidas')) ?>">
            <i class="bi bi-arrow-left-right me-1"></i>Repetidas
        </a>
    </li>
</ul>
