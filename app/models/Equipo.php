<?php

/** Consulta y administra equipos, incluyendo la validación de sus importaciones CSV. */
final class Equipo
{
    /** Conserva la conexión PDO usada por las consultas del inventario. */
    public function __construct(private PDO $conexion)
    {
    }

    /** Lista los equipos y los nombres asociados a sus referencias. */
    public function listar(): array
    {
        $consulta = $this->conexion->query(
            'SELECT e.Serial_pc, e.codigo_inventario, e.Estado_pc, e.descripcion,
                    e.Tipo_pc, t.nombre_tipo, e.Model_pc, m.nombre_modelo,
                    ma.nombre_marca, e.Id_ambiente, a.nombre_ambiente
             FROM equipos AS e
             INNER JOIN tipos_equipos AS t ON t.id_tipo_equipo = e.Tipo_pc
             INNER JOIN modelos AS m ON m.id_modelo = e.Model_pc
             INNER JOIN marcas AS ma ON ma.id_marca = m.id_marca
             LEFT JOIN ambientes AS a ON a.id_ambiente = e.Id_ambiente
             ORDER BY e.codigo_inventario'
        );

        return $consulta->fetchAll();
    }

    /** Devuelve las columnas exactas del CSV con el estado actual del inventario. */
    public function obtenerFilasPlantilla(): array
    {
        return $this->conexion->query(
            'SELECT Serial_pc, Tipo_pc, Model_pc, Id_ambiente,
                    codigo_inventario, Estado_pc, descripcion
             FROM equipos
             ORDER BY codigo_inventario'
        )->fetchAll();
    }

    /** Cuenta equipos por estado para las tarjetas del módulo. */
    public function obtenerReportes(): array
    {
        return $this->conexion->query(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(Estado_pc = 'Disponible'), 0) AS disponibles,
                    COALESCE(SUM(Estado_pc = 'Prestado'), 0) AS prestados,
                    COALESCE(SUM(Estado_pc = 'Mantenimiento'), 0) AS mantenimiento
             FROM equipos"
        )->fetch();
    }

    /** Aplica solo las transiciones permitidas entre Disponible y Mantenimiento. */
    public function cambiarEstado(string $serial, string $accion): bool
    {
        $transiciones = [
            'inactivar' => ['Disponible', 'Mantenimiento'],
            'activar' => ['Mantenimiento', 'Disponible'],
        ];

        if (!isset($transiciones[$accion])) {
            throw new InvalidArgumentException('La acción de estado no es válida.');
        }

        [$estadoActual, $nuevoEstado] = $transiciones[$accion];
        $consulta = $this->conexion->prepare(
            'UPDATE equipos
             SET Estado_pc = :nuevo_estado
             WHERE Serial_pc = :serial AND Estado_pc = :estado_actual'
        );
        $consulta->execute([
            'nuevo_estado' => $nuevoEstado,
            'serial' => $serial,
            'estado_actual' => $estadoActual,
        ]);

        return $consulta->rowCount() === 1;
    }

    /** Obtiene los identificadores de tipos, modelos y ambientes válidos para un CSV. */
    public function obtenerReferenciasCsv(): array
    {
        return [
            'tipos' => $this->conexion
                ->query('SELECT id_tipo_equipo, nombre_tipo FROM tipos_equipos ORDER BY nombre_tipo')
                ->fetchAll(),
            'modelos' => $this->conexion
                ->query(
                    'SELECT m.id_modelo, m.nombre_modelo, ma.nombre_marca
                     FROM modelos AS m
                     INNER JOIN marcas AS ma ON ma.id_marca = m.id_marca
                     ORDER BY ma.nombre_marca, m.nombre_modelo'
                )
                ->fetchAll(),
            'ambientes' => $this->conexion
                ->query('SELECT id_ambiente, nombre_ambiente FROM ambientes ORDER BY nombre_ambiente')
                ->fetchAll(),
        ];
    }

    /** Valida referencias, estados y duplicados antes de insertar cualquier equipo. */
    public function importar(array $filas): int
    {
        if ($filas === []) {
            throw new InvalidArgumentException('El CSV no contiene equipos para importar.');
        }

        if (count($filas) > 500) {
            throw new InvalidArgumentException('El archivo puede contener hasta 500 equipos por carga.');
        }

        $tiposValidos = array_fill_keys(
            $this->conexion->query('SELECT id_tipo_equipo FROM tipos_equipos')->fetchAll(PDO::FETCH_COLUMN),
            true
        );
        $modelosValidos = array_fill_keys(
            $this->conexion->query('SELECT id_modelo FROM modelos')->fetchAll(PDO::FETCH_COLUMN),
            true
        );
        $ambientesValidos = array_fill_keys(
            $this->conexion->query('SELECT id_ambiente FROM ambientes')->fetchAll(PDO::FETCH_COLUMN),
            true
        );

        $seriales = [];
        $codigos = [];
        $equiposValidados = [];

        foreach ($filas as $equipo) {
            $linea = $equipo['_linea'];
            $serial = trim($equipo['Serial_pc']);
            $codigo = trim($equipo['codigo_inventario']);
            $tipo = filter_var($equipo['Tipo_pc'], FILTER_VALIDATE_INT);
            $modelo = filter_var($equipo['Model_pc'], FILTER_VALIDATE_INT);
            $ambienteTexto = trim($equipo['Id_ambiente']);
            $ambiente = $ambienteTexto === ''
                ? null
                : filter_var($ambienteTexto, FILTER_VALIDATE_INT);
            $estado = trim($equipo['Estado_pc']) ?: 'Disponible';
            $descripcion = trim($equipo['descripcion']);

            if ($serial === '' || mb_strlen($serial, 'UTF-8') > 100) {
                throw new InvalidArgumentException("Fila {$linea}: Serial_pc es obligatorio y admite hasta 100 caracteres.");
            }

            if ($codigo === '' || mb_strlen($codigo, 'UTF-8') > 30) {
                throw new InvalidArgumentException("Fila {$linea}: codigo_inventario es obligatorio y admite hasta 30 caracteres.");
            }

            if ($tipo === false || $tipo < 1 || !isset($tiposValidos[$tipo])) {
                throw new InvalidArgumentException("Fila {$linea}: Tipo_pc no corresponde a un tipo existente.");
            }

            if ($modelo === false || $modelo < 1 || !isset($modelosValidos[$modelo])) {
                throw new InvalidArgumentException("Fila {$linea}: Model_pc no corresponde a un modelo existente.");
            }

            if (
                $ambienteTexto !== ''
                && ($ambiente === false || $ambiente < 1 || !isset($ambientesValidos[$ambiente]))
            ) {
                throw new InvalidArgumentException("Fila {$linea}: Id_ambiente no corresponde a un ambiente existente.");
            }

            if (!in_array($estado, ['Disponible', 'Mantenimiento'], true)) {
                throw new InvalidArgumentException(
                    "Fila {$linea}: Estado_pc debe ser Disponible o Mantenimiento; los préstamos actualizan este estado."
                );
            }

            // La comparación normalizada también detecta diferencias solo de mayúsculas.
            $serialNormalizado = strtolower($serial);
            $codigoNormalizado = strtolower($codigo);
            if (isset($seriales[$serialNormalizado])) {
                throw new InvalidArgumentException("Fila {$linea}: el serial está repetido dentro del CSV.");
            }

            if (isset($codigos[$codigoNormalizado])) {
                throw new InvalidArgumentException("Fila {$linea}: el código de inventario está repetido dentro del CSV.");
            }

            $seriales[$serialNormalizado] = $linea;
            $codigos[$codigoNormalizado] = $linea;
            $equiposValidados[] = [
                'serial' => $serial,
                'tipo' => $tipo,
                'modelo' => $modelo,
                'ambiente' => $ambiente,
                'codigo' => $codigo,
                'estado' => $estado,
                'descripcion' => $descripcion === '' ? null : $descripcion,
            ];
        }

        $serialesCsv = array_column($equiposValidados, 'serial');
        $codigosCsv = array_column($equiposValidados, 'codigo');
        $marcadoresSeriales = implode(',', array_fill(0, count($serialesCsv), '?'));
        $marcadoresCodigos = implode(',', array_fill(0, count($codigosCsv), '?'));
        $existentesConsulta = $this->conexion->prepare(
            "SELECT Serial_pc, codigo_inventario
             FROM equipos
             WHERE Serial_pc IN ({$marcadoresSeriales})
                OR codigo_inventario IN ({$marcadoresCodigos})"
        );
        $existentesConsulta->execute(array_merge($serialesCsv, $codigosCsv));

        foreach ($existentesConsulta->fetchAll() as $existente) {
            $serialNormalizado = strtolower($existente['Serial_pc']);
            if (isset($seriales[$serialNormalizado])) {
                $linea = $seriales[$serialNormalizado];
                throw new InvalidArgumentException("Fila {$linea}: el serial ya está registrado.");
            }

            $codigoNormalizado = strtolower($existente['codigo_inventario']);
            if (isset($codigos[$codigoNormalizado])) {
                $linea = $codigos[$codigoNormalizado];
                throw new InvalidArgumentException("Fila {$linea}: el código de inventario ya está registrado.");
            }
        }

        $insertar = $this->conexion->prepare(
            'INSERT INTO equipos
                (Serial_pc, Tipo_pc, Model_pc, Id_ambiente, codigo_inventario, Estado_pc, descripcion)
             VALUES
                (:serial, :tipo, :modelo, :ambiente, :codigo, :estado, :descripcion)'
        );

        // La transacción evita importar solo una parte del archivo si ocurre un error.
        try {
            $this->conexion->beginTransaction();

            foreach ($equiposValidados as $equipo) {
                $insertar->execute($equipo);
            }

            $this->conexion->commit();
        } catch (PDOException $error) {
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }

            throw $error;
        }

        return count($equiposValidados);
    }
}
