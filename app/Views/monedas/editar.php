<?php
declare(strict_types=1);

use App\Core\Url;
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold text-dark mb-1">
            Editar Moneda <span class="badge text-bg-dark font-monospace fs-6 align-middle ms-1"><?= Url::e($moneda['codigo_unico']) ?></span>
        </h1>
        <p class="text-muted mb-0">Actualiza los datos numismáticos, ubicación física o fotografías de esta pieza.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= Url::e(Url::to('/monedas/ver/' . (int) $moneda['id'])) ?>" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-eye me-1"></i>Ver Ficha
        </a>
        <a href="<?= Url::e(Url::to('/monedas')) ?>" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Inventario
        </a>
    </div>
</div>

<?php require __DIR__ . '/_form.php'; ?>
