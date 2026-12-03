<?php

final class CsvReader
{
    public static function validarCarga(array $archivo): string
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

        return $archivo['tmp_name'];
    }

    public static function leer(string $ruta, array $mapaColumnas, int $maxFilas, string $entidad): array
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
            $columnasRequeridas = array_keys($mapaColumnas);

            if (array_diff($columnasRequeridas, $encabezados) !== []) {
                $nombresColumnas = implode(', ', array_values($mapaColumnas));
                throw new InvalidArgumentException(
                    "El CSV debe incluir estas columnas: {$nombresColumnas}."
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
                    throw new InvalidArgumentException(
                        "Fila {$numeroFila}: la cantidad de columnas no coincide con los encabezados."
                    );
                }

                $valores = array_map(static fn ($valor): string => trim((string) $valor), $valores);
                $fila = ['_linea' => $numeroFila];

                foreach ($mapaColumnas as $nombreCsv => $nombreCampo) {
                    $fila[$nombreCampo] = $valores[$indices[$nombreCsv]];
                }

                $filas[] = $fila;

                if (count($filas) > $maxFilas) {
                    throw new InvalidArgumentException(
                        "El archivo puede contener hasta {$maxFilas} {$entidad} por carga."
                    );
                }
            }
        } finally {
            fclose($archivo);
        }

        return $filas;
    }
}
