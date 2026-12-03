<?php
// Formulario público de acceso; recibe el mensaje del servidor y el documento previamente enviado.
?>
<main class="main-content login-main">
    <section class="login-card" aria-labelledby="login-title">
        <h1 id="login-title">Iniciar sesión</h1>
        <p class="login-subtitle">Sistema de préstamo de equipos</p>

        <?php if ($errorMessage !== ''): ?>
            <div class="alert alert-error" role="alert">
                <?= e($errorMessage) ?>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= e($baseUrl) ?>/index.php" class="login-form" data-login-form novalidate>
            <input type="hidden" name="accion" value="login">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <label for="documento">Documento</label>
            <input
                type="text"
                id="documento"
                name="documento"
                value="<?= e($documento) ?>"
                placeholder="Ingrese su documento"
                autocomplete="username"
                maxlength="20"
                aria-describedby="documento-error"
                aria-invalid="false"
                required
            >
            <small class="field-validation" id="documento-error" data-validation-for="documento" aria-live="polite"></small>

            <label for="contrasena">Contraseña</label>
            <div class="password-field">
                <input
                    type="password"
                    id="contrasena"
                    name="contrasena"
                    placeholder="Ingrese su contraseña"
                    autocomplete="current-password"
                    aria-describedby="contrasena-error"
                    aria-invalid="false"
                    required
                >
                <button
                    type="button"
                    class="password-toggle"
                    data-toggle-password
                    aria-label="Mostrar contraseña"
                    aria-pressed="false"
                >
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z"></path>
                        <circle cx="12" cy="12" r="2.7"></circle>
                    </svg>
                </button>
            </div>
            <small class="field-validation" id="contrasena-error" data-validation-for="contrasena" aria-live="polite"></small>

            <button type="submit" class="button button-primary login-submit">Ingresar</button>
        </form>

        <p class="login-note">Acceso exclusivo para usuarios autorizados</p>
    </section>
</main>
