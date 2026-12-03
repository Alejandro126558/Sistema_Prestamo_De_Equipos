<?php

/** Coordina el inicio de sesión delegando la validación al modelo Usuario. */
final class AuthController
{
    /** Recibe el modelo que consulta y valida las cuentas del sistema. */
    public function __construct(private Usuario $usuarios)
    {
    }

    /** Devuelve el instructor autenticado o null si las credenciales no son válidas. */
    public function iniciarSesion(string $documento, string $contrasena): ?array
    {
        return $this->usuarios->autenticar($documento, $contrasena);
    }
}
