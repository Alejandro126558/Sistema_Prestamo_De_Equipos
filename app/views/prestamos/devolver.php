<?php
// Formulario de recepción para un préstamo vigente; maneja también el caso de préstamo no disponible.
?>
<main class="main-content dashboard-main">
    <div class="dashboard-heading">
        <div>
            <p class="eyebrow">Panel del instructor / Devoluciones</p>
            <h1>Recibir devolución</h1>
            <p class="page-description">Registra la condición en que se recibe el equipo prestado.</p>
        </div>
        <a class="button button-outline" href="<?= e($baseUrl) ?>/index.php?pagina=devoluciones">Volver a devoluciones</a>
    </div>

    <?php if ($errorMessage !== ''): ?>
        <div class="alert alert-error" role="alert"><?= e($errorMessage) ?></div>
    <?php endif; ?>

    <?php if ($flashMessage !== null): ?>
        <div class="alert <?= $flashMessage['tipo'] === 'error' ? 'alert-error' : 'alert-success' ?>" role="status">
            <?= e($flashMessage['mensaje']) ?>
        </div>
    <?php endif; ?>

    <?php if ($prestamo === null): ?>
        <section class="content-card">
            <div class="empty-state">El préstamo ya fue devuelto, no existe o no está disponible para recibir.</div>
        </section>
    <?php else: ?>
        <section class="content-card" aria-labelledby="return-form-title">
            <div class="section-heading">
                <div>
                    <h2 id="return-form-title">Datos del préstamo #<?= e($prestamo['id_prestamo']) ?></h2>
                    <p>Verifica la identidad del aprendiz y el equipo antes de confirmar.</p>
                </div>
            </div>

            <dl class="loan-summary">
                <div>
                    <dt>Aprendiz</dt>
                    <dd><?= e(trim($prestamo['nom_usu'] . ' ' . $prestamo['Apel_usu'])) ?> (<?= e($prestamo['Id_usu']) ?>)</dd>
                </div>
                <div>
                    <dt>Ficha y formación</dt>
                    <dd><?= e($prestamo['ficha_usu']) ?> · <?= e($prestamo['Nom_forma']) ?></dd>
                </div>
                <div>
                    <dt>Equipo</dt>
                    <dd><?= e($prestamo['codigo_inventario']) ?> · <?= e($prestamo['nombre_tipo']) ?> · <?= e($prestamo['nombre_marca'] . ' ' . $prestamo['nombre_modelo']) ?></dd>
                </div>
                <div>
                    <dt>Devolución prevista</dt>
                    <dd><?= e($prestamo['fecha_hora_devolucion_prevista']) ?></dd>
                </div>
            </dl>

            <form class="return-form" method="post" action="<?= e($baseUrl) ?>/index.php?pagina=registrar_devolucion">
                <input type="hidden" name="accion" value="registrar_devolucion">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="id_prestamo" value="<?= e($prestamo['id_prestamo']) ?>">

                <div class="loan-field">
                    <label for="condicion">Condición del equipo</label>
                    <select id="condicion" name="condicion" required>
                        <option value="">Selecciona la condición</option>
                        <option value="Bueno">Bueno</option>
                        <option value="Dañado">Dañado</option>
                        <option value="Incompleto">Incompleto</option>
                    </select>
                    <small>Bueno deja el equipo Disponible; Dañado o Incompleto lo envía a Mantenimiento.</small>
                </div>

                <div class="loan-field">
                    <label for="observaciones">Observaciones (opcional)</label>
                    <textarea id="observaciones" name="observaciones" rows="4" maxlength="5000"></textarea>
                    <small>Máximo 5000 caracteres.</small>
                </div>

                <p class="form-help">
                    Si la devolución se recibe después de la fecha prevista, se registrará una multa automáticamente.
                    Las horas de retraso se cobran con la tarifa ordinaria en días hábiles y la tarifa de fin de semana
                    en sábado o domingo.
                </p>

                <div class="loan-form-actions">
                    <button class="button button-primary" type="submit">Confirmar devolución</button>
                    <a class="button button-quiet" href="<?= e($baseUrl) ?>/index.php?pagina=devoluciones">Cancelar</a>
                </div>
            </form>
        </section>
    <?php endif; ?>
</main>