<?php

final class PrestamoController
{
    public function __construct(private Prestamo $prestamos)
    {
    }

    public function obtenerListado(): array
    {
        return $this->prestamos->listar();
    }

    public function obtenerReportes(): array
    {
        return $this->prestamos->obtenerReportes();
    }

    public function obtenerOpcionesFormulario(): array
    {
        return $this->prestamos->obtenerOpcionesFormulario();
    }

    public function registrar(
        string $documentoAprendiz,
        string $serialEquipo,
        string $fechaDevolucion,
        string $documentoInstructor
    ): int {
        return $this->prestamos->registrar(
            $documentoAprendiz,
            $serialEquipo,
            $fechaDevolucion,
            $documentoInstructor
        );
    }
}
