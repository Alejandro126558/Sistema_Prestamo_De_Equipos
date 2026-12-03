<?php

final class AuthController
{
    public function __construct(private Usuario $usuarios)
    {
    }

    public function iniciarSesion(string $documento, string $contrasena): ?array
    {
        return $this->usuarios->autenticar($documento, $contrasena);
    }
}
