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
<main class="sir-ec d-grid gap-3" data-sir-ec-page="reports">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h1 class="h3 mb-0"><?= e((string) $title) ?></h1>
        <a class="btn btn-primary" href="/emergency/mobile/report">Registrar estructura</a>
    </div>
    <?php if (!empty($showFilters)): ?>
        <form class="card card-body" method="get" action="/emergency/reports">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-3"><label class="form-label w-100">Evento<select class="form-select" name="event"><option value="">Todos</option><?php foreach (($events ?? []) as $event): ?><option value="<?= e((string) $event['uuid']) ?>" <?= (($filters['event_uuid'] ?? '') === $event['uuid']) ? 'selected' : '' ?>><?= e((string) $event['name']) ?></option><?php endforeach; ?></select></label></div>
                <div class="col-12 col-md-3"><label class="form-label w-100">Estado<select class="form-select" name="status"><option value="">Todos</option><?php foreach ($labels['reportStatuses'] as $value => $label): ?><option value="<?= e($value) ?>" <?= (($filters['status'] ?? '') === $value) ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label></div>
                <div class="col-12 col-md-3"><label class="form-label w-100">Condición<select class="form-select" name="condition"><option value="">Todas</option><?php foreach ($labels['conditions'] as $value => $label): ?><option value="<?= e($value) ?>" <?= (($filters['condition'] ?? '') === $value) ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label></div>
                <div class="col-12 col-md-2"><label class="form-label w-100">Atrapados<select class="form-select" name="trapped"><option value="">Todos</option><option value="1" <?= (($filters['trapped'] ?? '') === '1') ? 'selected' : '' ?>>Sí</option><option value="0" <?= (($filters['trapped'] ?? '') === '0') ? 'selected' : '' ?>>No</option></select></label></div>
                <div class="col-12 col-md-1"><button class="btn btn-outline-primary w-100">Filtrar</button></div>
            </div>
        </form>
    <?php endif; ?>
    <section class="card"><div class="card-body p-0">
        <?php if ($reports === []): ?><p class="p-3 text-muted mb-0">No hay reportes para mostrar.</p><?php else: ?>
        <div class="table-responsive"><table class="table table-hover align-middle mb-0">
            <thead><tr><th>Evento</th><th>Condición</th><th>Estado</th><th>Atrapados</th><th>Fecha</th><th></th></tr></thead><tbody>
            <?php foreach ($reports as $report): ?><tr>
                <td><?= e((string) $report['event_name']) ?></td>
                <td><span class="badge text-bg-<?= e($badge((string) $report['structure_condition'])) ?>"><?= e($conditionLabel((string) $report['structure_condition'])) ?></span></td>
                <td><span class="badge text-bg-<?= e($badge((string) $report['status'])) ?>"><?= e($statusLabel((string) $report['status'])) ?></span></td>
                <td><?= !empty($report['has_trapped_people']) ? 'Sí' : 'No' ?></td>
                <td><?= e((string) $report['created_at']) ?></td>
                <td><a class="btn btn-sm btn-outline-primary" href="/emergency/reports/<?= e((string) $report['uuid']) ?>">Ver</a></td>
            </tr><?php endforeach; ?>
            </tbody></table></div>
        <?php endif; ?>
    </div></section>
</main>
