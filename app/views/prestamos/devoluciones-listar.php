<?php
// Combina las devoluciones pendientes con el historial y sus métricas de recepción.
?>
<main class="main-content dashboard-main">
    <div class="dashboard-heading">
        <div>
            <p class="eyebrow">Panel del instructor</p>
            <h1>Devoluciones</h1>
            <p class="page-description">Recibe equipos prestados y consulta el historial de devoluciones.</p>
        </div>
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
        ['titulo' => 'Devoluciones registradas', 'valor' => $reportes['total'], 'detalle' => 'Total histórico'],
        ['titulo' => 'Recibidas hoy', 'valor' => $reportes['hoy'], 'detalle' => 'En la fecha actual'],
        ['titulo' => 'En buen estado', 'valor' => $reportes['buen_estado'], 'detalle' => 'Equipo marcado como Bueno'],
        ['titulo' => 'Con novedad', 'valor' => $reportes['con_novedad'], 'detalle' => 'Dañado o incompleto'],
    ];
    require __DIR__ . '/../layouts/report-cards.php';
    ?>

    <section class="content-card inventory-card" aria-labelledby="pending-returns-title">
        <div class="section-heading">
            <div>
                <h2 id="pending-returns-title">Préstamos pendientes de devolución</h2>
                <p><?= count($pendientes) ?> equipo(s) prestado(s)</p>
            </div>
        </div>

        <?php if ($pendientes === []): ?>
            <div class="empty-state">No hay préstamos vigentes pendientes de devolución.</div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                    <tr>
                        <th>Aprendiz</th>
                        <th>Ficha / Formación</th>
                        <th>Equipo</th>
                        <th>Fecha de entrega</th>
                        <th>Devolución prevista</th>
                        <th>Acción</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($pendientes as $pendiente): ?>
                        <tr>
                            <td>
                                <?= e(trim($pendiente['nom_usu'] . ' ' . $pendiente['Apel_usu'])) ?><br>
                                <small><?= e($pendiente['Id_usu']) ?></small>
                            </td>
                            <td>
                                <?= e($pendiente['ficha_usu']) ?><br>
                                <small><?= e($pendiente['Nom_forma']) ?></small>
                            </td>
                            <td>
                                <?= e($pendiente['codigo_inventario']) ?> · <?= e($pendiente['nombre_tipo']) ?><br>
                                <small><?= e($pendiente['nombre_marca'] . ' ' . $pendiente['nombre_modelo']) ?></small>
                            </td>
                            <td><?= e($pendiente['fecha_hora_entrega']) ?></td>
                            <td><?= e($pendiente['fecha_hora_devolucion_prevista']) ?></td>
                            <td>
                                <a
                                    class="button button-primary button-small"
                                    href="<?= e($baseUrl) ?>/index.php?pagina=registrar_devolucion&amp;id=<?= e($pendiente['id_prestamo']) ?>"
                                >Recibir devolución</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="content-card inventory-card" aria-labelledby="return-history-title">
        <div class="section-heading">
            <div>
                <h2 id="return-history-title">Historial de devoluciones</h2>
                <p><?= count($devoluciones) ?> devolución(es) registrada(s)</p>
            </div>
        </div>

        <?php if ($devoluciones === []): ?>
            <div class="empty-state">Todavía no hay devoluciones registradas.</div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                    <tr>
                        <th>Recibido</th>
                        <th>Aprendiz</th>
                        <th>Ficha / Formación</th>
                        <th>Equipo</th>
                        <th>Condición</th>
                        <th>Multa</th>
                        <th>Observaciones</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($devoluciones as $devolucion): ?>
                        <tr>
                            <td><?= e($devolucion['fecha_hora_recepcion']) ?></td>
                            <td>
                                <?= e(trim($devolucion['nom_usu'] . ' ' . $devolucion['Apel_usu'])) ?><br>
                                <small><?= e($devolucion['documento_aprendiz']) ?></small>
                            </td>
                            <td>
                                <?= e($devolucion['ficha_usu'] ?? 'Sin ficha') ?><br>
                                <small><?= e($devolucion['Nom_forma'] ?? 'Sin formación') ?></small>
                            </td>
                            <td><?= e($devolucion['codigo_inventario']) ?> · <?= e($devolucion['nombre_tipo']) ?></td>
                            <td><?= e($devolucion['condiciones_entrega'] ?? 'Sin condición') ?></td>
                            <td>
                                <?php if ($devolucion['valor_total'] !== null): ?>
                                    <?= e(number_format((float) $devolucion['valor_total'], 2, ',', '.')) ?>
                                    (<?= e($devolucion['estado_multa']) ?>)
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                            <td><?= e($devolucion['observaciones'] ?? '—') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>
