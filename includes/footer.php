<?php
declare(strict_types=1);

$isAuthLayout = $isAuthLayout ?? false;
?>
<?php if (!$isAuthLayout): ?>
        </main>

        <footer class="app-footer bg-white border-top py-3 px-3 px-lg-4 text-muted small d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span>&copy; <?= date('Y') ?> NumisControl &mdash; Sistema de Administración y Control Numismático</span>
            <span class="badge text-bg-light border">Fase 5 &middot; Roles y Usuarios</span>
        </footer>
    </div>
</div>
<?php endif; ?>

<!-- Bootstrap 5.3 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<!-- Scripts de la aplicación -->
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
