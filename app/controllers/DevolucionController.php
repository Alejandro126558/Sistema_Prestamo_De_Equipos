<?php

final class DevolucionController
{
    public function __construct(private Devolucion $devoluciones)
    {
    }

    public function obtenerDatos(): array
    {
        return [
            'reportes' => $this->devoluciones->obtenerReportes(),
            'pendientes' => $this->devoluciones->listarPendientes(),
            'devoluciones' => $this->devoluciones->listar(),
        ];
    }

    public function obtenerPrestamoPendiente(int $idPrestamo): ?array
    {
        return $this->devoluciones->obtenerPrestamoPendiente($idPrestamo);
    }

    public function registrar(int $idPrestamo, string $condicion, string $observaciones): array
    {
        return $this->devoluciones->registrar($idPrestamo, $condicion, $observaciones);
    }
}
