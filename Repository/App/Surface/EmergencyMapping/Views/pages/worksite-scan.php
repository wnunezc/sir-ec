<?php
$statusLabel = static fn ($v) => $labels['worksiteStatuses'][$v] ?? ($labels['assignmentStatuses'][$v] ?? ($labels['jobStatuses'][$v] ?? $v));
$priorityLabel = static fn ($v) => $labels['worksitePriorities'][$v] ?? $v;
$conditionLabel = static fn ($v) => $labels['conditions'][$v] ?? $v;
$jobTypeLabel = static fn ($v) => $labels['jobTypes'][$v] ?? $v;
$extractionTypeLabel = static fn ($v) => $labels['extractionTypes'][$v] ?? $v;
$badge = static fn ($v) => \App\Surface\EmergencyMapping\Services\EmergencyLabels::badge((string) $v);
$activeCount = count($activeAssignments ?? []);
?>
<main class="sir-ec d-grid gap-3" data-sir-ec-page="worksite-scan">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <p class="text-uppercase text-muted small fw-semibold mb-1">Dashboard QR de estructura</p>
            <h1 class="h3 mb-0">Frente <?= e((string) $worksite['code']) ?></h1>
            <p class="text-muted mb-0"><?= e((string) ($worksite['address_text'] ?? $worksite['reference_text'] ?? '')) ?></p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-secondary" href="/emergency/reports/<?= e((string) $worksite['report_uuid']) ?>">Registro</a>
            <a class="btn btn-outline-primary" href="/emergency/worksites/<?= e((string) $worksite['uuid']) ?>/print">Imprimir ficha</a>
        </div>
    </div>

    <section class="row g-3">
        <div class="col-6 col-xl-3"><article class="card h-100"><div class="card-body"><div class="text-muted small">Estado</div><span class="badge text-bg-<?= e($badge((string) $worksite['status'])) ?>"><?= e($statusLabel((string) $worksite['status'])) ?></span></div></article></div>
        <div class="col-6 col-xl-3"><article class="card h-100"><div class="card-body"><div class="text-muted small">Prioridad</div><span class="badge text-bg-<?= e($badge((string) $worksite['priority'])) ?>"><?= e($priorityLabel((string) $worksite['priority'])) ?></span></div></article></div>
        <div class="col-6 col-xl-3"><article class="card h-100"><div class="card-body"><div class="text-muted small">Equipos dentro</div><strong class="h4 mb-0"><?= e((string) $activeCount) ?></strong></div></article></div>
        <div class="col-6 col-xl-3"><article class="card h-100"><div class="card-body"><div class="text-muted small">Condición</div><strong><?= e($conditionLabel((string) $worksite['structure_condition'])) ?></strong></div></article></div>
    </section>

    <section class="row g-3">
        <div class="col-12 col-xl-4">
            <form class="card h-100" method="post" action="/emergency/worksites/<?= e((string) $worksite['uuid']) ?>/check-in">
                <?= $csrfField ?>
                <div class="card-header"><h2 class="h5 mb-0">Check-in rápido</h2></div>
                <div class="card-body d-grid gap-2">
                    <label class="form-label">Grupo operativo<select class="form-select" name="operational_group_id"><option value="">Seleccione grupo</option><?php foreach (($groups ?? []) as $group): ?><option value="<?= e((string) $group['id']) ?>"><?= e((string) $group['code']) ?> · <?= e((string) $group['name']) ?> · <?= e((string) $group['leader_name']) ?></option><?php endforeach; ?></select></label>
                    <label class="form-label">Persona o equipo manual<input class="form-control" name="team_name" maxlength="160" placeholder="Solo si no existe grupo operativo"></label>
                    <label class="form-label">Función<input class="form-control" name="role_name" maxlength="120"></label>
                    <label class="form-label">Notas<textarea class="form-control" name="notes" rows="2"></textarea></label>
                    <button class="btn btn-primary">Registrar check-in</button>
                </div>
            </form>
        </div>
        <div class="col-12 col-xl-5">
            <article class="card h-100">
                <div class="card-header"><h2 class="h5 mb-0">Equipos activos dentro de la estructura</h2></div>
                <div class="card-body p-0">
                    <?php if (($activeAssignments ?? []) === []): ?><p class="p-3 text-muted mb-0">No hay grupos con check-in activo.</p><?php else: ?>
                        <div class="table-responsive"><table class="table table-sm align-middle mb-0"><thead><tr><th>Grupo</th><th>Responsable</th><th>Entrada</th><th></th></tr></thead><tbody>
                        <?php foreach ($activeAssignments as $assignment): ?><tr>
                            <td><?php if (!empty($assignment['group_name'])): ?><strong><?= e((string) $assignment['group_code']) ?></strong> · <?= e((string) $assignment['group_name']) ?><?php else: ?><?= e((string) $assignment['team_name']) ?><?php endif; ?><br><span class="small text-muted"><?= e((string) ($assignment['role_name'] ?? '')) ?></span></td>
                            <td><?= e((string) ($assignment['leader_name'] ?? $assignment['assignee_name'] ?? '')) ?><br><span class="small text-muted"><?= e((string) ($assignment['leader_phone'] ?? '')) ?></span></td>
                            <td class="small"><?= e((string) $assignment['checked_in_at']) ?></td>
                            <td><form method="post" action="/emergency/worksites/<?= e((string) $worksite['uuid']) ?>/check-out"><?= $csrfField ?><input type="hidden" name="assignment_id" value="<?= e((string) $assignment['id']) ?>"><button class="btn btn-sm btn-outline-secondary">Check-out</button></form></td>
                        </tr><?php endforeach; ?>
                        </tbody></table></div>
                    <?php endif; ?>
                </div>
            </article>
        </div>
        <div class="col-12 col-xl-3">
            <article class="card h-100">
                <div class="card-header"><h2 class="h5 mb-0">QR de trazabilidad</h2></div>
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
                <div class="card-header"><h2 class="h5 mb-0">Historial de check-in / check-out</h2></div>
                <div class="card-body">
                    <?php if (($assignments ?? []) === []): ?><p class="text-muted mb-0">Sin movimientos registrados.</p><?php else: ?><ol class="list-group list-group-numbered"><?php foreach ($assignments as $assignment): ?><li class="list-group-item"><strong><?= e((string) ($assignment['group_name'] ?: $assignment['team_name'])) ?></strong> <span class="badge text-bg-<?= e($badge((string) $assignment['status'])) ?>"><?= e($statusLabel((string) $assignment['status'])) ?></span><p class="small text-muted mb-0"><?= e((string) $assignment['checked_in_at']) ?><?= !empty($assignment['checked_out_at']) ? ' / ' . e((string) $assignment['checked_out_at']) : '' ?></p></li><?php endforeach; ?></ol><?php endif; ?>
                </div>
            </article>
        </div>
        <div class="col-12 col-xl-6">
            <article class="card h-100">
                <div class="card-header"><h2 class="h5 mb-0">Trabajos y extracciones</h2></div>
                <div class="card-body d-grid gap-3">
                    <div>
                        <h3 class="h6">Trabajos</h3>
                        <?php if (($jobs ?? []) === []): ?><p class="text-muted mb-0">Sin trabajos registrados.</p><?php else: ?><ol class="list-group list-group-numbered"><?php foreach ($jobs as $job): ?><li class="list-group-item"><strong><?= e($jobTypeLabel((string) $job['job_type'])) ?></strong> · <span class="badge text-bg-<?= e($badge((string) $job['status'])) ?>"><?= e($statusLabel((string) $job['status'])) ?></span><p class="mb-0 small"><?= e((string) $job['description']) ?></p></li><?php endforeach; ?></ol><?php endif; ?>
                    </div>
                    <div>
                        <h3 class="h6">Extracciones</h3>
                        <?php if (($extractions ?? []) === []): ?><p class="text-muted mb-0">Sin extracciones registradas.</p><?php else: ?><ol class="list-group list-group-numbered"><?php foreach ($extractions as $extraction): ?><li class="list-group-item"><strong><?= e($extractionTypeLabel((string) $extraction['extraction_type'])) ?></strong> · <?= e((string) $extraction['extracted_at']) ?><p class="mb-0 small"><?= e((string) ($extraction['person_reference'] ?? '')) ?> <?= e((string) ($extraction['destination'] ?? '')) ?></p></li><?php endforeach; ?></ol><?php endif; ?>
                    </div>
                </div>
            </article>
        </div>
    </section>
</main>
