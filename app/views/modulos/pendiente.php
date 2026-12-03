<?php
// Vista temporal para módulos que todavía no tienen una pantalla funcional.
?>
<main class="main-content dashboard-main">
    <div class="dashboard-heading">
        <div>
            <p class="eyebrow">Panel del instructor</p>
            <h1><?= e($nombreModulo) ?></h1>
            <p class="page-description">Módulo del sistema de préstamo de equipos.</p>
        </div>
    </div>

    <section class="content-card module-placeholder">
        <span class="module-placeholder-icon" aria-hidden="true"><?= e(mb_substr($nombreModulo, 0, 1)) ?></span>
        <h2>Módulo en preparación</h2>
        <p>La sección de <?= e(mb_strtolower($nombreModulo)) ?> todavía no está implementada.</p>
        <p>Por ahora puedes consultar y administrar el inventario desde el módulo de equipos.</p>
        <a class="button button-primary" href="<?= e($baseUrl) ?>/index.php?pagina=equipos">Ir a equipos</a>
    </section>
</main>
