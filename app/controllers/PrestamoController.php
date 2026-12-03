<?php

/** Expone al enrutador las consultas y operaciones del módulo de préstamos. */
final class PrestamoController
{
    /** Recibe el modelo responsable de la lógica transaccional de préstamos. */
    public function __construct(private Prestamo $prestamos)
    {
    }

    /** Obtiene el historial de préstamos para la tabla del módulo. */
    /** Obtiene todas las filas necesarias para el historial. */
    public function obtenerListado(): array
    {
        return $this->prestamos->listar();
    }

    /** Obtiene los contadores usados por las tarjetas del módulo. */
    public function obtenerReportes(): array
    {
        return $this->prestamos->obtenerReportes();
    }

    /** Proporciona aprendices habilitados, equipos libres y la fecha mínima. */
    public function obtenerOpcionesFormulario(): array
    {
        return $this->prestamos->obtenerOpcionesFormulario();
    }

    /** Delega el registro y devuelve el identificador del préstamo creado. */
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
