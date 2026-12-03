document.addEventListener('DOMContentLoaded', () => {
    const botonVisibilidad = document.querySelector('[data-toggle-password]');
    const campoContrasena = document.querySelector('#contrasena');

    if (botonVisibilidad && campoContrasena) {
        botonVisibilidad.addEventListener('click', () => {
            const mostrar = campoContrasena.type === 'password';
            campoContrasena.type = mostrar ? 'text' : 'password';
            botonVisibilidad.setAttribute('aria-pressed', String(mostrar));
            botonVisibilidad.setAttribute(
                'aria-label',
                mostrar ? 'Ocultar contraseña' : 'Mostrar contraseña'
            );
        });
    }

    const selectorArchivo = document.querySelector('[data-file-input]');
    const nombreArchivo = document.querySelector('[data-file-name]');

    if (selectorArchivo && nombreArchivo) {
        selectorArchivo.addEventListener('change', () => {
            nombreArchivo.textContent = selectorArchivo.files?.[0]?.name
                ?? 'Ningún archivo seleccionado';
        });
    }
});