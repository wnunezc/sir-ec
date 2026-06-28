<?php
$statusLabel = static fn ($v) => $labels['worksiteStatuses'][$v] ?? $v;
$priorityLabel = static fn ($v) => $labels['worksitePriorities'][$v] ?? $v;
$conditionLabel = static fn ($v) => $labels['conditions'][$v] ?? $v;
$badge = static fn ($v) => \App\Surface\EmergencyMapping\Services\EmergencyLabels::badge((string) $v);
$currentWorksitePage = 'worksites';
?>
<main class="sir-ec d-grid gap-3" data-sir-ec-page="worksites">
    <div>
        <div>
            <p class="text-uppercase text-muted small fw-semibold mb-1">Área Operativa</p>
            <h1 class="h3 mb-0">Frentes operativos</h1>
            <p class="text-muted mb-0">Listado general de frentes abiertos, asignados, en progreso o completados.</p>
        </div>
    </div>

    <form class="card card-body" method="get" action="/emergency/rescuer/worksites">
        <?php require __DIR__ . '/../partials/worksite-filters.php'; ?>
    </form>

    <section class="card">
        <div class="card-body p-0">
            <?php if ($worksites === []): ?>
                <p class="p-3 text-muted mb-0">No hay frentes operativos para los filtros seleccionados.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead><tr><th>Código</th><th>Evento</th><th>Estructura</th><th>Prioridad</th><th>Estado</th><th>Ubicación</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($worksites as $worksite): ?>
                            <tr>
                                <td><strong><?= e((string) $worksite['code']) ?></strong></td>
                                <td><?= e((string) $worksite['event_name']) ?></td>
                                <td><span class="badge text-bg-<?= e($badge((string) $worksite['structure_condition'])) ?>"><?= e($conditionLabel((string) $worksite['structure_condition'])) ?></span></td>
                                <td><span class="badge text-bg-<?= e($badge((string) $worksite['priority'])) ?>"><?= e($priorityLabel((string) $worksite['priority'])) ?></span></td>
                                <td><span class="badge text-bg-<?= e($badge((string) $worksite['status'])) ?>"><?= e($statusLabel((string) $worksite['status'])) ?></span></td>
                                <td><span class="small"><?= e((string) $worksite['latitude']) ?>, <?= e((string) $worksite['longitude']) ?></span></td>
                                <td><a class="btn btn-sm btn-primary" href="/emergency/worksites/<?= e((string) $worksite['uuid']) ?>/scan">Operar</a></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </section>
</main>
