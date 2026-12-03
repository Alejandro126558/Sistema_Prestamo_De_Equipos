<?php

/** Accede a los usuarios y aplica sus reglas de importación y autenticación. */
final class Usuario
{
    /** Conserva la conexión PDO compartida por los modelos. */
    public function __construct(private PDO $conexion)
    {
    }

    /** Lista usuarios con su rol y, si existe, la formación asociada. */
    public function listar(): array
    {
        $consulta = $this->conexion->query(
            'SELECT u.Id_usu, u.nom_usu, u.Apel_usu, u.ficha_usu, f.Nom_forma,
                    u.correo_usu, u.Rol_usu, r.nombre_rol, u.Id_estado_usu
             FROM usuario AS u
             INNER JOIN roles AS r ON r.id_rol = u.Rol_usu
             LEFT JOIN formacion AS f ON f.Ficha_forma = u.ficha_usu
             ORDER BY u.Apel_usu, u.nom_usu'
        );

        return $consulta->fetchAll();
    }

    /** Devuelve solo las columnas que acepta la importación CSV de usuarios. */
    public function obtenerFilasPlantilla(): array
    {
        return $this->conexion->query(
            'SELECT Id_usu, nom_usu, Apel_usu, ficha_usu, correo_usu,
                    Rol_usu, Id_estado_usu
             FROM usuario
             ORDER BY Apel_usu, nom_usu'
        )->fetchAll();
    }

    /** Calcula los totales y estados que alimentan las tarjetas de reportes. */
    public function obtenerReportes(): array
    {
        return $this->conexion->query(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(r.nombre_rol = 'Aprendiz'), 0) AS aprendices,
                    COALESCE(SUM(r.nombre_rol = 'Instructor'), 0) AS instructores,
                    COALESCE(SUM(u.Id_estado_usu = 'Inactivo'), 0) AS inactivos
             FROM usuario AS u
             INNER JOIN roles AS r ON r.id_rol = u.Rol_usu"
        )->fetch();
    }

    /** Obtiene los roles y formaciones válidos para mostrar junto al importador. */
    public function obtenerReferenciasCsv(): array
    {
        return [
            'roles' => $this->conexion
                ->query('SELECT id_rol, nombre_rol FROM roles ORDER BY nombre_rol')
                ->fetchAll(),
            'formaciones' => $this->conexion
                ->query('SELECT Ficha_forma, Nom_forma FROM formacion ORDER BY Nom_forma, Ficha_forma')
                ->fetchAll(),
        ];
    }

    /** Cambia el estado del usuario sin permitir desactivar al actor ni al último instructor. */
    public function cambiarEstado(string $documento, string $accion, string $documentoActor): bool
    {
        $transiciones = [
            'inactivar' => ['Activo', 'Inactivo'],
            'activar' => ['Inactivo', 'Activo'],
        ];

        if (trim($documento) === '') {
            throw new InvalidArgumentException('No se indicó el documento del usuario.');
        }

        if (!isset($transiciones[$accion])) {
            throw new InvalidArgumentException('La acción de estado no es válida.');
        }

        if (trim($documentoActor) === '') {
            throw new InvalidArgumentException('No se pudo identificar al instructor que realiza la acción.');
        }

        if ($accion === 'inactivar' && strcasecmp(trim($documento), trim($documentoActor)) === 0) {
            throw new InvalidArgumentException('No puedes inactivar tu propia cuenta.');
        }

        [$estadoActual, $nuevoEstado] = $transiciones[$accion];

        try {
            $this->conexion->beginTransaction();

            $instructoresActivos = [];
            if ($accion === 'inactivar') {
                // El bloqueo evita que dos solicitudes desactiven simultáneamente a todos los instructores.
                $consultaInstructores = $this->conexion->query(
                    "SELECT u.Id_usu
                     FROM usuario AS u
                     INNER JOIN roles AS r ON r.id_rol = u.Rol_usu
                     WHERE r.nombre_rol = 'Instructor' AND u.Id_estado_usu = 'Activo'
                     ORDER BY u.Id_usu
                     FOR UPDATE"
                );
                $instructoresActivos = $consultaInstructores->fetchAll(PDO::FETCH_COLUMN);
            }

            $consultaUsuario = $this->conexion->prepare(
                'SELECT u.Id_usu, u.Id_estado_usu, r.nombre_rol
                 FROM usuario AS u
                 INNER JOIN roles AS r ON r.id_rol = u.Rol_usu
                 WHERE u.Id_usu = :documento
                 FOR UPDATE'
            );
            $consultaUsuario->execute(['documento' => trim($documento)]);
            $usuario = $consultaUsuario->fetch();

            if (!$usuario || $usuario['Id_estado_usu'] !== $estadoActual) {
                $this->conexion->commit();

                return false;
            }

            if (
                $accion === 'inactivar'
                && $usuario['nombre_rol'] === 'Instructor'
                && count($instructoresActivos) <= 1
            ) {
                throw new InvalidArgumentException('No se puede inactivar al último instructor activo.');
            }

            $actualizar = $this->conexion->prepare(
                'UPDATE usuario
                 SET Id_estado_usu = :nuevo_estado
                 WHERE Id_usu = :documento AND Id_estado_usu = :estado_actual'
            );
            $actualizar->execute([
                'nuevo_estado' => $nuevoEstado,
                'documento' => $usuario['Id_usu'],
                'estado_actual' => $estadoActual,
            ]);
            $actualizado = $actualizar->rowCount() === 1;
            $this->conexion->commit();

            return $actualizado;
        } catch (Throwable $error) {
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }

            throw $error;
        }
    }

    /** Valida todos los registros antes de insertarlos en una sola transacción. */
    public function importar(array $filas): int
    {
        if ($filas === []) {
            throw new InvalidArgumentException('El CSV no contiene usuarios para importar.');
        }

        if (count($filas) > 500) {
            throw new InvalidArgumentException('El archivo puede contener hasta 500 usuarios por carga.');
        }

        $rolesValidos = array_fill_keys(
            $this->conexion->query('SELECT id_rol FROM roles')->fetchAll(PDO::FETCH_COLUMN),
            true
        );
        $formacionesValidas = array_fill_keys(
            $this->conexion->query('SELECT Ficha_forma FROM formacion')->fetchAll(PDO::FETCH_COLUMN),
            true
        );
        $documentos = [];
        $usuariosValidados = [];

        foreach ($filas as $usuario) {
            $linea = $usuario['_linea'];
            $documento = trim($usuario['Id_usu']);
            $nombre = trim($usuario['nom_usu']);
            $apellido = trim($usuario['Apel_usu']);
            $fichaTexto = trim($usuario['ficha_usu']);
            $ficha = $fichaTexto === '' ? null : filter_var($fichaTexto, FILTER_VALIDATE_INT);
            $correo = trim($usuario['correo_usu']);
            $rol = filter_var($usuario['Rol_usu'], FILTER_VALIDATE_INT);
            $estado = trim($usuario['Id_estado_usu']) ?: 'Activo';

            if ($documento === '' || mb_strlen($documento, 'UTF-8') > 20) {
                throw new InvalidArgumentException("Fila {$linea}: Id_usu es obligatorio y admite hasta 20 caracteres.");
            }

            if ($nombre === '' || mb_strlen($nombre, 'UTF-8') > 120) {
                throw new InvalidArgumentException("Fila {$linea}: nom_usu es obligatorio y admite hasta 120 caracteres.");
            }

            if (mb_strlen($apellido, 'UTF-8') > 120) {
                throw new InvalidArgumentException("Fila {$linea}: Apel_usu admite hasta 120 caracteres.");
            }

            if (
                $fichaTexto !== ''
                && ($ficha === false || $ficha < 1 || !isset($formacionesValidas[$ficha]))
            ) {
                throw new InvalidArgumentException("Fila {$linea}: ficha_usu no corresponde a una formación existente.");
            }

            if (
                $correo !== ''
                && (mb_strlen($correo, 'UTF-8') > 150 || filter_var($correo, FILTER_VALIDATE_EMAIL) === false)
            ) {
                throw new InvalidArgumentException("Fila {$linea}: correo_usu no es un correo válido o supera 150 caracteres.");
            }

            if ($rol === false || $rol < 1 || !isset($rolesValidos[$rol])) {
                throw new InvalidArgumentException("Fila {$linea}: Rol_usu no corresponde a un rol existente.");
            }

            if (!in_array($estado, ['Activo', 'Inactivo'], true)) {
                throw new InvalidArgumentException("Fila {$linea}: Id_estado_usu debe ser Activo o Inactivo.");
            }

            // Se normaliza para detectar documentos repetidos sin distinguir mayúsculas.
            $documentoNormalizado = strtolower($documento);
            if (isset($documentos[$documentoNormalizado])) {
                throw new InvalidArgumentException("Fila {$linea}: Id_usu está repetido dentro del CSV.");
            }

            $documentos[$documentoNormalizado] = [
                'documento' => $documento,
                'linea' => $linea,
            ];
            $usuariosValidados[] = [
                'documento' => $documento,
                'nombre' => $nombre,
                'apellido' => $apellido,
                'ficha' => $ficha,
                'correo' => $correo === '' ? null : $correo,
                'rol' => $rol,
                'estado' => $estado,
            ];
        }

        $marcadores = implode(',', array_fill(0, count($documentos), '?'));
        $existentesConsulta = $this->conexion->prepare(
            "SELECT Id_usu FROM usuario WHERE Id_usu IN ({$marcadores})"
        );
        $existentesConsulta->execute(array_column($documentos, 'documento'));
        $documentosExistentes = array_fill_keys(
            array_map('strtolower', $existentesConsulta->fetchAll(PDO::FETCH_COLUMN)),
            true
        );

        foreach ($usuariosValidados as $usuario) {
            $documentoNormalizado = strtolower($usuario['documento']);
            if (isset($documentosExistentes[$documentoNormalizado])) {
                $linea = $documentos[$documentoNormalizado]['linea'];
                throw new InvalidArgumentException("Fila {$linea}: el documento {$usuario['documento']} ya está registrado.");
            }
        }

        $insertar = $this->conexion->prepare(
            'INSERT INTO usuario
                (Id_usu, nom_usu, Apel_usu, ficha_usu, correo_usu, Rol_usu, Id_estado_usu)
             VALUES
                (:documento, :nombre, :apellido, :ficha, :correo, :rol, :estado)'
        );

        try {
            // Si falla una fila, se revierte la carga completa para evitar importaciones parciales.
            $this->conexion->beginTransaction();

            foreach ($usuariosValidados as $usuario) {
                $insertar->execute($usuario);
            }

            $this->conexion->commit();
        } catch (PDOException $error) {
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }

            throw $error;
        }

        return count($usuariosValidados);
    }

    /** Permite el acceso solo a cuentas activas con rol de instructor y contraseña válida. */
    public function autenticar(string $documento, string $contrasena): ?array
    {
        $consulta = $this->conexion->prepare(
            'SELECT u.Id_usu, u.nom_usu, u.Apel_usu, u.contrasena,
                    u.Id_estado_usu, r.nombre_rol
             FROM usuario AS u
             INNER JOIN roles AS r ON r.id_rol = u.Rol_usu
             WHERE u.Id_usu = :documento
             LIMIT 1'
        );
        $consulta->execute(['documento' => $documento]);

        $usuario = $consulta->fetch();

        if (
            !$usuario
            || $usuario['Id_estado_usu'] !== 'Activo'
            || $usuario['nombre_rol'] !== 'Instructor'
            || !password_verify($contrasena, $usuario['contrasena'] ?? '')
        ) {
            return null;
        }

        return [
            'documento' => $usuario['Id_usu'],
            'nombre' => trim($usuario['nom_usu'] . ' ' . $usuario['Apel_usu']),
            'rol' => $usuario['nombre_rol'],
        ];
    }
}
