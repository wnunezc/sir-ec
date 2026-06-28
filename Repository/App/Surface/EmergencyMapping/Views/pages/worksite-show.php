<?php
$statusLabel = static fn ($v) => $labels['worksiteStatuses'][$v] ?? ($labels['jobStatuses'][$v] ?? ($labels['assignmentStatuses'][$v] ?? $v));
$priorityLabel = static fn ($v) => $labels['worksitePriorities'][$v] ?? $v;
$jobTypeLabel = static fn ($v) => $labels['jobTypes'][$v] ?? $v;
$extractionTypeLabel = static fn ($v) => $labels['extractionTypes'][$v] ?? $v;
$conditionLabel = static fn ($v) => $labels['conditions'][$v] ?? $v;
$badge = static fn ($v) => \App\Surface\EmergencyMapping\Services\EmergencyLabels::badge((string) $v);
?>
<main class="sir-ec d-grid gap-3" data-sir-ec-page="worksite-show">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h1 class="h3 mb-0">Frente <?= e((string) $worksite['code']) ?></h1>
            <p class="text-muted mb-0"><?= e((string) $worksite['event_name']) ?> · <?= e((string) $worksite['latitude']) ?>, <?= e((string) $worksite['longitude']) ?></p>
        </div>
        <a class="btn btn-primary" href="/emergency/worksites/<?= e((string) $worksite['uuid']) ?>/scan">Operar estructura</a>
    </div>

    <section class="row g-3">
        <div class="col-12 col-xl-8">
            <article class="card h-100">
                <div class="card-header d-flex flex-wrap justify-content-between gap-2 align-items-center">
                    <h2 class="h5 mb-0">Estado operativo</h2>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="badge text-bg-<?= e($badge((string) $worksite['priority'])) ?>"><?= e($priorityLabel((string) $worksite['priority'])) ?></span>
                        <span class="badge text-bg-<?= e($badge((string) $worksite['status'])) ?>"><?= e($statusLabel((string) $worksite['status'])) ?></span>
                    </div>
                </div>
                <div class="card-body row g-3">
                    <div class="col-12 col-md-6"><strong>Marcaje visible:</strong><br><?= e((string) ($worksite['marking_code'] ?? '')) ?></div>
                    <div class="col-12 col-md-6"><strong>Condición validada:</strong><br><?= e($conditionLabel((string) $worksite['structure_condition'])) ?></div>
                    <div class="col-12"><strong>Referencia:</strong><br><?= e((string) ($worksite['reference_text'] ?? $worksite['address_text'] ?? '')) ?></div>
                    <div class="col-12"><strong>Notas del frente:</strong><br><?= nl2br(e((string) ($worksite['notes'] ?? ''))) ?></div>
                </div>
            </article>
        </div>
        <div class="col-12 col-xl-4">
            <article class="card h-100">
                <div class="card-header"><h2 class="h5 mb-0">Código de trazabilidad</h2></div>
                <div class="card-body d-grid gap-2 text-center">
                    <img class="sir-ec-qr mx-auto" src="<?= e((string) $qrUrl) ?>" alt="Código QR del frente">
                    <code class="small text-break"><?= e((string) $publicTraceUrl) ?></code>
                </div>
            </article>
        </div>
    </section>

    <section class="row g-3">
        <div class="col-12 col-xl-6">
            <article class="card h-100">
                <div class="card-header"><h2 class="h5 mb-0">Check-ins</h2></div>
                <div class="card-body p-0">
                    <?php if ($assignments === []): ?><p class="p-3 text-muted mb-0">Sin personal o equipos registrados.</p><?php else: ?>
                        <div class="table-responsive"><table class="table table-sm align-middle mb-0"><thead><tr><th>Grupo / equipo</th><th>Responsable</th><th>Estado</th><th>Entrada</th></tr></thead><tbody>
                        <?php foreach ($assignments as $assignment): ?><tr>
                            <td><?php if (!empty($assignment['group_name'])): ?><strong><?= e((string) $assignment['group_code']) ?></strong> · <?= e((string) $assignment['group_name']) ?><?php else: ?><?= e((string) $assignment['team_name']) ?><?php endif; ?><br><span class="text-muted small"><?= e((string) ($assignment['role_name'] ?? '')) ?></span></td>
                            <td><?= e((string) ($assignment['leader_name'] ?? $assignment['assignee_name'] ?? '')) ?><br><span class="text-muted small"><?= e((string) ($assignment['leader_phone'] ?? '')) ?></span></td>
                            <td><span class="badge text-bg-<?= e($badge((string) $assignment['status'])) ?>"><?= e($statusLabel((string) $assignment['status'])) ?></span></td>
                            <td class="small"><?= e((string) $assignment['checked_in_at']) ?></td>
                        </tr><?php endforeach; ?>
                        </tbody></table></div>
                    <?php endif; ?>
                </div>
            </article>
        </div>
        <div class="col-12 col-xl-6">
            <article class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center gap-2"><h2 class="h5 mb-0">Cambiar estado</h2></div>
                <div class="card-body">
                    <form class="d-flex flex-wrap gap-2" method="post" action="/emergency/worksites/<?= e((string) $worksite['uuid']) ?>/status">
                        <?= $csrfField ?>
                        <select class="form-select sir-ec-status-select" name="status"><?php foreach ($labels['worksiteStatuses'] as $value => $label): ?><option value="<?= e($value) ?>" <?= ((string) $worksite['status'] === $value) ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select>
                        <button class="btn btn-outline-primary">Actualizar</button>
                    </form>
                </div>
            </article>
        </div>
    </section>

    <section class="row g-3">
        <div class="col-12 col-xl-6">
            <article class="card h-100"><div class="card-header"><h2 class="h5 mb-0">Trabajos registrados</h2></div><div class="card-body">
                <?php if ($jobs === []): ?><p class="text-muted mb-0">Sin trabajos registrados.</p><?php else: ?><ol class="list-group list-group-numbered"><?php foreach ($jobs as $job): ?><li class="list-group-item"><strong><?= e($jobTypeLabel((string) $job['job_type'])) ?></strong> · <span class="badge text-bg-<?= e($badge((string) $job['status'])) ?>"><?= e($statusLabel((string) $job['status'])) ?></span><p class="mb-1"><?= e((string) $job['description']) ?></p><p class="text-muted small mb-0"><?= e((string) ($job['outcome'] ?? '')) ?></p></li><?php endforeach; ?></ol><?php endif; ?>
            </div></article>
        </div>
        <div class="col-12 col-xl-6">
            <article class="card h-100"><div class="card-header"><h2 class="h5 mb-0">Extracciones</h2></div><div class="card-body">
                <?php if ($extractions === []): ?><p class="text-muted mb-0">Sin extracciones registradas.</p><?php else: ?><ol class="list-group list-group-numbered"><?php foreach ($extractions as $extraction): ?><li class="list-group-item"><strong><?= e($extractionTypeLabel((string) $extraction['extraction_type'])) ?></strong> · <?= e((string) $extraction['extracted_at']) ?><p class="mb-1"><?= e((string) ($extraction['person_reference'] ?? '')) ?> <?= e((string) ($extraction['victim_condition'] ?? '')) ?></p><p class="text-muted small mb-0"><?= e((string) ($extraction['destination'] ?? '')) ?> <?= e((string) ($extraction['notes'] ?? '')) ?></p></li><?php endforeach; ?></ol><?php endif; ?>
            </div></article>
        </div>
    </section>
</main>
