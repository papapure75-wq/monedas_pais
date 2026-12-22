<?php
declare(strict_types=1);

use App\Core\Url;
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold text-dark mb-1">Agregar Nueva Moneda</h1>
        <p class="text-muted mb-0">Registra una moneda en tu colección personal eligiendo su país, álbum y fotografías.</p>
    </div>
    <a href="<?= Url::e(Url::to('/monedas')) ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Volver al Inventario
    </a>
</div>

<?php require __DIR__ . '/_form.php'; ?>
