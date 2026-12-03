<?php

/** Consulta las multas y registra sus pagos de forma segura ante solicitudes concurrentes. */
final class Multa
{
    /** Conserva la conexión PDO usada por las consultas de multas. */
    public function __construct(private PDO $conexion)
    {
    }

    /** Calcula cantidades pendientes, pagadas y el valor adeudado. */
    public function obtenerReportes(): array
    {
        return $this->conexion->query(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(LOWER(estado) = 'pendiente'), 0) AS pendientes,
                    COALESCE(SUM(LOWER(estado) = 'pagada'), 0) AS pagadas,
                    COALESCE(SUM(CASE WHEN LOWER(estado) = 'pendiente' THEN valor_total ELSE 0 END), 0) AS valor_pendiente
             FROM multas"
        )->fetch();
    }

    /** Lista multas con la información de la persona, formación y equipo prestado. */
    public function listar(): array
    {
        return $this->conexion->query(
            'SELECT m.id_multa, m.id_prestamo, m.horas_retraso, m.valor_total,
                    m.fecha_registro, m.estado, u.Id_usu, u.nom_usu, u.Apel_usu,
                    u.ficha_usu, f.Nom_forma, e.codigo_inventario,
                    t.valor_hora_ordinaria, t.valor_hora_fin_semana
             FROM multas AS m
             INNER JOIN prestamos AS p ON p.id_prestamo = m.id_prestamo
             INNER JOIN usuario AS u ON u.Id_usu = p.documento_aprendiz
             LEFT JOIN formacion AS f ON f.Ficha_forma = u.ficha_usu
             INNER JOIN equipos AS e ON e.Serial_pc = p.serial
             INNER JOIN tarifa AS t ON t.id_tarifa = m.id_tarifa
             ORDER BY m.fecha_registro DESC, m.id_multa DESC'
        )->fetchAll();
    }

    /** Marca como pagada solo una multa pendiente y evita registrar pagos repetidos. */
    public function registrarPago(int $idMulta): bool
    {
        if ($idMulta < 1) {
            throw new InvalidArgumentException('No se indicó una multa válida.');
        }

        try {
            $this->conexion->beginTransaction();

            $consultaMulta = $this->conexion->prepare(
                'SELECT id_multa, estado
                 FROM multas
                 WHERE id_multa = :id
                 FOR UPDATE'
            );
            $consultaMulta->execute(['id' => $idMulta]);
            $multa = $consultaMulta->fetch();

            if (!$multa) {
                throw new InvalidArgumentException('La multa seleccionada no existe.');
            }

            if (strtolower((string) $multa['estado']) !== 'pendiente') {
                $this->conexion->commit();

                return false;
            }

            // La fila permanece bloqueada hasta confirmar el cambio de estado.
            $actualizar = $this->conexion->prepare(
                "UPDATE multas SET estado = 'Pagada'
                 WHERE id_multa = :id AND LOWER(estado) = 'pendiente'"
            );
            $actualizar->execute(['id' => $idMulta]);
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
}
