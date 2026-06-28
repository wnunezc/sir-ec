<?php
$conditionLabel = static fn ($v) => $labels['conditions'][$v] ?? $v;
$statusLabel = static fn ($v) => $labels['reportStatuses'][$v] ?? ($labels['eventStatuses'][$v] ?? $v);
$badge = static fn ($v) => match ((string) $v) {
    'activo', 'validado_oficial' => 'success',
    'validado_campo' => 'info',
    'pendiente', 'borrador' => 'secondary',
    'requiere_revision', 'dano_visible' => 'warning',
    'rechazado', 'estructura_colapsada' => 'danger',
    'cerrado', 'archivado' => 'dark',
    default => 'secondary',
};
?>

<main class="sir-ec d-grid gap-3" data-sir-ec-page="dashboard">
    <?php if (!$installed): ?>
        <div class="alert alert-warning">
            <strong>SIR-EC no está migrado.</strong> Ejecuta <code>php public/cli.php migrate</code> antes de usar el módulo.
        </div>
    <?php endif; ?>

    <section class="row g-3">
        <?php foreach ([
            ['label'=>'Total de registros','value'=>$stats['total'] ?? 0,'class'=>'primary'],
            ['label'=>'Pendientes','value'=>$stats['pendiente'] ?? 0,'class'=>'secondary'],
            ['label'=>'Validados en campo','value'=>$stats['validado_campo'] ?? 0,'class'=>'info'],
            ['label'=>'Validados oficiales','value'=>$stats['validado_oficial'] ?? 0,'class'=>'success'],
            ['label'=>'Colapsadas','value'=>$stats['estructura_colapsada'] ?? 0,'class'=>'danger'],
            ['label'=>'Con personas atrapadas','value'=>$stats['trapped'] ?? 0,'class'=>'warning'],
        ] as $card): ?>
            <div class="col-6 col-xl-2">
                <article class="card h-100 sir-ec-stat">
                    <div class="card-body">
                        <div class="text-muted small"><?= e($card['label']) ?></div>
                        <div class="display-6 fw-bold text-<?= e($card['class']) ?>"><?= e((string) $card['value']) ?></div>
                    </div>
                </article>
            </div>
        <?php endforeach; ?>
    </section>

    <section class="row g-3">
        <div class="col-12">
            <div class="card h-100">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h2 class="h5 mb-0">Eventos activos</h2>
                    <span class="badge text-bg-primary"><?= e($labels['userTypes'][$access['type']] ?? $access['type']) ?></span>
                </div>
                <div class="card-body">
                    <?php if ($activeEvents === []): ?>
                        <p class="text-muted mb-0">No hay eventos activos disponibles para registrar estructuras.</p>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($activeEvents as $event): ?>
                                <div class="list-group-item px-0 d-flex justify-content-between gap-3 align-items-start">
                                    <div>
                                        <strong><?= e((string) $event['name']) ?></strong>
                                        <div class="text-muted small"><?= e($labels['types'][$event['emergency_type']] ?? $event['emergency_type']) ?> · <?= e((string) ($event['province'] ?? '')) ?></div>
                                    </div>
                                    <span class="badge text-bg-success">Activo</span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <section class="card">
        <div class="card-header"><h2 class="h5 mb-0">Registros recientes</h2></div>
        <div class="card-body p-0">
            <?php if ($recentReports === []): ?>
                <p class="p-3 text-muted mb-0">Aún no hay registros.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead><tr><th>Evento</th><th>Condición</th><th>Estado</th><th>Fecha</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($recentReports as $report): ?>
                            <tr>
                                <td><?= e((string) $report['event_name']) ?></td>
                                <td><span class="badge text-bg-<?= e($badge((string) $report['structure_condition'])) ?>"><?= e($conditionLabel((string) $report['structure_condition'])) ?></span></td>
                                <td><span class="badge text-bg-<?= e($badge((string) $report['status'])) ?>"><?= e($statusLabel((string) $report['status'])) ?></span></td>
                                <td><?= e((string) $report['created_at']) ?></td>
                                <td><a class="btn btn-sm btn-outline-primary" href="/emergency/reports/<?= e((string) $report['uuid']) ?>">Ver</a></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </section>
</main>
