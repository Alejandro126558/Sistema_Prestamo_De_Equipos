// Interacciones compartidas: vista previa CSV, validación del acceso y controles de formularios.
const camposCsv = {
    equipos: [
        { nombre: 'Serial_pc', obligatorio: true },
        { nombre: 'Tipo_pc', obligatorio: true },
        { nombre: 'Model_pc', obligatorio: true },
        { nombre: 'Id_ambiente', obligatorio: false },
        { nombre: 'codigo_inventario', obligatorio: true },
        { nombre: 'Estado_pc', obligatorio: false },
        { nombre: 'descripcion', obligatorio: false },
    ],
    usuarios: [
        { nombre: 'Id_usu', obligatorio: true },
        { nombre: 'nom_usu', obligatorio: true },
        { nombre: 'Apel_usu', obligatorio: false },
        { nombre: 'ficha_usu', obligatorio: false },
        { nombre: 'correo_usu', obligatorio: false },
        { nombre: 'Rol_usu', obligatorio: true },
        { nombre: 'Id_estado_usu', obligatorio: false },
    ],
};

/** Cuenta apariciones respetando caracteres Unicode completos. */
function contarCaracter(texto, caracter) {
    return [...texto].filter((actual) => actual === caracter).length;
}

/** Elige coma o punto y coma según los encabezados de la primera línea. */
function detectarSeparador(texto) {
    const primeraLinea = texto.split(/\r\n|\r|\n/, 1)[0];
    return contarCaracter(primeraLinea, ';') > contarCaracter(primeraLinea, ',')
        ? ';'
        : ',';
}

/** Convierte texto CSV en filas y respeta separadores y saltos de línea entre comillas. */
function leerFilasCsv(texto, separador) {
    const filas = [];
    let fila = [];
    let valor = '';
    let entreComillas = false;

    for (let indice = 0; indice < texto.length; indice += 1) {
        const caracter = texto[indice];

        if (entreComillas) {
            // Dos comillas consecutivas dentro de un campo representan una comilla literal.
            if (caracter === '"' && texto[indice + 1] === '"') {
                valor += '"';
                indice += 1;
            } else if (caracter === '"') {
                entreComillas = false;
            } else {
                valor += caracter;
            }
        } else if (caracter === '"' && valor === '') {
            entreComillas = true;
        } else if (caracter === separador) {
            fila.push(valor);
            valor = '';
        } else if (caracter === '\n' || caracter === '\r') {
            if (caracter === '\r' && texto[indice + 1] === '\n') {
                indice += 1;
            }
            fila.push(valor);
            if (!(fila.length === 1 && fila[0].trim() === '')) {
                filas.push(fila);
            }
            fila = [];
            valor = '';
        } else {
            valor += caracter;
        }
    }

    if (entreComillas) {
        throw new Error('El archivo contiene un campo entre comillas sin cerrar.');
    }

    fila.push(valor);
    if (!(fila.length === 1 && fila[0].trim() === '')) {
        filas.push(fila);
    }

    return filas;
}

/** Crea una celda usando texto plano para no interpretar valores del CSV como HTML. */
function crearCelda(fila, texto, etiqueta = 'td') {
    const celda = document.createElement(etiqueta);
    celda.textContent = texto;
    fila.append(celda);
}

/** Lee localmente el CSV y muestra los encabezados reconocidos y una fila de ejemplo. */
function actualizarVistaPreviaCsv(archivo, vistaPrevia, detalles) {
    const estado = vistaPrevia.querySelector('[data-preview-status]');
    const contenedorTabla = vistaPrevia.querySelector('[data-preview-table-wrap]');
    const filasVista = vistaPrevia.querySelector('[data-preview-rows]');

    vistaPrevia.hidden = false;
    detalles.open = true;
    contenedorTabla.hidden = true;
    filasVista.replaceChildren();
    estado.classList.remove('is-error');

    if (!archivo) {
        estado.textContent = 'Selecciona un archivo CSV para ver cómo se interpretan sus encabezados y una fila de ejemplo.';
        vistaPrevia.hidden = true;
        return;
    }

    if (!archivo.name.toLowerCase().endsWith('.csv')) {
        estado.textContent = 'El archivo debe tener extensión .csv.';
        estado.classList.add('is-error');
        return;
    }

    if (archivo.size > 2 * 1024 * 1024) {
        estado.textContent = 'El archivo supera el límite permitido de 2 MB.';
        estado.classList.add('is-error');
        return;
    }

    // Esta vista previa es orientativa; la validación definitiva se realiza en el servidor.
    archivo.text()
        .then((contenido) => {
            const tipo = vistaPrevia.dataset.csvKind;
            const campos = camposCsv[tipo];
            if (!campos) {
                throw new Error('No se pudo identificar el formato de CSV.');
            }

            const separador = detectarSeparador(contenido);
            const filas = leerFilasCsv(contenido.replace(/^\uFEFF/, ''), separador);
            if (filas.length === 0) {
                throw new Error('El archivo CSV está vacío.');
            }

            const encabezados = filas[0].map((encabezado) => encabezado.trim().toLowerCase());
            const encabezadosDuplicados = encabezados.some(
                (encabezado, indice) => encabezados.indexOf(encabezado) !== indice
            );
            const indices = new Map(encabezados.map((encabezado, indice) => [encabezado, indice]));
            const faltantes = campos.filter((campo) => !indices.has(campo.nombre.toLowerCase()));
            const camposEsperados = new Set(campos.map((campo) => campo.nombre.toLowerCase()));
            const adicionales = filas[0].filter(
                (encabezado) => !camposEsperados.has(encabezado.trim().toLowerCase())
            );
            const datos = filas.slice(1);
            const filasMalFormadas = datos.filter((registro) => registro.length !== encabezados.length).length;
            const filasExcedidas = datos.length > 500;
            const primeraFila = datos[0] ?? [];
            const filasEjemplo = datos.length;

            campos.forEach((campo) => {
                const indice = indices.get(campo.nombre.toLowerCase());
                const fila = document.createElement('tr');
                crearCelda(fila, campo.nombre);
                crearCelda(fila, indice === undefined ? 'No encontrado' : filas[0][indice]);
                crearCelda(fila, indice === undefined ? '—' : (primeraFila[indice] ?? ''));
                crearCelda(fila, campo.obligatorio ? 'Sí' : 'No');
                filasVista.append(fila);
            });

            contenedorTabla.hidden = false;
            const problemas = [];
            if (faltantes.length > 0) {
                problemas.push(`faltan encabezados: ${faltantes.map((campo) => campo.nombre).join(', ')}`);
            }
            if (encabezadosDuplicados) {
                problemas.push('hay encabezados repetidos');
            }
            if (filasMalFormadas > 0) {
                problemas.push(`${filasMalFormadas} fila(s) tienen un número incorrecto de columnas`);
            }
            if (filasExcedidas) {
                problemas.push('se supera el máximo de 500 filas');
            }
            if (filasEjemplo === 0) {
                problemas.push('no hay registros para importar');
            }

            const reconocidos = campos.length - faltantes.length;
            const resumen = `Separador detectado: ${separador}. Campos reconocidos: ${reconocidos}/${campos.length}. Filas de datos: ${filasEjemplo}.`;
            const avisoAdicionales = adicionales.length > 0
                ? ` Encabezados adicionales ignorados: ${adicionales.join(', ')}.`
                : '';
            estado.textContent = problemas.length > 0
                ? `${resumen}${avisoAdicionales} Revisa el archivo: ${problemas.join('; ')}.`
                : `${resumen}${avisoAdicionales} Se muestra el primer registro como ejemplo. La validación completa se confirma al importar.`;
            estado.classList.toggle('is-error', problemas.length > 0);
        })
        .catch((error) => {
            estado.textContent = error instanceof Error ? error.message : 'No se pudo leer el archivo CSV.';
            estado.classList.add('is-error');
        });
}

document.addEventListener('DOMContentLoaded', () => {
    // Permite alternar la visibilidad de la contraseña sin cambiar su valor.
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

    // Valida campos locales en tiempo real; las credenciales se comprueban en el servidor.
    const formularioLogin = document.querySelector('[data-login-form]');
    if (formularioLogin) {
        const campoDocumento = formularioLogin.querySelector('#documento');
        const mensajeDocumento = formularioLogin.querySelector('[data-validation-for="documento"]');
        const mensajeContrasena = formularioLogin.querySelector('[data-validation-for="contrasena"]');

        const validarCampo = (campo, mensaje) => {
            const valor = campo.name === 'documento' ? campo.value.trim() : campo.value;
            let error = '';

            if (valor === '') {
                error = campo.name === 'documento'
                    ? 'Ingresa tu documento.'
                    : 'Ingresa tu contraseña.';
            } else if (campo.name === 'documento' && [...valor].length > 20) {
                error = 'El documento no puede superar 20 caracteres.';
            }

            campo.setAttribute('aria-invalid', String(error !== ''));
            mensaje.textContent = error;
            return error === '';
        };

        const validaciones = [
            [campoDocumento, mensajeDocumento],
            [campoContrasena, mensajeContrasena],
        ];

        validaciones.forEach(([campo, mensaje]) => {
            campo.addEventListener('input', () => validarCampo(campo, mensaje));
            campo.addEventListener('blur', () => validarCampo(campo, mensaje));
        });

        formularioLogin.addEventListener('submit', (evento) => {
            const validos = validaciones.map(([campo, mensaje]) => validarCampo(campo, mensaje));
            if (validos.includes(false)) {
                evento.preventDefault();
                validaciones[validos.indexOf(false)][0].focus();
            }
        });
    }

    // Al cambiar el archivo, actualiza el nombre y reconstruye su vista previa.
    const selectorArchivo = document.querySelector('[data-file-input]');
    const nombreArchivo = document.querySelector('[data-file-name]');
    const vistaPrevia = document.querySelector('[data-csv-preview]');
    const detallesCsv = vistaPrevia?.closest('details');

    if (selectorArchivo && nombreArchivo && vistaPrevia && detallesCsv) {
        selectorArchivo.addEventListener('change', () => {
            const archivo = selectorArchivo.files?.[0] ?? null;
            nombreArchivo.textContent = archivo?.name ?? 'Ningún archivo seleccionado';
            actualizarVistaPreviaCsv(archivo, vistaPrevia, detallesCsv);
        });
    }
});