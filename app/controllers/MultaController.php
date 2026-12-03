<?php

/** Coordina la consulta de multas y el registro de sus pagos. */
final class MultaController
{
    /** Recibe el modelo que consulta las multas y actualiza sus pagos. */
    public function __construct(private Multa $multas)
    {
    }

    /** Devuelve las métricas y las filas que se muestran en el módulo. */
    public function obtenerDatos(): array
    {
        return [
            'reportes' => $this->multas->obtenerReportes(),
            'multas' => $this->multas->listar(),
        ];
    }

    /** Marca como pagada una multa pendiente mediante el modelo. */
    public function registrarPago(int $idMulta): bool
    {
        return $this->multas->registrarPago($idMulta);
    }
}
