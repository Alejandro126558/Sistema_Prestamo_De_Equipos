<?php
// Reutiliza el mismo diseño de tarjetas en los reportes de todos los módulos.
?>
<section class="report-grid" aria-label="Reportes del módulo">
    <?php foreach ($tarjetasReporte as $tarjeta): ?>
        <article class="report-card">
            <p><?= e($tarjeta['titulo']) ?></p>
            <strong><?= e($tarjeta['valor']) ?></strong>
            <small><?= e($tarjeta['detalle']) ?></small>
        </article>
    <?php endforeach; ?>
</section>
