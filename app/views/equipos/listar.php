<?php
// Presenta el inventario, sus indicadores y las acciones disponibles para cada estado de equipo.
?>
<main class="main-content dashboard-main">
    <div class="dashboard-heading">
        <div>
            <p class="eyebrow">Panel del instructor</p>
            <h1>Equipos</h1>
            <p class="page-description">Consulta el inventario y administra el estado de los equipos.</p>
        </div>
        <a class="button button-primary" href="<?= e($baseUrl) ?>/index.php?pagina=importar_equipos">
            Importar equipos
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
        ['titulo' => 'Equipos registrados', 'valor' => $reportes['total'], 'detalle' => 'Total en el inventario'],
        ['titulo' => 'Disponibles', 'valor' => $reportes['disponibles'], 'detalle' => 'Listos para préstamo'],
        ['titulo' => 'Prestados', 'valor' => $reportes['prestados'], 'detalle' => 'En uso por aprendices'],
        ['titulo' => 'En mantenimiento', 'valor' => $reportes['mantenimiento'], 'detalle' => 'No disponibles para préstamo'],
    ];
    require __DIR__ . '/../layouts/report-cards.php';
    ?>

    <section class="content-card inventory-card" aria-labelledby="inventory-title">
        <div class="section-heading">
            <div>
                <h2 id="inventory-title">Inventario de equipos</h2>
                <p><?= count($equipos) ?> equipo(s) registrado(s)</p>
            </div>
        </div>

        <?php if ($equipos === []): ?>
            <div class="empty-state">Todavía no hay equipos registrados.</div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                    <tr>
                        <th>Código</th>
                        <th>Serial</th>
                        <th>Tipo</th>
                        <th>Marca y modelo</th>
                        <th>Ambiente</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($equipos as $equipo): ?>
                        <tr>
                            <td><?= e($equipo['codigo_inventario']) ?></td>
                            <td><?= e($equipo['Serial_pc']) ?></td>
                            <td><?= e($equipo['nombre_tipo']) ?></td>
                            <td><?= e($equipo['nombre_marca'] . ' ' . $equipo['nombre_modelo']) ?></td>
                            <td><?= e($equipo['nombre_ambiente'] ?? 'Sin asignar') ?></td>
                            <td><span class="status-badge status-<?= e(strtolower($equipo['Estado_pc'])) ?>"><?= e($equipo['Estado_pc']) ?></span></td>
                            <td>
                                <?php if ($equipo['Estado_pc'] === 'Disponible' || $equipo['Estado_pc'] === 'Mantenimiento'): ?>
                                    <?php $accionEstado = $equipo['Estado_pc'] === 'Disponible' ? 'inactivar' : 'activar'; ?>
                                    <form method="post" action="<?= e($baseUrl) ?>/index.php?pagina=equipos">
                                        <input type="hidden" name="accion" value="cambiar_estado_equipo">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="serial" value="<?= e($equipo['Serial_pc']) ?>">
                                        <input type="hidden" name="cambio" value="<?= e($accionEstado) ?>">
                                        <button
                                            class="button <?= $accionEstado === 'inactivar' ? 'button-danger' : 'button-success' ?> button-small"
                                            type="submit"
                                        ><?= $accionEstado === 'inactivar' ? 'Inactivar' : 'Activar' ?></button>
                                    </form>
                                <?php else: ?>
                                    <span class="action-unavailable">No disponible</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>