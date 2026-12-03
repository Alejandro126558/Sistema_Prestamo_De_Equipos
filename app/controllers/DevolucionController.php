<?php

/** Coordina el historial, los pendientes y el registro de devoluciones. */
final class DevolucionController
{
    /** Recibe el modelo que registra y consulta las devoluciones. */
    public function __construct(private Devolucion $devoluciones)
    {
    }

    /** Prepara métricas, préstamos pendientes e historial para la vista. */
    public function obtenerDatos(): array
    {
        return [
            'reportes' => $this->devoluciones->obtenerReportes(),
            'pendientes' => $this->devoluciones->listarPendientes(),
            'devoluciones' => $this->devoluciones->listar(),
        ];
    }

    /** Busca un préstamo que todavía pueda recibirse. */
    public function obtenerPrestamoPendiente(int $idPrestamo): ?array
    {
        return $this->devoluciones->obtenerPrestamoPendiente($idPrestamo);
    }

    /** Registra la recepción y devuelve el nuevo estado del equipo y la posible multa. */
    public function registrar(int $idPrestamo, string $condicion, string $observaciones): array
    {
        return $this->devoluciones->registrar($idPrestamo, $condicion, $observaciones);
    }
}
