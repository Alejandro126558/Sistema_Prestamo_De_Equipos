<main class="main-content dashboard-main">
    <div class="dashboard-heading">
        <div>
            <p class="eyebrow">Panel del instructor / Equipos</p>
            <h1>Importar equipos</h1>
            <p class="page-description">Registra equipos cargando un archivo CSV.</p>
        </div>
        <a class="button button-outline" href="<?= e($baseUrl) ?>/index.php?accion=plantilla_equipos">
            Descargar plantilla CSV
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
                <p>No se permite el registro manual desde este formulario.</p>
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

        <p class="form-help">
            Usa los encabezados de la plantilla. Tipo, modelo y ambiente deben ser sus identificadores existentes;
            deja Id_ambiente vacío si no aplica. Estado_pc puede ser Disponible o Mantenimiento.
        </p>
    </section>

    <details class="reference-details">
        <summary>Consultar identificadores válidos para el CSV</summary>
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