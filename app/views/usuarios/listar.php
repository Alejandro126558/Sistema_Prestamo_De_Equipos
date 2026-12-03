<?php
// Muestra usuarios, indicadores y formularios protegidos para activar o inactivar cuentas.
?>
<main class="main-content dashboard-main">
    <div class="dashboard-heading">
        <div>
            <p class="eyebrow">Panel del instructor</p>
            <h1>Usuarios</h1>
            <p class="page-description">Consulta las personas registradas e importa nuevos usuarios desde un CSV.</p>
        </div>
        <a class="button button-primary" href="<?= e($baseUrl) ?>/index.php?pagina=importar_usuarios">
            Importar usuarios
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
        ['titulo' => 'Usuarios registrados', 'valor' => $reportes['total'], 'detalle' => 'Total de cuentas'],
        ['titulo' => 'Aprendices', 'valor' => $reportes['aprendices'], 'detalle' => 'Con rol de aprendiz'],
        ['titulo' => 'Instructores', 'valor' => $reportes['instructores'], 'detalle' => 'Con rol de instructor'],
        ['titulo' => 'Inactivos', 'valor' => $reportes['inactivos'], 'detalle' => 'Cuentas deshabilitadas'],
    ];
    require __DIR__ . '/../layouts/report-cards.php';
    ?>

    <section class="content-card inventory-card" aria-labelledby="users-title">
        <div class="section-heading">
            <div>
                <h2 id="users-title">Usuarios registrados</h2>
                <p><?= count($usuarios) ?> usuario(s) registrado(s)</p>
            </div>
        </div>

        <?php if ($usuarios === []): ?>
            <div class="empty-state">Todavía no hay usuarios registrados.</div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                    <tr>
                        <th>Documento</th>
                        <th>Nombre</th>
                        <th>Formación</th>
                        <th>Correo</th>
                        <th>Rol</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($usuarios as $usuario): ?>
                        <tr>
                            <td><?= e($usuario['Id_usu']) ?></td>
                            <td><?= e(trim($usuario['nom_usu'] . ' ' . $usuario['Apel_usu'])) ?></td>
                            <td><?= e($usuario['Nom_forma'] ?? 'Sin formación') ?></td>
                            <td><?= e($usuario['correo_usu'] ?? '—') ?></td>
                            <td><?= e($usuario['nombre_rol']) ?></td>
                            <td>
                                <span class="status-badge <?= $usuario['Id_estado_usu'] === 'Activo' ? '' : 'status-mantenimiento' ?>">
                                    <?= e($usuario['Id_estado_usu']) ?>
                                </span>
                            </td>
                            <td>
                                <?php
                                $accionEstado = $usuario['Id_estado_usu'] === 'Activo' ? 'inactivar' : 'activar';
                                ?>
                                <form method="post" action="<?= e($baseUrl) ?>/index.php?pagina=usuarios">
                                    <input type="hidden" name="accion" value="cambiar_estado_usuario">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="documento" value="<?= e($usuario['Id_usu']) ?>">
                                    <input type="hidden" name="cambio" value="<?= e($accionEstado) ?>">
                                    <button
                                        class="button <?= $accionEstado === 'inactivar' ? 'button-danger' : 'button-success' ?> button-small"
                                        type="submit"
                                    ><?= $accionEstado === 'inactivar' ? 'Inactivar' : 'Activar' ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>
