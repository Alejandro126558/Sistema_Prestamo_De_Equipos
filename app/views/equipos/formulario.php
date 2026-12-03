<?php
// Formulario de importación; usa referencias válidas y el token CSRF preparados por el enrutador.
?>
<main class="main-content dashboard-main">
    <div class="dashboard-heading">
        <div>
            <p class="eyebrow">Panel del instructor / Equipos</p>
            <h1>Importar equipos</h1>
            <p class="page-description">Registra equipos cargando un archivo CSV.</p>
        </div>
        <a class="button button-outline" href="<?= e($baseUrl) ?>/index.php?accion=plantilla_equipos">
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

    <section class="content-card import-card" aria-labelledby="import-title">
        <div class="section-heading">
            <div>
                <h2 id="import-title">Seleccionar archivo</h2>
                <p>Un CSV es un archivo de texto que organiza registros en filas y campos separados por coma o punto y coma.</p>
            </div>
            <span class="csv-badge">CSV · hasta 500 filas</span>
        </div>

        <form
            class="csv-form"
            method="post"
            action="<?= e($baseUrl) ?>/index.php?pagina=importar_equipos"
            enctype="multipart/form-data"
        >
            <input type="hidden" name="accion" value="importar_equipos">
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
            <button class="button button-primary" type="submit">Importar equipos</button>
            <a class="button button-quiet" href="<?= e($baseUrl) ?>/index.php?pagina=equipos">Cancelar</a>
        </form>

        <div class="csv-guidance">
            <p><strong>Descarga:</strong> el CSV incluye los equipos registrados al momento de descargarlo. Es una copia de los datos actuales; si se vuelve a importar, el sistema rechazará los registros que ya existan.</p>
            <p><strong>Qué valida el sistema:</strong> archivo CSV de hasta 2 MB y 500 filas; encabezados requeridos, filas con el mismo número de columnas, serial y código de inventario no repetidos en el archivo ni registrados previamente, tipo y modelo existentes, y ambiente existente cuando se indique.</p>
            <p><strong>Valores:</strong> serial, código de inventario, tipo y modelo son obligatorios. Id_ambiente y descripcion pueden quedar vacíos. Estado_pc puede quedar vacío (se asigna Disponible) o ser Disponible/Mantenimiento. No se puede importar un equipo como Prestado.</p>
            <p><strong>Importante:</strong> todos los encabezados deben estar presentes aunque el valor de un campo sea opcional. Se aceptan separadores coma y punto y coma.</p>
        </div>
    </section>

    <details class="reference-details">
        <summary>Consultar identificadores válidos y vista previa del CSV</summary>
        <section class="csv-preview" data-csv-preview data-csv-kind="equipos" hidden aria-live="polite">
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
                <h3>Tipos de equipo</h3>
                <?php if ($referencias['tipos'] === []): ?>
                    <p class="empty-note">No hay tipos registrados.</p>
                <?php else: ?>
                    <ul>
                        <?php foreach ($referencias['tipos'] as $tipo): ?>
                            <li><code><?= e($tipo['id_tipo_equipo']) ?></code> — <?= e($tipo['nombre_tipo']) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
            <section>
                <h3>Modelos</h3>
                <?php if ($referencias['modelos'] === []): ?>
                    <p class="empty-note">No hay modelos registrados.</p>
                <?php else: ?>
                    <ul>
                        <?php foreach ($referencias['modelos'] as $modelo): ?>
                            <li><code><?= e($modelo['id_modelo']) ?></code> — <?= e($modelo['nombre_marca']) ?> <?= e($modelo['nombre_modelo']) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
            <section>
                <h3>Ambientes</h3>
                <?php if ($referencias['ambientes'] === []): ?>
                    <p class="empty-note">No hay ambientes registrados.</p>
                <?php else: ?>
                    <ul>
                        <?php foreach ($referencias['ambientes'] as $ambiente): ?>
                            <li><code><?= e($ambiente['id_ambiente']) ?></code> — <?= e($ambiente['nombre_ambiente']) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        </div>
    </details>
</main>