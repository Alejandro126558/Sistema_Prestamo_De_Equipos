<?php

/** Registra recepciones, cambia el estado del equipo y calcula multas por retraso. */
final class Devolucion
{
    private const CONDICIONES = ['Bueno', 'Dañado', 'Incompleto'];

    /** Conserva la conexión PDO para agrupar la recepción y sus cambios relacionados. */
    public function __construct(private PDO $conexion)
    {
    }

    /** Busca préstamos vigentes que todavía esperan la devolución del equipo. */
    public function listarPendientes(): array
    {
        return $this->conexion->query(
            "SELECT p.id_prestamo, p.fecha_hora_entrega, p.fecha_hora_devolucion_prevista,
                    u.Id_usu, u.nom_usu, u.Apel_usu, u.ficha_usu, f.Nom_forma,
                    e.Serial_pc, e.codigo_inventario, t.nombre_tipo,
                    ma.nombre_marca, mo.nombre_modelo
             FROM prestamos AS p
             INNER JOIN usuario AS u ON u.Id_usu = p.documento_aprendiz
             LEFT JOIN formacion AS f ON f.Ficha_forma = u.ficha_usu
             INNER JOIN equipos AS e ON e.Serial_pc = p.serial
             INNER JOIN tipos_equipos AS t ON t.id_tipo_equipo = e.Tipo_pc
             INNER JOIN modelos AS mo ON mo.id_modelo = e.Model_pc
             INNER JOIN marcas AS ma ON ma.id_marca = mo.id_marca
             WHERE p.estado = 'Vigente'
             ORDER BY p.fecha_hora_devolucion_prevista, p.id_prestamo"
        )->fetchAll();
    }

    /** Devuelve el historial de recepciones con equipo, aprendiz y multa asociada. */
    public function listar(): array
    {
        return $this->conexion->query(
            'SELECT d.id_devolucion, d.id_prestamo, d.fecha_hora_recepcion,
                    d.condiciones_entrega, d.observaciones, p.documento_aprendiz,
                    u.nom_usu, u.Apel_usu, u.ficha_usu, f.Nom_forma,
                    e.codigo_inventario, e.Serial_pc, t.nombre_tipo,
                    ma.nombre_marca, mo.nombre_modelo, m.valor_total, m.estado AS estado_multa
             FROM devoluciones AS d
             INNER JOIN prestamos AS p ON p.id_prestamo = d.id_prestamo
             INNER JOIN usuario AS u ON u.Id_usu = p.documento_aprendiz
             LEFT JOIN formacion AS f ON f.Ficha_forma = u.ficha_usu
             INNER JOIN equipos AS e ON e.Serial_pc = p.serial
             INNER JOIN tipos_equipos AS t ON t.id_tipo_equipo = e.Tipo_pc
             INNER JOIN modelos AS mo ON mo.id_modelo = e.Model_pc
             INNER JOIN marcas AS ma ON ma.id_marca = mo.id_marca
             LEFT JOIN multas AS m ON m.id_prestamo = p.id_prestamo
             ORDER BY d.fecha_hora_recepcion DESC, d.id_devolucion DESC'
        )->fetchAll();
    }

    /** Calcula las métricas históricas y del día para las tarjetas del módulo. */
    public function obtenerReportes(): array
    {
        return $this->conexion->query(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(DATE(fecha_hora_recepcion) = CURDATE()), 0) AS hoy,
                    COALESCE(SUM(condiciones_entrega = 'Bueno'), 0) AS buen_estado,
                    COALESCE(SUM(condiciones_entrega IN ('Dañado', 'Incompleto')), 0) AS con_novedad
             FROM devoluciones"
        )->fetch();
    }

    /** Recupera los datos de un préstamo solo si continúa vigente. */
    public function obtenerPrestamoPendiente(int $idPrestamo): ?array
    {
        if ($idPrestamo < 1) {
            return null;
        }

        $consulta = $this->conexion->prepare(
            "SELECT p.id_prestamo, p.documento_aprendiz, p.serial,
                    p.fecha_hora_entrega, p.fecha_hora_devolucion_prevista,
                    u.nom_usu, u.Apel_usu, u.Id_usu, u.ficha_usu, f.Nom_forma,
                    e.codigo_inventario, t.nombre_tipo, ma.nombre_marca, mo.nombre_modelo
             FROM prestamos AS p
             INNER JOIN usuario AS u ON u.Id_usu = p.documento_aprendiz
             LEFT JOIN formacion AS f ON f.Ficha_forma = u.ficha_usu
             INNER JOIN equipos AS e ON e.Serial_pc = p.serial
             INNER JOIN tipos_equipos AS t ON t.id_tipo_equipo = e.Tipo_pc
             INNER JOIN modelos AS mo ON mo.id_modelo = e.Model_pc
             INNER JOIN marcas AS ma ON ma.id_marca = mo.id_marca
             WHERE p.id_prestamo = :id AND p.estado = 'Vigente'
             LIMIT 1"
        );
        $consulta->execute(['id' => $idPrestamo]);
        $prestamo = $consulta->fetch();

        return $prestamo ?: null;
    }

    /** Registra la devolución completa y revierte todos los cambios si una operación falla. */
    public function registrar(int $idPrestamo, string $condicion, string $observaciones = ''): array
    {
        if ($idPrestamo < 1) {
            throw new InvalidArgumentException('No se indicó un préstamo válido.');
        }

        if (!in_array($condicion, self::CONDICIONES, true)) {
            throw new InvalidArgumentException('Selecciona una condición válida para el equipo.');
        }

        $observaciones = trim($observaciones);
        if (mb_strlen($observaciones, 'UTF-8') > 5000) {
            throw new InvalidArgumentException('Las observaciones no pueden superar 5000 caracteres.');
        }

        try {
            $this->conexion->beginTransaction();

            $consultaPrestamo = $this->conexion->prepare(
                "SELECT p.id_prestamo, p.fecha_hora_devolucion_prevista,
                        p.serial, e.Estado_pc
                 FROM prestamos AS p
                 INNER JOIN equipos AS e ON e.Serial_pc = p.serial
                 WHERE p.id_prestamo = :id AND p.estado = 'Vigente'
                 FOR UPDATE"
            );
            $consultaPrestamo->execute(['id' => $idPrestamo]);
            $prestamo = $consultaPrestamo->fetch();

            if (!$prestamo) {
                throw new InvalidArgumentException('El préstamo ya fue devuelto o no existe.');
            }

            if ($prestamo['Estado_pc'] !== 'Prestado') {
                throw new InvalidArgumentException('El equipo no figura como prestado; revisa su estado antes de recibirlo.');
            }

            $ahora = $this->conexion->query('SELECT NOW()')->fetchColumn();
            $calculoMulta = null;
            if ($ahora > $prestamo['fecha_hora_devolucion_prevista']) {
                $tarifa = $this->conexion->query(
                    'SELECT id_tarifa, valor_hora_ordinaria, valor_hora_fin_semana
                     FROM tarifa
                     ORDER BY id_tarifa DESC
                     LIMIT 1
                     FOR UPDATE'
                )->fetch();

                if (!$tarifa) {
                    throw new RuntimeException('No hay una tarifa configurada para calcular la multa por retraso.');
                }

                $calculoMulta = $this->calcularMulta(
                    $prestamo['fecha_hora_devolucion_prevista'],
                    $ahora,
                    (float) $tarifa['valor_hora_ordinaria'],
                    (float) $tarifa['valor_hora_fin_semana']
                );
            }

            $estadoEquipo = $condicion === 'Bueno' ? 'Disponible' : 'Mantenimiento';
            $actualizarEquipo = $this->conexion->prepare(
                "UPDATE equipos SET Estado_pc = :estado
                 WHERE Serial_pc = :serial AND Estado_pc = 'Prestado'"
            );
            $actualizarEquipo->execute([
                'estado' => $estadoEquipo,
                'serial' => $prestamo['serial'],
            ]);
            if ($actualizarEquipo->rowCount() !== 1) {
                throw new InvalidArgumentException('No se pudo actualizar el estado del equipo devuelto.');
            }

            $actualizarPrestamo = $this->conexion->prepare(
                "UPDATE prestamos SET estado = 'Devuelto'
                 WHERE id_prestamo = :id AND estado = 'Vigente'"
            );
            $actualizarPrestamo->execute(['id' => $idPrestamo]);
            if ($actualizarPrestamo->rowCount() !== 1) {
                throw new InvalidArgumentException('El préstamo ya fue procesado por otra solicitud.');
            }

            $insertarDevolucion = $this->conexion->prepare(
                'INSERT INTO devoluciones
                    (id_prestamo, fecha_hora_recepcion, condiciones_entrega, observaciones)
                 VALUES (:id_prestamo, NOW(), :condicion, :observaciones)'
            );
            $insertarDevolucion->execute([
                'id_prestamo' => $idPrestamo,
                'condicion' => $condicion,
                'observaciones' => $observaciones === '' ? null : $observaciones,
            ]);

            if ($calculoMulta !== null) {
                $insertarMulta = $this->conexion->prepare(
                    "INSERT INTO multas
                        (id_prestamo, id_tarifa, horas_retraso, valor_total, fecha_registro, estado)
                     VALUES (:id_prestamo, :id_tarifa, :horas, :valor, NOW(), 'Pendiente')"
                );
                $insertarMulta->execute([
                    'id_prestamo' => $idPrestamo,
                    'id_tarifa' => $tarifa['id_tarifa'],
                    'horas' => $calculoMulta['horas'],
                    'valor' => $calculoMulta['valor'],
                ]);
            }

            $this->conexion->commit();

            return [
                'estado_equipo' => $estadoEquipo,
                'multa' => $calculoMulta,
            ];
        } catch (Throwable $error) {
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }

            throw $error;
        }
    }

    /** Separa el retraso por día hábil y fin de semana para aplicar cada tarifa. */
    private function calcularMulta(
        string $fechaPrevista,
        string $fechaRecepcion,
        float $tarifaOrdinaria,
        float $tarifaFinSemana
    ): array {
        $zonaUtc = new DateTimeZone('UTC');
        $inicio = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $fechaPrevista, $zonaUtc);
        $fin = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $fechaRecepcion, $zonaUtc);

        if (!$inicio || !$fin || $fin <= $inicio) {
            throw new RuntimeException('No se pudieron interpretar las fechas del préstamo para calcular la multa.');
        }

        $segundosOrdinarios = 0;
        $segundosFinSemana = 0;
        $cursor = $inicio;

        while ($cursor < $fin) {
            // Cada tramo termina al acabar el día, para clasificar correctamente fines de semana.
            $limiteDia = $cursor->modify('tomorrow')->setTime(0, 0);
            $siguiente = $limiteDia < $fin ? $limiteDia : $fin;
            $segundos = $siguiente->getTimestamp() - $cursor->getTimestamp();

            if ((int) $cursor->format('N') >= 6) {
                $segundosFinSemana += $segundos;
            } else {
                $segundosOrdinarios += $segundos;
            }
            $cursor = $siguiente;
        }

        $segundosTotales = $segundosOrdinarios + $segundosFinSemana;
        $horas = round($segundosTotales / 3600, 2);
        $valor = round(
            ($segundosOrdinarios / 3600 * $tarifaOrdinaria)
            + ($segundosFinSemana / 3600 * $tarifaFinSemana),
            2
        );

        return [
            'horas' => number_format($horas, 2, '.', ''),
            'valor' => number_format($valor, 2, '.', ''),
        ];
    }
}
