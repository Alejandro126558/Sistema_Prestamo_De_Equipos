<?php

final class UsuarioController
{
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

    public function __construct(private Usuario $usuarios)
    {
    }

    public function obtenerDatos(): array
    {
        return [
            'usuarios' => $this->usuarios->listar(),
            'reportes' => $this->usuarios->obtenerReportes(),
            'referencias' => $this->usuarios->obtenerReferenciasCsv(),
        ];
    }

    public function importarArchivo(array $archivo): int
    {
        $rutaCsv = CsvReader::validarCarga($archivo);
        $filas = CsvReader::leer($rutaCsv, self::MAPA_COLUMNAS, 500, 'usuarios');

        return $this->usuarios->importar($filas);
    }

    public function cambiarEstado(string $documento, string $accion, string $documentoActor): bool
    {
        return $this->usuarios->cambiarEstado($documento, $accion, $documentoActor);
    }

    public function descargarPlantilla(): void
    {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="plantilla_usuarios.csv"');

        $salida = fopen('php://output', 'wb');
        fwrite($salida, "\xEF\xBB\xBF");
        fputcsv($salida, self::ENCABEZADOS_PLANTILLA, ';');
        fclose($salida);
    }
}
