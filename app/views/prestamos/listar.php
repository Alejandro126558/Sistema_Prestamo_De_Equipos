<?php
// Tabla de préstamos y sus indicadores; los datos se entregan desde PrestamoController.
?>
<main class="main-content dashboard-main">
    <div class="dashboard-heading">
        <div>
            <p class="eyebrow">Panel del instructor</p>
            <h1>Préstamos</h1>
            <p class="page-description">Consulta los préstamos vigentes e históricos de equipos.</p>
        </div>
        <a class="button button-primary" href="<?= e($baseUrl) ?>/index.php?pagina=solicitar_prestamo">
            Solicitar préstamo
        </a>
    </div>

    <?php if ($flashMessage !== null): ?>
        <div class="alert <?= $flashMessage['tipo'] === 'error' ? 'alert-error' : 'alert-success' ?>" role="status">
            <?= e($flashMessage['mensaje']) ?>
        </div>
    <?php endif; ?>

    <?php if ($errorMessage !== ''): ?>
        <div class="alert alert-error" role="alert"><?= e($errorMessage) ?></div>
    <?php endif; ?>

    <?php
    $tarjetasReporte = [
        ['titulo' => 'Préstamos registrados', 'valor' => $reportes['total'], 'detalle' => 'Incluye activos e históricos'],
        ['titulo' => 'Vigentes', 'valor' => $reportes['vigentes'], 'detalle' => 'Equipos actualmente prestados'],
        ['titulo' => 'Vencidos', 'valor' => $reportes['vencidos'], 'detalle' => 'Devolución prevista superada'],
        ['titulo' => 'Devueltos', 'valor' => $reportes['devueltos'], 'detalle' => 'Préstamos cerrados'],
    ];
    require __DIR__ . '/../layouts/report-cards.php';
    ?>

    <section class="content-card inventory-card" aria-labelledby="loans-title">
        <div class="section-heading">
            <div>
                <h2 id="loans-title">Préstamos registrados</h2>
                <p><?= count($prestamos) ?> préstamo(s)</p>
            </div>
        </div>

        <?php if ($prestamos === []): ?>
            <div class="empty-state">Todavía no hay préstamos registrados.</div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                    <tr>
                        <th>Aprendiz</th>
                        <th>Ficha / Formación</th>
                        <th>Equipo</th>
                        <th>Entrega</th>
                        <th>Devolución prevista</th>
                        <th>Estado</th>
                        <th>Multa</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($prestamos as $prestamo): ?>
                        <tr>
                            <td>
                                <?= e(trim($prestamo['nom_usu'] . ' ' . $prestamo['Apel_usu'])) ?><br>
                                <small><?= e($prestamo['documento_aprendiz']) ?></small>
                            </td>
                            <td>
                                <?= e($prestamo['ficha_usu'] ?? 'Sin ficha') ?><br>
                                <small><?= e($prestamo['Nom_forma'] ?? 'Sin formación') ?></small>
                            </td>
                            <td>
                                <?= e($prestamo['codigo_inventario']) ?> · <?= e($prestamo['nombre_tipo']) ?><br>
                                <small><?= e($prestamo['nombre_marca'] . ' ' . $prestamo['nombre_modelo']) ?></small>
                            </td>
                            <td><?= e($prestamo['fecha_hora_entrega']) ?></td>
                            <td><?= e($prestamo['fecha_hora_devolucion_prevista']) ?></td>
                            <td>
                                <span class="status-badge <?= $prestamo['estado'] === 'Vigente' ? 'status-prestado' : '' ?>">
                                    <?= e($prestamo['estado']) ?>
                                </span>
                            </td>
                            <td><?= e($prestamo['estado_multa'] ?? '—') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>
