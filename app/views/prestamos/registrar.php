<?php
// Formulario de alta con aprendices elegibles, equipos disponibles y fecha mínima calculada.
?>
<main class="main-content dashboard-main">
    <div class="dashboard-heading">
        <div>
            <p class="eyebrow">Panel del instructor / Préstamos</p>
            <h1>Solicitar préstamo</h1>
            <p class="page-description">Selecciona un aprendiz habilitado, un equipo disponible y la fecha prevista de devolución.</p>
        </div>
        <a class="button button-outline" href="<?= e($baseUrl) ?>/index.php?pagina=prestamos">Volver a préstamos</a>
    </div>

    <?php if ($flashMessage !== null): ?>
        <div class="alert <?= $flashMessage['tipo'] === 'error' ? 'alert-error' : 'alert-success' ?>" role="status">
            <?= e($flashMessage['mensaje']) ?>
        </div>
    <?php endif; ?>

    <?php if ($errorMessage !== ''): ?>
        <div class="alert alert-error" role="alert"><?= e($errorMessage) ?></div>
    <?php endif; ?>

    <section class="content-card" aria-labelledby="request-loan-title">
        <div class="section-heading">
            <div>
                <h2 id="request-loan-title">Datos del préstamo</h2>
                <p>Solo aparecen aprendices activos sin préstamo vigente ni multas registradas.</p>
            </div>
        </div>

        <?php if ($opciones['aprendices'] === []): ?>
            <div class="alert alert-error" role="status">
                No hay aprendices habilitados. Verifica que estén activos, tengan ficha y no tengan préstamos vigentes ni multas.
            </div>
        <?php endif; ?>
        <?php if ($opciones['equipos'] === []): ?>
            <div class="alert alert-error" role="status">No hay equipos disponibles para prestar.</div>
        <?php endif; ?>

        <form class="loan-form" method="post" action="<?= e($baseUrl) ?>/index.php?pagina=solicitar_prestamo">
            <input type="hidden" name="accion" value="registrar_prestamo">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <div class="loan-form-grid">
                <div class="loan-field">
                    <label for="documento-aprendiz">Aprendiz</label>
                    <select id="documento-aprendiz" name="documento_aprendiz" required <?= $opciones['aprendices'] === [] ? 'disabled' : '' ?>>
                        <option value="">Selecciona un aprendiz</option>
                        <?php foreach ($opciones['aprendices'] as $aprendiz): ?>
                            <option value="<?= e($aprendiz['Id_usu']) ?>">
                                <?= e(trim($aprendiz['nom_usu'] . ' ' . $aprendiz['Apel_usu'])) ?>
                                — Documento <?= e($aprendiz['Id_usu']) ?>
                                — Ficha <?= e($aprendiz['ficha_usu']) ?>
                                — <?= e($aprendiz['Nom_forma']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small>La ficha y la formación se muestran para identificar al aprendiz.</small>
                </div>

                <div class="loan-field">
                    <label for="serial-equipo">Equipo</label>
                    <select id="serial-equipo" name="serial" required <?= $opciones['equipos'] === [] ? 'disabled' : '' ?>>
                        <option value="">Selecciona un equipo disponible</option>
                        <?php foreach ($opciones['equipos'] as $equipo): ?>
                            <option value="<?= e($equipo['Serial_pc']) ?>">
                                <?= e($equipo['codigo_inventario']) ?> — <?= e($equipo['nombre_tipo']) ?>
                                <?= e($equipo['nombre_marca'] . ' ' . $equipo['nombre_modelo']) ?>
                                (<?= e($equipo['Serial_pc']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="loan-field">
                    <label for="fecha-devolucion">Fecha y hora prevista de devolución</label>
                    <input
                        type="datetime-local"
                        id="fecha-devolucion"
                        name="fecha_devolucion"
                        min="<?= e($opciones['fechaMinima']) ?>"
                        required
                    >
                </div>
            </div>

            <p class="form-help">
                Al confirmar, el préstamo se registra como vigente y el equipo cambia a estado Prestado.
                La operación verifica nuevamente la disponibilidad antes de guardar.
            </p>

            <div class="loan-form-actions">
                <button
                    class="button button-primary"
                    type="submit"
                    <?= $opciones['aprendices'] === [] || $opciones['equipos'] === [] ? 'disabled' : '' ?>
                >Registrar préstamo</button>
                <a class="button button-quiet" href="<?= e($baseUrl) ?>/index.php?pagina=prestamos">Cancelar</a>
            </div>
        </form>
    </section>
</main>