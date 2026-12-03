<?php

final class MultaController
{
    public function __construct(private Multa $multas)
    {
    }

    public function obtenerDatos(): array
    {
        return [
            'reportes' => $this->multas->obtenerReportes(),
            'multas' => $this->multas->listar(),
        ];
    }

    public function registrarPago(int $idMulta): bool
    {
        return $this->multas->registrarPago($idMulta);
    }
}
