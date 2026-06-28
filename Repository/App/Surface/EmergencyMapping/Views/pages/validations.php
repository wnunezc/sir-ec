<?php
$conditionLabel = static fn ($v) => $labels['conditions'][$v] ?? $v;
$statusLabel = static fn ($v) => $labels['reportStatuses'][$v] ?? ($labels['eventStatuses'][$v] ?? $v);
$badge = static fn ($v) => match ((string) $v) {
    'validado_oficial' => 'success', 'validado_campo' => 'info', 'requiere_revision' => 'warning', 'rechazado' => 'danger', default => 'secondary',
};
?>
<main class="sir-ec d-grid gap-3" data-sir-ec-page="validations">
    <h1 class="h3 mb-0">Cola de validación</h1>
    <form class="card card-body" method="get" action="/emergency/validations">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-md-3"><label class="form-label w-100">Evento<select class="form-select" name="event"><option value="">Todos</option><?php foreach ($events as $event): ?><option value="<?= e((string) $event['uuid']) ?>" <?= (($filters['event_uuid'] ?? '') === $event['uuid']) ? 'selected' : '' ?>><?= e((string) $event['name']) ?></option><?php endforeach; ?></select></label></div>
            <div class="col-12 col-md-3"><label class="form-label w-100">Estado<select class="form-select" name="status"><?php foreach ($labels['reportStatuses'] as $value => $label): ?><option value="<?= e($value) ?>" <?= (($filters['status'] ?? '') === $value) ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label></div>
            <div class="col-12 col-md-3"><label class="form-label w-100">Condición<select class="form-select" name="condition"><option value="">Todas</option><?php foreach ($labels['conditions'] as $value => $label): ?><option value="<?= e($value) ?>" <?= (($filters['condition'] ?? '') === $value) ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label></div>
            <div class="col-12 col-md-2"><label class="form-label w-100">Atrapados<select class="form-select" name="trapped"><option value="">Todos</option><option value="1" <?= (($filters['trapped'] ?? '') === '1') ? 'selected' : '' ?>>Sí</option><option value="0" <?= (($filters['trapped'] ?? '') === '0') ? 'selected' : '' ?>>No</option></select></label></div>
            <div class="col-12 col-md-1"><button class="btn btn-outline-primary w-100">Filtrar</button></div>
        </div>
    </form>
    <section class="row g-3">
        <?php if ($reports === []): ?><p class="text-muted">No hay registros en la cola seleccionada.</p><?php endif; ?>
        <?php foreach ($reports as $report): ?>
            <div class="col-12 col-lg-6 col-xl-4"><article class="card h-100"><div class="card-body"><div class="d-flex justify-content-between gap-2"><h2 class="h5"><?= e($conditionLabel((string) $report['structure_condition'])) ?></h2><span class="badge text-bg-<?= e($badge((string) $report['status'])) ?>"><?= e($statusLabel((string) $report['status'])) ?></span></div><p class="text-muted small mb-2"><?= e((string) $report['event_name']) ?> · <?= e((string) $report['created_at']) ?></p><p><?= !empty($report['has_trapped_people']) ? 'Prioridad: personas atrapadas confirmadas.' : 'Sin personas atrapadas confirmadas.' ?></p><a class="btn btn-outline-primary" href="/emergency/reports/<?= e((string) $report['uuid']) ?>">Revisar</a></div></article></div>
        <?php endforeach; ?>
    </section>
</main>
