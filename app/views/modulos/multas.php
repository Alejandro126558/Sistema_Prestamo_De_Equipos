<?php
// Muestra métricas y multas; solo permite registrar el pago cuando el estado aún es Pendiente.
?>
<main class="main-content dashboard-main">
    <div class="dashboard-heading">
        <div>
            <p class="eyebrow">Panel del instructor</p>
            <h1>Multas</h1>
            <p class="page-description">Consulta las multas generadas por devoluciones tardías.</p>
        </div>
    </div>

    <?php if ($errorMessage !== ''): ?>
        <div class="alert alert-error" role="alert"><?= e($errorMessage) ?></div>
    <?php endif; ?>

    <?php if ($flashMessage !== null): ?>
        <div class="alert <?= $flashMessage['tipo'] === 'error' ? 'alert-error' : 'alert-success' ?>" role="status">
            <?= e($flashMessage['mensaje']) ?>
        </div>
    <?php endif; ?>

    <?php
    $tarjetasReporte = [
        ['titulo' => 'Multas registradas', 'valor' => $reportes['total'], 'detalle' => 'Total histórico'],
        ['titulo' => 'Pendientes', 'valor' => $reportes['pendientes'], 'detalle' => 'Requieren seguimiento'],
        ['titulo' => 'Pagadas', 'valor' => $reportes['pagadas'], 'detalle' => 'Registradas como pagadas'],
        ['titulo' => 'Valor pendiente', 'valor' => '$' . number_format((float) $reportes['valor_pendiente'], 2, ',', '.'), 'detalle' => 'Suma de multas pendientes'],
    ];
    require __DIR__ . '/../layouts/report-cards.php';
    ?>

    <section class="content-card inventory-card" aria-labelledby="fines-title">
        <div class="section-heading">
            <div>
                <h2 id="fines-title">Detalle de multas</h2>
                <p><?= count($multas) ?> multa(s) registrada(s)</p>
            </div>
        </div>

        <?php if ($multas === []): ?>
            <div class="empty-state">Todavía no hay multas registradas.</div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                    <tr>
                        <th>Aprendiz</th>
                        <th>Ficha</th>
                        <th>Equipo</th>
                        <th>Fecha</th>
                        <th>Horas de retraso</th>
                        <th>Valor</th>
                        <th>Estado</th>
                        <th>Acción</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($multas as $multa): ?>
                        <tr>
                            <td>
                                <?= e(trim($multa['nom_usu'] . ' ' . $multa['Apel_usu'])) ?><br>
                                <small><?= e($multa['Id_usu']) ?></small>
                            </td>
                            <td><?= e($multa['ficha_usu'] ?? '—') ?> · <?= e($multa['Nom_forma'] ?? 'Sin formación') ?></td>
                            <td><?= e($multa['codigo_inventario']) ?></td>
                            <td><?= e($multa['fecha_registro'] ?? '—') ?></td>
                            <td><?= e($multa['horas_retraso'] ?? '—') ?></td>
                            <td>$<?= e(number_format((float) $multa['valor_total'], 2, ',', '.')) ?></td>
                            <td><?= e($multa['estado'] ?? 'Pendiente') ?></td>
                            <td>
                                <?php if (strtolower((string) $multa['estado']) === 'pendiente'): ?>
                                    <form method="post" action="<?= e($baseUrl) ?>/index.php?pagina=multas">
                                        <input type="hidden" name="accion" value="registrar_pago_multa">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="id_multa" value="<?= e($multa['id_multa']) ?>">
                                        <button class="button button-success button-small" type="submit">
                                            Registrar pago
                                        </button>
                                    </form>
                                <?php elseif (strtolower((string) $multa['estado']) === 'pagada'): ?>
                                    <span class="action-unavailable">Pago registrado</span>
                                <?php else: ?>
                                    <span class="action-unavailable">Acción no disponible</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>
