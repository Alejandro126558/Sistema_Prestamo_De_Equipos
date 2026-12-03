<main class="main-content dashboard-main">
    <div class="dashboard-heading">
        <div>
            <p class="eyebrow">Panel del instructor / Usuarios</p>
            <h1>Importar usuarios</h1>
            <p class="page-description">Registra usuarios cargando un archivo CSV con la estructura del documento.</p>
        </div>
        <a class="button button-outline" href="<?= e($baseUrl) ?>/index.php?accion=plantilla_usuarios">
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

    <section class="content-card import-card" aria-labelledby="import-users-title">
        <div class="section-heading">
            <div>
                <h2 id="import-users-title">Seleccionar archivo</h2>
                <p>El CSV debe contener los campos de la tabla USUARIO indicados en el PDF.</p>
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

        <p class="form-help">
            Encabezados requeridos: Id_usu, nom_usu, Apel_usu, ficha_usu, correo_usu, Rol_usu e Id_estado_usu.
            ficha_usu y correo_usu pueden quedar vacíos. El estado vacío se registra como Activo.
        </p>
        <p class="form-help">
            La estructura del PDF no incluye contraseña. Los usuarios importados no tendrán acceso al inicio de sesión
            hasta que se les asigne una contraseña.
        </p>
    </section>

    <details class="reference-details">
        <summary>Consultar identificadores válidos</summary>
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
