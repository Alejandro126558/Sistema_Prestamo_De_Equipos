<?php

final class Usuario
{
    public function __construct(private PDO $conexion)
    {
    }

    public function autenticar(string $documento, string $contrasena): ?array
    {
        $consulta = $this->conexion->prepare(
            'SELECT u.Id_usu, u.nom_usu, u.Apel_usu, u.contrasena,
                    u.Id_estado_usu, r.nombre_rol
             FROM usuario AS u
             INNER JOIN roles AS r ON r.id_rol = u.Rol_usu
             WHERE u.Id_usu = :documento
             LIMIT 1'
        );
        $consulta->execute(['documento' => $documento]);

        $usuario = $consulta->fetch();

        if (
            !$usuario
            || $usuario['Id_estado_usu'] !== 'Activo'
            || $usuario['nombre_rol'] !== 'Instructor'
            || !password_verify($contrasena, $usuario['contrasena'] ?? '')
        ) {
            return null;
        }

        return [
            'documento' => $usuario['Id_usu'],
            'nombre' => trim($usuario['nom_usu'] . ' ' . $usuario['Apel_usu']),
            'rol' => $usuario['nombre_rol'],
        ];
    }
}
