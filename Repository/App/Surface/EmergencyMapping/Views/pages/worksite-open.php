<?php
$conditionLabel = static fn ($v) => $labels['conditions'][$v] ?? $v;
$statusLabel = static fn ($v) => $labels['reportStatuses'][$v] ?? $v;
$badge = static fn ($v) => \App\Surface\EmergencyMapping\Services\EmergencyLabels::badge((string) $v);
$currentWorksitePage = 'open';
?>
<main class="sir-ec d-grid gap-3" data-sir-ec-page="worksite-open">
    <div>
        <p class="text-uppercase text-muted small fw-semibold mb-1">Área Operativa</p>
        <h1 class="h3 mb-0">Abrir desde validaciones</h1>
        <p class="text-muted mb-0">Convierte estructuras validadas sin frente en frentes operativos con prioridad, marcaje y notas.</p>
    </div>

    <form class="card card-body" method="get" action="/emergency/rescuer/open">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-md-5">
                <label class="form-label w-100">Evento
                    <select class="form-select" name="event">
                        <option value="">Todos</option>
                        <?php foreach (($events ?? []) as $event): ?>
                            <option value="<?= e((string) $event['uuid']) ?>" <?= (($filters['event_uuid'] ?? '') === $event['uuid']) ? 'selected' : '' ?>><?= e((string) $event['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>
            <div class="col-12 col-md-5">
                <label class="form-label w-100">Condición
                    <select class="form-select" name="condition">
                        <option value="">Todas</option>
                        <?php foreach ($labels['conditions'] as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= (($filters['condition'] ?? '') === $value) ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>
            <div class="col-12 col-md-2"><button class="btn btn-outline-primary w-100">Filtrar</button></div>
        </div>
    </form>

    <section class="d-grid gap-3">
        <?php if ($candidates === []): ?>
            <article class="card"><div class="card-body"><p class="text-muted mb-0">No hay estructuras validadas pendientes por abrir como frente.</p></div></article>
        <?php else: ?>
            <?php foreach ($candidates as $report): ?>
                <article class="card">
                    <div class="card-body">
                        <div class="d-flex flex-wrap justify-content-between gap-2">
                            <div>
                                <h2 class="h5 mb-1"><?= e((string) $report['event_name']) ?></h2>
                                <p class="text-muted mb-1"><?= e((string) ($report['address_text'] ?? '')) ?></p>
                                <span class="badge text-bg-<?= e($badge((string) $report['structure_condition'])) ?>"><?= e($conditionLabel((string) $report['structure_condition'])) ?></span>
                                <span class="badge text-bg-<?= e($badge((string) $report['status'])) ?>"><?= e($statusLabel((string) $report['status'])) ?></span>
                            </div>
                            <a class="btn btn-sm btn-outline-secondary align-self-start" href="/emergency/reports/<?= e((string) $report['uuid']) ?>">Ver validación</a>
                        </div>
                        <form class="row g-2 align-items-end mt-3" method="post" action="/emergency/reports/<?= e((string) $report['uuid']) ?>/worksite/start">
                            <?= $csrfField ?>
                            <div class="col-12 col-md-3">
                                <label class="form-label w-100">Prioridad
                                    <select class="form-select" name="priority">
                                        <?php foreach ($labels['worksitePriorities'] as $value => $label): ?>
                                            <option value="<?= e($value) ?>" <?= (!empty($report['has_trapped_people']) && $value === 'critica') ? 'selected' : '' ?>><?= e($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </label>
                            </div>
                            <div class="col-12 col-md-3"><label class="form-label w-100">Marcaje visible<input class="form-control" name="marking_code" maxlength="80"></label></div>
                            <div class="col-12 col-md-4"><label class="form-label w-100">Notas<input class="form-control" name="notes" maxlength="255"></label></div>
                            <div class="col-12 col-md-2"><button class="btn btn-primary w-100">Abrir frente</button></div>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</main>
