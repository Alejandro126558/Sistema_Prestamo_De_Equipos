<?php

/** Coordina las operaciones de consulta, importación y estado de usuarios. */
final class UsuarioController
{
    /** Columnas del CSV; su orden también define cómo se exportan los usuarios. */
    private const ENCABEZADOS_PLANTILLA = [
        'Id_usu',
        'nom_usu',
        'Apel_usu',
        'ficha_usu',
        'correo_usu',
        'Rol_usu',
        'Id_estado_usu',
    ];

    private const MAPA_COLUMNAS = [
        'id_usu' => 'Id_usu',
        'nom_usu' => 'nom_usu',
        'apel_usu' => 'Apel_usu',
        'ficha_usu' => 'ficha_usu',
        'correo_usu' => 'correo_usu',
        'rol_usu' => 'Rol_usu',
        'id_estado_usu' => 'Id_estado_usu',
    ];

    /** Recibe el modelo que administra los registros de usuario. */
    public function __construct(private Usuario $usuarios)
    {
    }

    /** Reúne los datos del listado y las referencias para validar archivos CSV. */
    public function obtenerDatos(): array
    {
        return [
            'usuarios' => $this->usuarios->listar(),
            'reportes' => $this->usuarios->obtenerReportes(),
            'referencias' => $this->usuarios->obtenerReferenciasCsv(),
        ];
    }

    /** Valida y procesa el archivo de usuarios enviado desde el formulario. */
    public function importarArchivo(array $archivo): int
    {
        $rutaCsv = CsvReader::validarCarga($archivo);
        $filas = CsvReader::leer($rutaCsv, self::MAPA_COLUMNAS, 500, 'usuarios');

        return $this->usuarios->importar($filas);
    }

    /** Delega al modelo la transición de estado y sus protecciones. */
    public function cambiarEstado(string $documento, string $accion, string $documentoActor): bool
    {
        return $this->usuarios->cambiarEstado($documento, $accion, $documentoActor);
    }

    /** Descarga un CSV con los usuarios registrados en el momento de la solicitud. */
    public function descargarPlantilla(): void
    {
        $usuarios = $this->usuarios->obtenerFilasPlantilla();

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="plantilla_usuarios.csv"');
        header('Cache-Control: no-store, no-cache, must-revalidate');

        $salida = fopen('php://output', 'wb');
        if ($salida === false) {
            throw new RuntimeException('No se pudo generar el archivo CSV de usuarios.');
        }

        fwrite($salida, "\xEF\xBB\xBF");
        try {
            if (fputcsv($salida, self::ENCABEZADOS_PLANTILLA, ';', '"', '', "\r\n") === false) {
                throw new RuntimeException('No se pudieron escribir los encabezados del CSV de usuarios.');
            }

            foreach ($usuarios as $usuario) {
                $fila = array_map(
                    static fn (string $campo): mixed => $usuario[$campo] ?? '',
                    self::ENCABEZADOS_PLANTILLA
                );
                if (fputcsv($salida, $fila, ';', '"', '', "\r\n") === false) {
                    throw new RuntimeException('No se pudieron escribir los registros actuales de usuarios.');
                }
            }
        } finally {
            fclose($salida);
        }
    }
}
