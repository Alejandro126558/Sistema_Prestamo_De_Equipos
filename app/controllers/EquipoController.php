<?php

/** Adapta las solicitudes del módulo de equipos a las operaciones del modelo. */
final class EquipoController
{
    /** Orden de columnas usado por la exportación y compatible con el importador. */
    private const ENCABEZADOS_PLANTILLA = [
        'Serial_pc',
        'Tipo_pc',
        'Model_pc',
        'Id_ambiente',
        'codigo_inventario',
        'Estado_pc',
        'descripcion',
    ];

    private const MAPA_COLUMNAS = [
        'serial_pc' => 'Serial_pc',
        'tipo_pc' => 'Tipo_pc',
        'model_pc' => 'Model_pc',
        'id_ambiente' => 'Id_ambiente',
        'codigo_inventario' => 'codigo_inventario',
        'estado_pc' => 'Estado_pc',
        'descripcion' => 'descripcion',
    ];

    /** Recibe el modelo que consulta y actualiza el inventario. */
    public function __construct(private Equipo $equipos)
    {
    }

    /** Reúne registros, reportes y catálogos que necesita la vista de equipos. */
    public function obtenerDatos(): array
    {
        return [
            'equipos' => $this->equipos->listar(),
            'reportes' => $this->equipos->obtenerReportes(),
            'referencias' => $this->equipos->obtenerReferenciasCsv(),
        ];
    }

    /** Valida la solicitud de estado antes de delegar la transición al modelo. */
    public function cambiarEstado(string $serial, string $accion): bool
    {
        if ($serial === '') {
            throw new InvalidArgumentException('No se indicó el serial del equipo.');
        }

        return $this->equipos->cambiarEstado($serial, $accion);
    }

    /** Valida el archivo, interpreta sus filas y delega las reglas al modelo. */
    public function importarArchivo(array $archivo): int
    {
        $rutaCsv = CsvReader::validarCarga($archivo);
        $filas = CsvReader::leer($rutaCsv, self::MAPA_COLUMNAS, 500, 'equipos');

        return $this->equipos->importar($filas);
    }

    /** Descarga un CSV con los equipos registrados en el momento de la solicitud. */
    public function descargarPlantilla(): void
    {
        $equipos = $this->equipos->obtenerFilasPlantilla();

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="plantilla_equipos.csv"');
        header('Cache-Control: no-store, no-cache, must-revalidate');

        $salida = fopen('php://output', 'wb');
        if ($salida === false) {
            throw new RuntimeException('No se pudo generar el archivo CSV de equipos.');
        }

        fwrite($salida, "\xEF\xBB\xBF");
        try {
            if (fputcsv($salida, self::ENCABEZADOS_PLANTILLA, ';', '"', '', "\r\n") === false) {
                throw new RuntimeException('No se pudieron escribir los encabezados del CSV de equipos.');
            }

            foreach ($equipos as $equipo) {
                $fila = array_map(
                    static fn (string $campo): mixed => $equipo[$campo] ?? '',
                    self::ENCABEZADOS_PLANTILLA
                );
                if (fputcsv($salida, $fila, ';', '"', '', "\r\n") === false) {
                    throw new RuntimeException('No se pudieron escribir los registros actuales de equipos.');
                }
            }
        } finally {
            fclose($salida);
        }
    }

}
