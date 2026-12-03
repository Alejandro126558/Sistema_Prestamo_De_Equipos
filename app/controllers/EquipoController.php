<?php

final class EquipoController
{
    private const COLUMNAS_CSV = [
        'serial_pc',
        'tipo_pc',
        'model_pc',
        'id_ambiente',
        'codigo_inventario',
        'estado_pc',
        'descripcion',
    ];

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
        if (($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('Selecciona un archivo CSV válido para importar.');
        }

        if (
            empty($archivo['tmp_name'])
            || !is_uploaded_file($archivo['tmp_name'])
            || strtolower(pathinfo($archivo['name'] ?? '', PATHINFO_EXTENSION)) !== 'csv'
        ) {
            throw new InvalidArgumentException('El archivo debe ser un CSV cargado desde el formulario.');
        }

        if (($archivo['size'] ?? 0) > 2 * 1024 * 1024) {
            throw new InvalidArgumentException('El archivo CSV no puede superar 2 MB.');
        }

        $filas = $this->leerCsv($archivo['tmp_name']);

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

    private function leerCsv(string $ruta): array
    {
        $archivo = fopen($ruta, 'rb');

        if ($archivo === false) {
            throw new InvalidArgumentException('No se pudo leer el archivo CSV.');
        }

        try {
            $primeraLinea = fgets($archivo);

            if ($primeraLinea === false) {
                throw new InvalidArgumentException('El archivo CSV está vacío.');
            }

            $separador = substr_count($primeraLinea, ';') > substr_count($primeraLinea, ',')
                ? ';'
                : ',';
            rewind($archivo);
            $encabezados = fgetcsv($archivo, 0, $separador, '"', '');

            if (!is_array($encabezados)) {
                throw new InvalidArgumentException('No se encontraron encabezados en el CSV.');
            }

            $encabezados = array_map(
                static function ($encabezado): string {
                    $encabezado = preg_replace('/^\xEF\xBB\xBF/', '', (string) $encabezado);

                    return strtolower(trim($encabezado));
                },
                $encabezados
            );

            if (array_diff(self::COLUMNAS_CSV, $encabezados) !== []) {
                throw new InvalidArgumentException(
                    'El CSV debe incluir estas columnas: Serial_pc, Tipo_pc, Model_pc, Id_ambiente, codigo_inventario, Estado_pc y descripcion.'
                );
            }

            if (count($encabezados) !== count(array_unique($encabezados))) {
                throw new InvalidArgumentException('El CSV contiene encabezados repetidos.');
            }

            $indices = array_flip($encabezados);
            $filas = [];
            $numeroFila = 1;

            while (($valores = fgetcsv($archivo, 0, $separador, '"', '')) !== false) {
                $numeroFila++;

                if ($valores === [null] || (count($valores) === 1 && trim((string) $valores[0]) === '')) {
                    continue;
                }

                if (count($valores) !== count($encabezados)) {
                    throw new InvalidArgumentException("Fila {$numeroFila}: la cantidad de columnas no coincide con los encabezados.");
                }

                $valores = array_map(static fn ($valor): string => trim((string) $valor), $valores);
                $fila = ['_linea' => $numeroFila];

                foreach (self::MAPA_COLUMNAS as $columna => $nombreCampo) {
                    $fila[$nombreCampo] = $valores[$indices[$columna]];
                }

                $filas[] = $fila;

                if (count($filas) > 500) {
                    throw new InvalidArgumentException('El archivo puede contener hasta 500 equipos por carga.');
                }
            }
        } finally {
            fclose($archivo);
        }

        return $filas;
    }
}
