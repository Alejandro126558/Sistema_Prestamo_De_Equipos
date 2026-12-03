<?php

/** Gestiona consultas y transiciones del ciclo de vida de los préstamos. */
final class Prestamo
{
    /** Conserva la conexión PDO para consultar y actualizar préstamos y equipos. */
    public function __construct(private PDO $conexion)
    {
    }

    /** Lista préstamos con los datos del aprendiz, equipo y multa asociada. */
    public function listar(): array
    {
        $consulta = $this->conexion->query(
            'SELECT p.id_prestamo, p.documento_aprendiz, p.documento_encargado,
                    p.serial, p.fecha_hora_entrega, p.fecha_hora_devolucion_prevista,
                    p.estado, u.nom_usu, u.Apel_usu, u.ficha_usu, f.Nom_forma,
                    e.codigo_inventario, e.Estado_pc, t.nombre_tipo,
                    ma.nombre_marca, mo.nombre_modelo, m.estado AS estado_multa
             FROM prestamos AS p
             INNER JOIN usuario AS u ON u.Id_usu = p.documento_aprendiz
             LEFT JOIN formacion AS f ON f.Ficha_forma = u.ficha_usu
             INNER JOIN equipos AS e ON e.Serial_pc = p.serial
             INNER JOIN tipos_equipos AS t ON t.id_tipo_equipo = e.Tipo_pc
             INNER JOIN modelos AS mo ON mo.id_modelo = e.Model_pc
             INNER JOIN marcas AS ma ON ma.id_marca = mo.id_marca
             LEFT JOIN multas AS m ON m.id_prestamo = p.id_prestamo
             ORDER BY (p.estado = \'Vigente\') DESC, p.fecha_hora_entrega DESC, p.id_prestamo DESC'
        );

        return $consulta->fetchAll();
    }

    /** Calcula totales de vigentes, vencidos y devueltos para el panel. */
    public function obtenerReportes(): array
    {
        return $this->conexion->query(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(estado = 'Vigente'), 0) AS vigentes,
                    COALESCE(SUM(estado = 'Vigente' AND fecha_hora_devolucion_prevista < NOW()), 0) AS vencidos,
                    COALESCE(SUM(estado = 'Devuelto'), 0) AS devueltos
             FROM prestamos"
        )->fetch();
    }

    /** Selecciona solo aprendices habilitados y equipos actualmente disponibles. */
    public function obtenerOpcionesFormulario(): array
    {
        $aprendices = $this->conexion->query(
            "SELECT u.Id_usu, u.nom_usu, u.Apel_usu, u.ficha_usu, f.Nom_forma
             FROM usuario AS u
             INNER JOIN roles AS r ON r.id_rol = u.Rol_usu AND r.nombre_rol = 'Aprendiz'
             INNER JOIN formacion AS f ON f.Ficha_forma = u.ficha_usu
             WHERE u.Id_estado_usu = 'Activo'
               AND NOT EXISTS (
                   SELECT 1
                   FROM prestamos AS p
                   WHERE p.documento_aprendiz = u.Id_usu AND p.estado = 'Vigente'
               )
               AND NOT EXISTS (
                   SELECT 1
                   FROM prestamos AS p
                   INNER JOIN multas AS m ON m.id_prestamo = p.id_prestamo
                   WHERE p.documento_aprendiz = u.Id_usu
                     AND LOWER(m.estado) = 'pendiente'
               )
             ORDER BY f.Ficha_forma, u.Apel_usu, u.nom_usu"
        )->fetchAll();

        $equipos = $this->conexion->query(
            "SELECT e.Serial_pc, e.codigo_inventario, t.nombre_tipo,
                    ma.nombre_marca, mo.nombre_modelo
             FROM equipos AS e
             INNER JOIN tipos_equipos AS t ON t.id_tipo_equipo = e.Tipo_pc
             INNER JOIN modelos AS mo ON mo.id_modelo = e.Model_pc
             INNER JOIN marcas AS ma ON ma.id_marca = mo.id_marca
             WHERE e.Estado_pc = 'Disponible'
             ORDER BY e.codigo_inventario"
        )->fetchAll();

        $fechaMinima = $this->conexion->query(
            "SELECT DATE_FORMAT(DATE_ADD(NOW(), INTERVAL 1 MINUTE), '%Y-%m-%dT%H:%i')"
        )->fetchColumn();

        return [
            'aprendices' => $aprendices,
            'equipos' => $equipos,
            'fechaMinima' => $fechaMinima,
        ];
    }

    /** Revalida elegibilidad y disponibilidad dentro de una transacción antes de prestar. */
    public function registrar(string $documentoAprendiz, string $serialEquipo, string $fechaDevolucion, string $documentoInstructor): int
    {
        $documentoAprendiz = trim($documentoAprendiz);
        $serialEquipo = trim($serialEquipo);
        $documentoInstructor = trim($documentoInstructor);

        if ($documentoAprendiz === '' || $serialEquipo === '' || $documentoInstructor === '') {
            throw new InvalidArgumentException('Selecciona el aprendiz y el equipo, e inicia sesión nuevamente.');
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $fechaDevolucion)) {
            throw new InvalidArgumentException('Indica una fecha y hora de devolución válidas.');
        }

        $devolucion = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $fechaDevolucion);
        $erroresFecha = DateTimeImmutable::getLastErrors();
        if (
            $devolucion === false
            || ($erroresFecha !== false && ($erroresFecha['warning_count'] > 0 || $erroresFecha['error_count'] > 0))
            || $devolucion->format('Y-m-d\TH:i') !== $fechaDevolucion
        ) {
            throw new InvalidArgumentException('Indica una fecha y hora de devolución válidas.');
        }

        try {
            $this->conexion->beginTransaction();

            // El bloqueo y las consultas posteriores evitan aceptar selecciones que ya cambiaron.
            $consultaAprendiz = $this->conexion->prepare(
                "SELECT u.Id_usu, u.ficha_usu
                 FROM usuario AS u
                 INNER JOIN roles AS r ON r.id_rol = u.Rol_usu AND r.nombre_rol = 'Aprendiz'
                 WHERE u.Id_usu = :documento AND u.Id_estado_usu = 'Activo' AND u.ficha_usu IS NOT NULL
                 FOR UPDATE"
            );
            $consultaAprendiz->execute(['documento' => $documentoAprendiz]);
            if (!$consultaAprendiz->fetch()) {
                throw new InvalidArgumentException('El aprendiz seleccionado no está activo o no tiene ficha de formación.');
            }

            $consultaPrestamo = $this->conexion->prepare(
                "SELECT id_prestamo
                 FROM prestamos
                 WHERE documento_aprendiz = :documento AND estado = 'Vigente'
                 LIMIT 1
                 FOR UPDATE"
            );
            $consultaPrestamo->execute(['documento' => $documentoAprendiz]);
            if ($consultaPrestamo->fetchColumn() !== false) {
                throw new InvalidArgumentException('El aprendiz ya tiene un equipo prestado.');
            }

            $consultaMulta = $this->conexion->prepare(
                'SELECT m.id_multa
                 FROM prestamos AS p
                 INNER JOIN multas AS m ON m.id_prestamo = p.id_prestamo
                 WHERE p.documento_aprendiz = :documento
                   AND LOWER(m.estado) = \'pendiente\'
                 LIMIT 1
                 FOR UPDATE'
            );
            $consultaMulta->execute(['documento' => $documentoAprendiz]);
            if ($consultaMulta->fetchColumn() !== false) {
                throw new InvalidArgumentException('El aprendiz tiene una multa registrada y no puede solicitar otro préstamo.');
            }

            // Se bloquea el equipo hasta actualizar su estado y crear el préstamo.
            $consultaEquipo = $this->conexion->prepare(
                "SELECT Serial_pc
                 FROM equipos
                 WHERE Serial_pc = :serial AND Estado_pc = 'Disponible'
                 FOR UPDATE"
            );
            $consultaEquipo->execute(['serial' => $serialEquipo]);
            if ($consultaEquipo->fetchColumn() === false) {
                throw new InvalidArgumentException('El equipo seleccionado ya no está disponible.');
            }

            $consultaHora = $this->conexion->query('SELECT NOW()');
            $ahora = $consultaHora->fetchColumn();
            if ($devolucion->format('Y-m-d H:i:s') <= $ahora) {
                throw new InvalidArgumentException('La fecha prevista de devolución debe ser posterior a la fecha y hora actuales.');
            }

            $actualizarEquipo = $this->conexion->prepare(
                "UPDATE equipos SET Estado_pc = 'Prestado'
                 WHERE Serial_pc = :serial AND Estado_pc = 'Disponible'"
            );
            $actualizarEquipo->execute(['serial' => $serialEquipo]);
            if ($actualizarEquipo->rowCount() !== 1) {
                throw new InvalidArgumentException('El equipo seleccionado ya no está disponible.');
            }

            $insertarPrestamo = $this->conexion->prepare(
                "INSERT INTO prestamos
                    (documento_aprendiz, documento_encargado, serial,
                     fecha_hora_entrega, fecha_hora_devolucion_prevista, estado)
                 VALUES
                    (:aprendiz, :instructor, :serial, NOW(), :devolucion, 'Vigente')"
            );
            $insertarPrestamo->execute([
                'aprendiz' => $documentoAprendiz,
                'instructor' => $documentoInstructor,
                'serial' => $serialEquipo,
                'devolucion' => $devolucion->format('Y-m-d H:i:s'),
            ]);
            $idPrestamo = (int) $this->conexion->lastInsertId();

            $this->conexion->commit();

            return $idPrestamo;
        } catch (Throwable $error) {
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }

            throw $error;
        }
    }
}
