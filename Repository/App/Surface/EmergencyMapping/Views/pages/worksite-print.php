<?php
$statusLabel = static fn ($v) => $labels['worksiteStatuses'][$v] ?? ($labels['jobStatuses'][$v] ?? $v);
$priorityLabel = static fn ($v) => $labels['worksitePriorities'][$v] ?? $v;
$jobTypeLabel = static fn ($v) => $labels['jobTypes'][$v] ?? $v;
$extractionTypeLabel = static fn ($v) => $labels['extractionTypes'][$v] ?? $v;
?>
<main class="sir-ec sir-ec-print d-grid gap-3" data-sir-ec-page="worksite-print">
    <div class="d-print-none d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h1 class="h3 mb-0">Ficha operativa</h1>
        <div class="d-flex flex-wrap gap-2">
            <button class="btn btn-primary" type="button" data-sir-ec-print>Imprimir</button>
        </div>
    </div>

    <section class="card sir-ec-print-card">
        <div class="card-body">
            <div class="row g-3 align-items-start">
                <div class="col-12 col-md-8">
                    <p class="text-uppercase text-muted small mb-1">Ficha visible de estructura</p>
                    <h2 class="display-6 fw-bold mb-2"><?= e((string) $worksite['code']) ?></h2>
                    <div class="row g-2">
                        <div class="col-6"><strong>Estado</strong><br><?= e($statusLabel((string) $worksite['status'])) ?></div>
                        <div class="col-6"><strong>Prioridad</strong><br><?= e($priorityLabel((string) $worksite['priority'])) ?></div>
                        <div class="col-12"><strong>Evento</strong><br><?= e((string) $worksite['event_name']) ?></div>
                        <div class="col-12"><strong>Ubicación</strong><br><?= e((string) $worksite['latitude']) ?>, <?= e((string) $worksite['longitude']) ?></div>
                        <div class="col-12"><strong>Referencia</strong><br><?= e((string) ($worksite['reference_text'] ?? $worksite['address_text'] ?? '')) ?></div>
                        <div class="col-12"><strong>Marcaje visible</strong><br><?= e((string) ($worksite['marking_code'] ?? $worksite['code'])) ?></div>
                    </div>
                </div>
                <div class="col-12 col-md-4 text-center">
                    <img class="sir-ec-qr sir-ec-qr-large mx-auto" src="<?= e((string) $qrUrl) ?>" alt="Código QR del frente">
                    <p class="small text-break mt-2 mb-0"><?= e((string) $publicTraceUrl) ?></p>
                </div>
            </div>
        </div>
    </section>

    <section class="row g-3">
        <div class="col-12 col-lg-4">
            <article class="card h-100"><div class="card-header"><h3 class="h5 mb-0">Equipos</h3></div><div class="card-body">
                <?php if ($assignments === []): ?><p class="text-muted mb-0">Sin check-ins.</p><?php else: ?><ul class="list-group list-group-flush"><?php foreach ($assignments as $assignment): ?><li class="list-group-item px-0"><strong><?= e((string) $assignment['team_name']) ?></strong><br><span class="small"><?= e($statusLabel((string) $assignment['status'])) ?> · <?= e((string) $assignment['checked_in_at']) ?></span></li><?php endforeach; ?></ul><?php endif; ?>
            </div></article>
        </div>
        <div class="col-12 col-lg-4">
            <article class="card h-100"><div class="card-header"><h3 class="h5 mb-0">Trabajos</h3></div><div class="card-body">
                <?php if ($jobs === []): ?><p class="text-muted mb-0">Sin trabajos.</p><?php else: ?><ul class="list-group list-group-flush"><?php foreach ($jobs as $job): ?><li class="list-group-item px-0"><strong><?= e($jobTypeLabel((string) $job['job_type'])) ?></strong><br><span class="small"><?= e($statusLabel((string) $job['status'])) ?></span><p class="mb-0 small"><?= e((string) $job['description']) ?></p></li><?php endforeach; ?></ul><?php endif; ?>
            </div></article>
        </div>
        <div class="col-12 col-lg-4">
            <article class="card h-100"><div class="card-header"><h3 class="h5 mb-0">Extracciones</h3></div><div class="card-body">
                <?php if ($extractions === []): ?><p class="text-muted mb-0">Sin extracciones.</p><?php else: ?><ul class="list-group list-group-flush"><?php foreach ($extractions as $extraction): ?><li class="list-group-item px-0"><strong><?= e($extractionTypeLabel((string) $extraction['extraction_type'])) ?></strong><br><span class="small"><?= e((string) $extraction['extracted_at']) ?></span><p class="mb-0 small"><?= e((string) ($extraction['person_reference'] ?? '')) ?> <?= e((string) ($extraction['destination'] ?? '')) ?></p></li><?php endforeach; ?></ul><?php endif; ?>
            </div></article>
        </div>
    </section>
</main>
