<?php

declare(strict_types=1);

// Punto de entrada: inicia una sesión segura antes de procesar acciones o vistas.
session_set_cookie_params([
    'httponly' => true,
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Lax',
]);
session_start();

require_once __DIR__ . '/app/helpers.php';
require_once __DIR__ . '/app/CsvReader.php';
require_once __DIR__ . '/app/models/Usuario.php';
require_once __DIR__ . '/app/models/Equipo.php';
require_once __DIR__ . '/app/models/Prestamo.php';
require_once __DIR__ . '/app/models/Devolucion.php';
require_once __DIR__ . '/app/models/Multa.php';
require_once __DIR__ . '/app/controllers/AuthController.php';
require_once __DIR__ . '/app/controllers/EquipoController.php';
require_once __DIR__ . '/app/controllers/UsuarioController.php';
require_once __DIR__ . '/app/controllers/PrestamoController.php';
require_once __DIR__ . '/app/controllers/DevolucionController.php';
require_once __DIR__ . '/app/controllers/MultaController.php';

// Calcula la ruta base para que enlaces y redirecciones funcionen en subdirectorios.
$baseUrl = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
if ($baseUrl === '.') {
    $baseUrl = '';
}

try {
    $conexion = require __DIR__ . '/app/config/database.php';
} catch (PDOException $error) {
    error_log($error->getMessage());
    http_response_code(500);
    exit('No se pudo conectar con la base de datos. Revisa la configuración de XAMPP.');
}

$autenticacion = new AuthController(new Usuario($conexion));
$equiposController = new EquipoController(new Equipo($conexion));
$usuarioController = new UsuarioController(new Usuario($conexion));
$prestamoController = new PrestamoController(new Prestamo($conexion));
$devolucionController = new DevolucionController(new Devolucion($conexion));
$multaController = new MultaController(new Multa($conexion));

// El token se comparte con los formularios y se renueva al iniciar sesión.
$csrfToken = $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
$errorMessage = '';
$documento = '';
$flashMessage = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$accion = $_POST['accion'] ?? '';
$metodoPost = $_SERVER['REQUEST_METHOD'] === 'POST';

if ($metodoPost) {
    // Ninguna acción POST se procesa si el token no coincide con la sesión actual.
    $tokenEnviado = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '';

    if (!hash_equals($csrfToken, $tokenEnviado)) {
        $errorMessage = 'La solicitud expiró o no es válida. Recarga la página e inténtalo de nuevo.';
    } elseif ($accion === 'login') {
        $documento = is_string($_POST['documento'] ?? null)
            ? trim($_POST['documento'])
            : '';
        $contrasena = is_string($_POST['contrasena'] ?? null)
            ? $_POST['contrasena']
            : '';

        if ($documento === '' || $contrasena === '') {
            $errorMessage = 'Ingresa tu documento y tu contraseña.';
        } elseif (mb_strlen($documento, 'UTF-8') > 20) {
            $errorMessage = 'El documento no puede superar 20 caracteres.';
        } else {
            try {
                $usuario = $autenticacion->iniciarSesion($documento, $contrasena);
            } catch (PDOException $error) {
                error_log($error->getMessage());
                $usuario = null;
                $errorMessage = 'No se pudo validar el acceso. Inténtalo nuevamente.';
            }

            if ($usuario !== null) {
                // Cambiar el ID y el token reduce el riesgo de fijación de sesión.
                session_regenerate_id(true);
                $_SESSION['usuario'] = $usuario;
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                header('Location: ' . $baseUrl . '/index.php?pagina=equipos');
                exit;
            }

            if ($errorMessage === '') {
                // El mensaje no distingue entre documento desconocido, contraseña o estado de cuenta.
                $errorMessage = 'Credenciales incorrectas o cuenta sin autorización.';
            }
        }
    } elseif ($accion === 'logout') {
        $_SESSION = [];
        $parametrosCookie = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $parametrosCookie['path'],
            'domain' => $parametrosCookie['domain'],
            'secure' => $parametrosCookie['secure'],
            'httponly' => $parametrosCookie['httponly'],
            'samesite' => $parametrosCookie['samesite'] ?? 'Lax',
        ]);
        session_destroy();
        header('Location: ' . $baseUrl . '/index.php');
        exit;
    // Las acciones administrativas solo se ejecutan para una sesión de instructor.
    } elseif ($accion === 'cambiar_estado_equipo') {
        if (($_SESSION['usuario']['rol'] ?? '') !== 'Instructor') {
            http_response_code(403);
            exit('No tienes autorización para realizar esta acción.');
        }

        $serial = is_string($_POST['serial'] ?? null) ? trim($_POST['serial']) : '';
        $cambio = is_string($_POST['cambio'] ?? null) ? $_POST['cambio'] : '';

        try {
            $actualizado = $equiposController->cambiarEstado($serial, $cambio);
            $_SESSION['flash'] = $actualizado
                ? [
                    'tipo' => 'success',
                    'mensaje' => $cambio === 'inactivar'
                        ? 'El equipo quedó inactivo (Mantenimiento).'
                        : 'El equipo quedó activo (Disponible).',
                ]
                : [
                    'tipo' => 'error',
                    'mensaje' => 'No se cambió el estado: el equipo no existe o ya no está en ese estado.',
                ];
        } catch (InvalidArgumentException $error) {
            $_SESSION['flash'] = ['tipo' => 'error', 'mensaje' => $error->getMessage()];
        } catch (PDOException $error) {
            error_log($error->getMessage());
            $_SESSION['flash'] = [
                'tipo' => 'error',
                'mensaje' => 'No se pudo actualizar el estado del equipo.',
            ];
        }

        header('Location: ' . $baseUrl . '/index.php?pagina=equipos');
        exit;
    } elseif ($accion === 'cambiar_estado_usuario') {
        if (($_SESSION['usuario']['rol'] ?? '') !== 'Instructor') {
            http_response_code(403);
            exit('No tienes autorización para realizar esta acción.');
        }

        $documentoUsuario = is_string($_POST['documento'] ?? null) ? trim($_POST['documento']) : '';
        $documentoActor = is_string($_SESSION['usuario']['documento'] ?? null)
            ? $_SESSION['usuario']['documento']
            : '';
        $cambio = is_string($_POST['cambio'] ?? null) ? $_POST['cambio'] : '';

        try {
            $actualizado = $usuarioController->cambiarEstado($documentoUsuario, $cambio, $documentoActor);
            $_SESSION['flash'] = $actualizado
                ? [
                    'tipo' => 'success',
                    'mensaje' => $cambio === 'inactivar'
                        ? 'El usuario quedó inactivo.'
                        : 'El usuario quedó activo.',
                ]
                : [
                    'tipo' => 'error',
                    'mensaje' => 'No se cambió el estado: el usuario no existe o ya no está en ese estado.',
                ];
        } catch (InvalidArgumentException $error) {
            $_SESSION['flash'] = ['tipo' => 'error', 'mensaje' => $error->getMessage()];
        } catch (PDOException $error) {
            error_log($error->getMessage());
            $_SESSION['flash'] = [
                'tipo' => 'error',
                'mensaje' => 'No se pudo actualizar el estado del usuario.',
            ];
        }

        header('Location: ' . $baseUrl . '/index.php?pagina=usuarios');
        exit;
    // Cada operación de préstamo o devolución vuelve a validar los datos en su modelo.
    } elseif ($accion === 'registrar_prestamo') {
        if (($_SESSION['usuario']['rol'] ?? '') !== 'Instructor') {
            http_response_code(403);
            exit('No tienes autorización para realizar esta acción.');
        }

        $documentoAprendiz = is_string($_POST['documento_aprendiz'] ?? null)
            ? trim($_POST['documento_aprendiz'])
            : '';
        $serialEquipo = is_string($_POST['serial'] ?? null) ? trim($_POST['serial']) : '';
        $fechaDevolucion = is_string($_POST['fecha_devolucion'] ?? null)
            ? trim($_POST['fecha_devolucion'])
            : '';
        $documentoInstructor = is_string($_SESSION['usuario']['documento'] ?? null)
            ? $_SESSION['usuario']['documento']
            : '';

        try {
            $idPrestamo = $prestamoController->registrar(
                $documentoAprendiz,
                $serialEquipo,
                $fechaDevolucion,
                $documentoInstructor
            );
            $_SESSION['flash'] = [
                'tipo' => 'success',
                'mensaje' => "El préstamo #{$idPrestamo} quedó registrado correctamente.",
            ];
        } catch (InvalidArgumentException $error) {
            $_SESSION['flash'] = ['tipo' => 'error', 'mensaje' => $error->getMessage()];
        } catch (PDOException $error) {
            error_log($error->getMessage());
            $_SESSION['flash'] = [
                'tipo' => 'error',
                'mensaje' => 'No se pudo registrar el préstamo. Revisa los datos e inténtalo nuevamente.',
            ];
        }

        $destino = $_SESSION['flash']['tipo'] === 'error' ? 'solicitar_prestamo' : 'prestamos';
        header('Location: ' . $baseUrl . '/index.php?pagina=' . $destino);
        exit;
    } elseif ($accion === 'registrar_devolucion') {
        if (($_SESSION['usuario']['rol'] ?? '') !== 'Instructor') {
            http_response_code(403);
            exit('No tienes autorización para realizar esta acción.');
        }

        $idPrestamo = filter_var($_POST['id_prestamo'] ?? null, FILTER_VALIDATE_INT);
        $condicion = is_string($_POST['condicion'] ?? null) ? trim($_POST['condicion']) : '';
        $observaciones = is_string($_POST['observaciones'] ?? null) ? $_POST['observaciones'] : '';

        try {
            $resultado = $devolucionController->registrar(
                $idPrestamo === false ? 0 : $idPrestamo,
                $condicion,
                $observaciones
            );
            $mensaje = "Devolución registrada. El equipo quedó en estado {$resultado['estado_equipo']}.";
            if ($resultado['multa'] !== null) {
                $mensaje .= ' Se generó una multa pendiente por $'
                    . number_format((float) $resultado['multa']['valor'], 2, ',', '.') . '.';
            }
            $_SESSION['flash'] = ['tipo' => 'success', 'mensaje' => $mensaje];
        } catch (InvalidArgumentException $error) {
            $_SESSION['flash'] = ['tipo' => 'error', 'mensaje' => $error->getMessage()];
        } catch (PDOException $error) {
            error_log($error->getMessage());
            $_SESSION['flash'] = [
                'tipo' => 'error',
                'mensaje' => 'No se pudo registrar la devolución. No se modificó el préstamo ni el equipo.',
            ];
        } catch (RuntimeException $error) {
            error_log($error->getMessage());
            $_SESSION['flash'] = ['tipo' => 'error', 'mensaje' => $error->getMessage()];
        }

        $destino = $_SESSION['flash']['tipo'] === 'error'
            ? 'registrar_devolucion&id=' . (int) ($idPrestamo ?: 0)
            : 'devoluciones';
        header('Location: ' . $baseUrl . '/index.php?pagina=' . $destino);
        exit;
    } elseif ($accion === 'registrar_pago_multa') {
        if (($_SESSION['usuario']['rol'] ?? '') !== 'Instructor') {
            http_response_code(403);
            exit('No tienes autorización para realizar esta acción.');
        }

        $idMulta = filter_var($_POST['id_multa'] ?? null, FILTER_VALIDATE_INT);

        try {
            $registrada = $multaController->registrarPago($idMulta === false ? 0 : $idMulta);
            $_SESSION['flash'] = $registrada
                ? ['tipo' => 'success', 'mensaje' => 'El pago quedó registrado. El aprendiz ya puede solicitar un nuevo préstamo.']
                : ['tipo' => 'error', 'mensaje' => 'La multa ya no está pendiente; no se modificó.'];
        } catch (InvalidArgumentException $error) {
            $_SESSION['flash'] = ['tipo' => 'error', 'mensaje' => $error->getMessage()];
        } catch (PDOException $error) {
            error_log($error->getMessage());
            $_SESSION['flash'] = [
                'tipo' => 'error',
                'mensaje' => 'No se pudo registrar el pago de la multa.',
            ];
        }

        header('Location: ' . $baseUrl . '/index.php?pagina=multas');
        exit;
    // Las importaciones validan el archivo y sus filas antes de iniciar la inserción.
    } elseif ($accion === 'importar_equipos') {
        if (($_SESSION['usuario']['rol'] ?? '') !== 'Instructor') {
            http_response_code(403);
            exit('No tienes autorización para realizar esta acción.');
        }

        try {
            $cantidad = $equiposController->importarArchivo($_FILES['archivo_csv'] ?? []);
            $_SESSION['flash'] = [
                'tipo' => 'success',
                'mensaje' => "Se importaron {$cantidad} equipo(s) correctamente.",
            ];
        } catch (InvalidArgumentException $error) {
            $_SESSION['flash'] = ['tipo' => 'error', 'mensaje' => $error->getMessage()];
        } catch (PDOException $error) {
            error_log($error->getMessage());
            $mensaje = $error->getCode() === '23000'
                ? 'No se importó el archivo: un serial o código de inventario ya existe.'
                : 'No se pudo completar la importación. Revisa el archivo e inténtalo de nuevo.';
            $_SESSION['flash'] = ['tipo' => 'error', 'mensaje' => $mensaje];
        }

        $destino = $_SESSION['flash']['tipo'] === 'error' ? 'importar_equipos' : 'equipos';
        header('Location: ' . $baseUrl . '/index.php?pagina=' . $destino);
        exit;
    } elseif ($accion === 'importar_usuarios') {
        if (($_SESSION['usuario']['rol'] ?? '') !== 'Instructor') {
            http_response_code(403);
            exit('No tienes autorización para realizar esta acción.');
        }

        try {
            $cantidad = $usuarioController->importarArchivo($_FILES['archivo_csv'] ?? []);
            $_SESSION['flash'] = [
                'tipo' => 'success',
                'mensaje' => "Se importaron {$cantidad} usuario(s) correctamente.",
            ];
        } catch (InvalidArgumentException $error) {
            $_SESSION['flash'] = ['tipo' => 'error', 'mensaje' => $error->getMessage()];
        } catch (PDOException $error) {
            error_log($error->getMessage());
            $_SESSION['flash'] = [
                'tipo' => 'error',
                'mensaje' => 'No se pudo completar la importación de usuarios. Revisa el archivo e inténtalo de nuevo.',
            ];
        }

        $destino = $_SESSION['flash']['tipo'] === 'error' ? 'importar_usuarios' : 'usuarios';
        header('Location: ' . $baseUrl . '/index.php?pagina=' . $destino);
        exit;
    }
}

// Las descargas de CSV también requieren el rol instructor y siempre consultan datos actuales.
if (isset($_GET['accion']) && in_array($_GET['accion'], ['plantilla_equipos', 'plantilla_usuarios'], true)) {
    if (($_SESSION['usuario']['rol'] ?? '') !== 'Instructor') {
        http_response_code(403);
        exit('Debes iniciar sesión como instructor para descargar una plantilla.');
    }

    if ($_GET['accion'] === 'plantilla_usuarios') {
        $usuarioController->descargarPlantilla();
    } else {
        $equiposController->descargarPlantilla();
    }
    exit;
}

if (isset($_SESSION['usuario']) && ($_SESSION['usuario']['rol'] ?? '') !== 'Instructor') {
    unset($_SESSION['usuario']);
    $errorMessage = 'Tu cuenta no tiene acceso al panel del instructor.';
}

// Se limita el enrutamiento a páginas conocidas; los módulos requieren instructor activo.
$estaAutenticado = ($_SESSION['usuario']['rol'] ?? '') === 'Instructor';
$paginasPermitidas = [
    'equipos',
    'importar_equipos',
    'usuarios',
    'importar_usuarios',
    'prestamos',
    'solicitar_prestamo',
    'devoluciones',
    'registrar_devolucion',
    'multas',
];
$paginaSolicitada = is_string($_GET['pagina'] ?? null) ? $_GET['pagina'] : 'equipos';
$pagina = in_array($paginaSolicitada, $paginasPermitidas, true) ? $paginaSolicitada : 'equipos';
$paginaActual = $pagina;
$nombresModulos = [
    'usuarios' => 'Usuarios',
    'prestamos' => 'Préstamos',
    'devoluciones' => 'Devoluciones',
    'multas' => 'Multas',
];
$datosPrestamos = [];
$reportesPrestamos = ['total' => 0, 'vigentes' => 0, 'vencidos' => 0, 'devueltos' => 0];
$datosDevoluciones = [
    'reportes' => ['total' => 0, 'hoy' => 0, 'buen_estado' => 0, 'con_novedad' => 0],
    'pendientes' => [],
    'devoluciones' => [],
];
$devolucionSeleccionada = null;
$datosMultas = [
    'reportes' => ['total' => 0, 'pendientes' => 0, 'pagadas' => 0, 'valor_pendiente' => 0],
    'multas' => [],
];
$opcionesPrestamo = [
    'aprendices' => [],
    'equipos' => [],
    'fechaMinima' => '',
];
$pageTitle = $estaAutenticado
    ? (match ($pagina) {
        'importar_equipos' => 'Importar equipos',
        'importar_usuarios' => 'Importar usuarios',
        'solicitar_prestamo' => 'Solicitar préstamo',
        'registrar_devolucion' => 'Recibir devolución',
        default => $nombresModulos[$pagina] ?? 'Equipos',
    } . ' | Sistema de préstamo')
    : 'Iniciar sesión | Sistema de préstamo';

// Consulta únicamente los datos necesarios para la página elegida.
if ($estaAutenticado) {
    try {
        if (in_array($pagina, ['usuarios', 'importar_usuarios'], true)) {
            $datosUsuarios = $usuarioController->obtenerDatos();
        } elseif ($pagina === 'prestamos') {
            $datosPrestamos = $prestamoController->obtenerListado();
            $reportesPrestamos = $prestamoController->obtenerReportes();
        } elseif ($pagina === 'solicitar_prestamo') {
            $opcionesPrestamo = $prestamoController->obtenerOpcionesFormulario();
        } elseif ($pagina === 'devoluciones') {
            $datosDevoluciones = $devolucionController->obtenerDatos();
        } elseif ($pagina === 'registrar_devolucion') {
            $idSolicitado = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
            $devolucionSeleccionada = $devolucionController->obtenerPrestamoPendiente(
                $idSolicitado === false ? 0 : (int) $idSolicitado
            );
            if ($devolucionSeleccionada === null) {
                $errorMessage = 'El préstamo ya fue devuelto, no existe o no está disponible para recibir.';
            }
        } elseif ($pagina === 'multas') {
            $datosMultas = $multaController->obtenerDatos();
        } else {
            $datosEquipos = $equiposController->obtenerDatos();
        }
    } catch (PDOException $error) {
        error_log($error->getMessage());
        $datosEquipos = [
            'equipos' => [],
            'reportes' => ['total' => 0, 'disponibles' => 0, 'prestados' => 0, 'mantenimiento' => 0],
            'referencias' => ['tipos' => [], 'modelos' => [], 'ambientes' => []],
        ];
        $datosUsuarios = [
            'usuarios' => [],
            'reportes' => ['total' => 0, 'aprendices' => 0, 'instructores' => 0, 'inactivos' => 0],
            'referencias' => ['roles' => [], 'formaciones' => []],
        ];
        $errorMessage = 'No se pudo cargar la información del módulo. Inténtalo nuevamente.';
    }

    // El enrutador entrega a cada vista las variables que espera y el layout compartido.
    require __DIR__ . '/app/views/layouts/header.php';
    if ($pagina === 'importar_equipos') {
            $equipos = $datosEquipos['equipos'];
            $referencias = $datosEquipos['referencias'];
        require __DIR__ . '/app/views/equipos/formulario.php';
        } elseif ($pagina === 'equipos') {
            $equipos = $datosEquipos['equipos'];
            $reportes = $datosEquipos['reportes'];
            $referencias = $datosEquipos['referencias'];
            require __DIR__ . '/app/views/equipos/listar.php';
        } elseif ($pagina === 'importar_usuarios') {
            $usuarios = $datosUsuarios['usuarios'];
            $referencias = $datosUsuarios['referencias'];
            require __DIR__ . '/app/views/usuarios/formulario.php';
        } elseif ($pagina === 'usuarios') {
            $usuarios = $datosUsuarios['usuarios'];
            $reportes = $datosUsuarios['reportes'];
            require __DIR__ . '/app/views/usuarios/listar.php';
    } elseif ($pagina === 'prestamos') {
        $prestamos = $datosPrestamos;
        $reportes = $reportesPrestamos;
        require __DIR__ . '/app/views/prestamos/listar.php';
    } elseif ($pagina === 'solicitar_prestamo') {
        $opciones = $opcionesPrestamo;
        require __DIR__ . '/app/views/prestamos/registrar.php';
    } elseif ($pagina === 'devoluciones') {
        $reportes = $datosDevoluciones['reportes'];
        $pendientes = $datosDevoluciones['pendientes'];
        $devoluciones = $datosDevoluciones['devoluciones'];
        require __DIR__ . '/app/views/prestamos/devoluciones-listar.php';
    } elseif ($pagina === 'registrar_devolucion') {
        $prestamo = $devolucionSeleccionada;
        require __DIR__ . '/app/views/prestamos/devolver.php';
    } elseif ($pagina === 'multas') {
        $reportes = $datosMultas['reportes'];
        $multas = $datosMultas['multas'];
        require __DIR__ . '/app/views/modulos/multas.php';
    } elseif (isset($nombresModulos[$pagina])) {
        $nombreModulo = $nombresModulos[$pagina];
        require __DIR__ . '/app/views/modulos/pendiente.php';
    }
} else {
    require __DIR__ . '/app/views/layouts/header.php';
    require __DIR__ . '/app/views/auth/login.php';
}

require __DIR__ . '/app/views/layouts/footer.php';