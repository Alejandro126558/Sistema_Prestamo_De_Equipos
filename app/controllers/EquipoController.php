<?php

final class EquipoController
{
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

    public function __construct(private Equipo $equipos)
    {
    }

    public function obtenerDatos(): array
    {
        return [
            'equipos' => $this->equipos->listar(),
            'reportes' => $this->equipos->obtenerReportes(),
            'referencias' => $this->equipos->obtenerReferenciasCsv(),
        ];
    }

    public function cambiarEstado(string $serial, string $accion): bool
    {
        if ($serial === '') {
            throw new InvalidArgumentException('No se indicó el serial del equipo.');
        }

        return $this->equipos->cambiarEstado($serial, $accion);
    }

    public function importarArchivo(array $archivo): int
    {
        $rutaCsv = CsvReader::validarCarga($archivo);
        $filas = CsvReader::leer($rutaCsv, self::MAPA_COLUMNAS, 500, 'equipos');

        return $this->equipos->importar($filas);
    }

    public function descargarPlantilla(): void
    {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="plantilla_equipos.csv"');

        $salida = fopen('php://output', 'wb');
        fwrite($salida, "\xEF\xBB\xBF");
        fputcsv($salida, self::ENCABEZADOS_PLANTILLA, ';');
        fclose($salida);
    }

}
