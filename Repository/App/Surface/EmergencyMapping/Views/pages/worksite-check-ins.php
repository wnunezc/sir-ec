<?php
$statusLabel = static fn ($v) => $labels['assignmentStatuses'][$v] ?? $v;
$badge = static fn ($v) => \App\Surface\EmergencyMapping\Services\EmergencyLabels::badge((string) $v);
$currentWorksitePage = 'check-ins';
require __DIR__ . '/../partials/worksite-option-label.php';
?>
<main class="sir-ec d-grid gap-3" data-sir-ec-page="worksite-check-ins">
    <div>
        <p class="text-uppercase text-muted small fw-semibold mb-1">Área Operativa</p>
        <h1 class="h3 mb-0">Check-in / Check-out</h1>
        <p class="text-muted mb-0">Registra entrada y salida de grupos operativos por estructura. El responsable del grupo ejecuta el movimiento.</p>
    </div>

    <section class="row g-3">
        <div class="col-12 col-xl-4">
            <form class="card h-100" method="post" action="/emergency/rescuer/check-ins">
                <?= $csrfField ?>
                <div class="card-header"><h2 class="h5 mb-0">Registrar entrada</h2></div>
                <div class="card-body d-grid gap-2">
                    <label class="form-label">Frente
                        <select class="form-select" name="worksite_uuid" required>
                            <option value="">Seleccione</option>
                            <?php foreach ($worksites as $worksite): ?><option value="<?= e((string) $worksite['uuid']) ?>" <?= ((string) ($selectedWorksiteUuid ?? '') === (string) $worksite['uuid']) ? 'selected' : '' ?>><?= e($worksiteOptionLabel($worksite)) ?></option><?php endforeach; ?>
                        </select>
                    </label>
                    <label class="form-label">Grupo operativo
                        <select class="form-select" name="operational_group_id">
                            <option value="">Seleccione grupo</option>
                            <?php foreach (($groups ?? []) as $group): ?><option value="<?= e((string) $group['id']) ?>"><?= e((string) $group['code']) ?> · <?= e((string) $group['name']) ?> · <?= e((string) $group['leader_name']) ?></option><?php endforeach; ?>
                        </select>
                    </label>
                    <label class="form-label">Persona o equipo manual<input class="form-control" name="team_name" maxlength="160" placeholder="Solo si no existe grupo operativo"></label>
                    <label class="form-label">Función<input class="form-control" name="role_name" maxlength="120"></label>
                    <label class="form-label">Notas<textarea class="form-control" name="notes" rows="3"></textarea></label>
                    <button class="btn btn-primary">Registrar check-in</button>
                </div>
            </form>
        </div>
        <div class="col-12 col-xl-8">
            <form class="card card-body mb-3" method="get" action="/emergency/rescuer/check-ins">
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
                        <label class="form-label w-100">Estado
                            <select class="form-select" name="status">
                                <option value="">Todos</option>
                                <?php foreach ($labels['assignmentStatuses'] as $value => $label): ?>
                                    <option value="<?= e($value) ?>" <?= (($filters['status'] ?? '') === $value) ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    </div>
                    <div class="col-12 col-md-2"><button class="btn btn-outline-primary w-100">Filtrar</button></div>
                </div>
            </form>
            <section class="card">
                <div class="card-header"><h2 class="h5 mb-0">Asignaciones</h2></div>
                <div class="card-body p-0">
                    <?php if ($assignments === []): ?><p class="p-3 text-muted mb-0">Sin check-ins registrados.</p><?php else: ?>
                        <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Frente</th><th>Grupo / equipo</th><th>Responsable</th><th>Estado</th><th>Entrada</th><th></th></tr></thead><tbody>
                        <?php foreach ($assignments as $assignment): ?><tr>
                            <td><a href="/emergency/worksites/<?= e((string) $assignment['worksite_uuid']) ?>/scan"><?= e((string) $assignment['worksite_code']) ?></a><br><span class="small text-muted"><?= e((string) $assignment['event_name']) ?></span></td>
                            <td><?php if (!empty($assignment['group_name'])): ?><strong><?= e((string) $assignment['group_code']) ?></strong> · <?= e((string) $assignment['group_name']) ?><?php else: ?><?= e((string) $assignment['team_name']) ?><?php endif; ?><br><span class="small text-muted"><?= e((string) ($assignment['role_name'] ?? '')) ?></span></td>
                            <td><?= e((string) ($assignment['leader_name'] ?? $assignment['assignee_name'] ?? '')) ?><br><span class="small text-muted"><?= e((string) ($assignment['leader_phone'] ?? '')) ?></span></td>
                            <td><span class="badge text-bg-<?= e($badge((string) $assignment['status'])) ?>"><?= e($statusLabel((string) $assignment['status'])) ?></span></td>
                            <td class="small"><?= e((string) $assignment['checked_in_at']) ?></td>
                            <td><?php if ((string) $assignment['status'] === 'check_in'): ?><form method="post" action="/emergency/worksites/<?= e((string) $assignment['worksite_uuid']) ?>/check-out"><?= $csrfField ?><input type="hidden" name="assignment_id" value="<?= e((string) $assignment['id']) ?>"><button class="btn btn-sm btn-outline-secondary">Check-out</button></form><?php endif; ?></td>
                        </tr><?php endforeach; ?>
                        </tbody></table></div>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </section>
</main>
