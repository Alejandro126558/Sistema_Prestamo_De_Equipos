<?php
// Formulario de importación de usuarios con sus referencias válidas y la vista previa del CSV.
?>
<main class="main-content dashboard-main">
    <div class="dashboard-heading">
        <div>
            <p class="eyebrow">Panel del instructor / Usuarios</p>
            <h1>Importar usuarios</h1>
            <p class="page-description">Registra usuarios cargando un archivo CSV con la estructura del documento.</p>
        </div>
        <a class="button button-outline" href="<?= e($baseUrl) ?>/index.php?accion=plantilla_usuarios">
            Descargar CSV con datos actuales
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

    <section class="content-card import-card" aria-labelledby="import-users-title">
        <div class="section-heading">
            <div>
                <h2 id="import-users-title">Seleccionar archivo</h2>
                <p>Un CSV es un archivo de texto que organiza registros en filas y campos separados por coma o punto y coma.</p>
            </div>
            <span class="csv-badge">CSV · hasta 500 filas</span>
        </div>

        <form
            class="csv-form"
            method="post"
            action="<?= e($baseUrl) ?>/index.php?pagina=importar_usuarios"
            enctype="multipart/form-data"
        >
            <input type="hidden" name="accion" value="importar_usuarios">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="MAX_FILE_SIZE" value="2097152">
            <input
                type="file"
                id="archivo-csv"
                name="archivo_csv"
                accept=".csv,text/csv"
                data-file-input
                required
            >
            <label class="button button-outline file-picker" for="archivo-csv">Seleccionar archivo CSV</label>
            <span class="file-name" data-file-name>Ningún archivo seleccionado</span>
            <button class="button button-primary" type="submit">Importar usuarios</button>
            <a class="button button-quiet" href="<?= e($baseUrl) ?>/index.php?pagina=usuarios">Cancelar</a>
        </form>

        <div class="csv-guidance">
            <p><strong>Descarga:</strong> el CSV incluye los usuarios registrados al momento de descargarlo. Es una copia de los datos actuales; si se vuelve a importar, el sistema rechazará los registros que ya existan.</p>
            <p><strong>Qué valida el sistema:</strong> archivo CSV de hasta 2 MB y 500 filas; encabezados requeridos, filas con el mismo número de columnas, documentos no repetidos en el archivo ni ya registrados, roles existentes y fichas existentes cuando se indiquen.</p>
            <p><strong>Valores:</strong> Id_usu (máximo 20 caracteres), nom_usu (máximo 120) y Rol_usu son obligatorios. Apel_usu puede quedar vacío; ficha_usu y correo_usu también (si se escribe un correo, debe ser válido y no superar 150 caracteres). Id_estado_usu puede quedar vacío (se asigna Activo) o ser Activo/Inactivo.</p>
            <p><strong>Importante:</strong> todos los encabezados deben estar presentes aunque el valor de un campo sea opcional. Los aprendices se registran para identificarlos en el módulo de préstamos y no necesitan contraseña para este proceso; el acceso al panel está reservado al instructor.</p>
        </div>
    </section>

    <details class="reference-details">
        <summary>Consultar identificadores válidos y vista previa del CSV</summary>
        <section class="csv-preview" data-csv-preview data-csv-kind="usuarios" hidden aria-live="polite">
            <h3>Vista previa de campos reconocidos</h3>
            <p data-preview-status>Selecciona un archivo CSV para ver cómo se interpretan sus encabezados y una fila de ejemplo.</p>
            <div class="table-wrap" data-preview-table-wrap hidden>
                <table>
                    <thead>
                    <tr>
                        <th>Campo esperado</th>
                        <th>Encabezado detectado</th>
                        <th>Ejemplo de valor</th>
                        <th>Valor obligatorio</th>
                    </tr>
                    </thead>
                    <tbody data-preview-rows></tbody>
                </table>
            </div>
        </section>
        <div class="reference-grid">
            <section>
                <h3>Roles</h3>
                <?php if ($referencias['roles'] === []): ?>
                    <p class="empty-note">No hay roles registrados.</p>
                <?php else: ?>
                    <ul>
                        <?php foreach ($referencias['roles'] as $rol): ?>
                            <li><code><?= e($rol['id_rol']) ?></code> — <?= e($rol['nombre_rol']) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
            <section>
                <h3>Formaciones</h3>
                <?php if ($referencias['formaciones'] === []): ?>
                    <p class="empty-note">No hay formaciones registradas.</p>
                <?php else: ?>
                    <ul>
                        <?php foreach ($referencias['formaciones'] as $formacion): ?>
                            <li><code><?= e($formacion['Ficha_forma']) ?></code> — <?= e($formacion['Nom_forma']) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        </div>
    </details>
</main>
