<?php
$jobTypeLabel = static fn ($v) => $labels['jobTypes'][$v] ?? $v;
$jobStatusLabel = static fn ($v) => $labels['jobStatuses'][$v] ?? $v;
$extractionTypeLabel = static fn ($v) => $labels['extractionTypes'][$v] ?? $v;
$badge = static fn ($v) => \App\Surface\EmergencyMapping\Services\EmergencyLabels::badge((string) $v);
$currentWorksitePage = 'jobs';
require __DIR__ . '/../partials/worksite-option-label.php';
?>
<main class="sir-ec d-grid gap-3" data-sir-ec-page="worksite-activity">
    <div>
        <p class="text-uppercase text-muted small fw-semibold mb-1">Área Operativa</p>
        <h1 class="h3 mb-0">Trabajos y extracciones</h1>
        <p class="text-muted mb-0">Documenta actividades, resultados y extracciones realizadas en cada frente.</p>
    </div>

    <section class="row g-3">
        <div class="col-12 col-xl-6">
            <form class="card h-100" method="post" action="/emergency/rescuer/jobs">
                <?= $csrfField ?>
                <div class="card-header"><h2 class="h5 mb-0">Registrar trabajo</h2></div>
                <div class="card-body d-grid gap-2">
                    <label class="form-label">Frente<select class="form-select" name="worksite_uuid" required><option value="">Seleccione</option><?php foreach ($worksites as $worksite): ?><option value="<?= e((string) $worksite['uuid']) ?>" <?= ((string) ($selectedWorksiteUuid ?? '') === (string) $worksite['uuid']) ? 'selected' : '' ?>><?= e($worksiteOptionLabel($worksite)) ?></option><?php endforeach; ?></select></label>
                    <label class="form-label">Tipo<select class="form-select" name="job_type" required><?php foreach ($labels['jobTypes'] as $value => $label): ?><option value="<?= e($value) ?>"><?= e($label) ?></option><?php endforeach; ?></select></label>
                    <label class="form-label">Estado<select class="form-select" name="status" required><?php foreach ($labels['jobStatuses'] as $value => $label): ?><option value="<?= e($value) ?>"><?= e($label) ?></option><?php endforeach; ?></select></label>
                    <label class="form-label">Descripción<textarea class="form-control" name="description" rows="3" required></textarea></label>
                    <label class="form-label">Resultado<textarea class="form-control" name="outcome" rows="2"></textarea></label>
                    <button class="btn btn-primary">Registrar trabajo</button>
                </div>
            </form>
        </div>
        <div class="col-12 col-xl-6">
            <form class="card h-100" method="post" action="/emergency/rescuer/extractions">
                <?= $csrfField ?>
                <div class="card-header"><h2 class="h5 mb-0">Registrar extracción</h2></div>
                <div class="card-body d-grid gap-2">
                    <label class="form-label">Frente<select class="form-select" name="worksite_uuid" required><option value="">Seleccione</option><?php foreach ($worksites as $worksite): ?><option value="<?= e((string) $worksite['uuid']) ?>" <?= ((string) ($selectedWorksiteUuid ?? '') === (string) $worksite['uuid']) ? 'selected' : '' ?>><?= e($worksiteOptionLabel($worksite)) ?></option><?php endforeach; ?></select></label>
                    <label class="form-label">Tipo<select class="form-select" name="extraction_type" required><?php foreach ($labels['extractionTypes'] as $value => $label): ?><option value="<?= e($value) ?>"><?= e($label) ?></option><?php endforeach; ?></select></label>
                    <label class="form-label">Referencia persona<input class="form-control" name="person_reference" maxlength="160"></label>
                    <label class="form-label">Condición / destino<input class="form-control" name="victim_condition" maxlength="180"></label>
                    <label class="form-label">Traslado<input class="form-control" name="destination" maxlength="180"></label>
                    <label class="form-label">Hora<input class="form-control" name="extracted_at" type="datetime-local"></label>
                    <label class="form-label">Notas<textarea class="form-control" name="notes" rows="2"></textarea></label>
                    <button class="btn btn-primary">Registrar extracción</button>
                </div>
            </form>
        </div>
    </section>

    <section class="row g-3">
        <div class="col-12 col-xl-6">
            <article class="card h-100"><div class="card-header"><h2 class="h5 mb-0">Trabajos registrados</h2></div><div class="card-body">
                <?php if (($activity['jobs'] ?? []) === []): ?><p class="text-muted mb-0">Sin trabajos registrados.</p><?php else: ?><ol class="list-group list-group-numbered"><?php foreach ($activity['jobs'] as $job): ?><li class="list-group-item"><strong><?= e((string) $job['worksite_code']) ?></strong> · <?= e($jobTypeLabel((string) $job['job_type'])) ?> <span class="badge text-bg-<?= e($badge((string) $job['status'])) ?>"><?= e($jobStatusLabel((string) $job['status'])) ?></span><p class="mb-1"><?= e((string) $job['description']) ?></p><p class="text-muted small mb-0"><?= e((string) ($job['outcome'] ?? '')) ?></p></li><?php endforeach; ?></ol><?php endif; ?>
            </div></article>
        </div>
        <div class="col-12 col-xl-6">
            <article class="card h-100"><div class="card-header"><h2 class="h5 mb-0">Extracciones registradas</h2></div><div class="card-body">
                <?php if (($activity['extractions'] ?? []) === []): ?><p class="text-muted mb-0">Sin extracciones registradas.</p><?php else: ?><ol class="list-group list-group-numbered"><?php foreach ($activity['extractions'] as $extraction): ?><li class="list-group-item"><strong><?= e((string) $extraction['worksite_code']) ?></strong> · <?= e($extractionTypeLabel((string) $extraction['extraction_type'])) ?><p class="mb-1"><?= e((string) ($extraction['person_reference'] ?? '')) ?> <?= e((string) ($extraction['victim_condition'] ?? '')) ?></p><p class="text-muted small mb-0"><?= e((string) ($extraction['destination'] ?? '')) ?> <?= e((string) ($extraction['notes'] ?? '')) ?></p></li><?php endforeach; ?></ol><?php endif; ?>
            </div></article>
        </div>
    </section>
</main>
