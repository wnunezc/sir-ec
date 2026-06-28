<?php
$groupStatusLabel = static fn ($v) => $labels['groupStatuses'][$v] ?? $v;
$badge = static fn ($v) => \App\Surface\EmergencyMapping\Services\EmergencyLabels::badge((string) $v);
$currentWorksitePage = 'groups';
?>
<main class="sir-ec d-grid gap-3" data-sir-ec-page="worksite-groups">
    <div>
        <p class="text-uppercase text-muted small fw-semibold mb-1">Área Operativa</p>
        <h1 class="h3 mb-0">Grupos operativos</h1>
        <p class="text-muted mb-0">Registra cuadrillas por evento. El usuario que crea el grupo queda como responsable para check-in y check-out.</p>
    </div>

    <?php if (empty($operationalGroupsSchemaInstalled)): ?>
        <section class="alert alert-warning mb-0">El esquema de grupos operativos no está instalado. Ejecute la migración 20260627000200_add_emergency_operational_groups.</section>
    <?php endif; ?>

    <section class="row g-3">
        <div class="col-12 col-xl-4">
            <form class="card h-100" method="post" action="/emergency/rescuer/groups">
                <?= $csrfField ?>
                <div class="card-header"><h2 class="h5 mb-0">Crear grupo</h2></div>
                <div class="card-body d-grid gap-2">
                    <label class="form-label">Evento
                        <select class="form-select" name="event_uuid" required>
                            <option value="">Seleccione</option>
                            <?php foreach (($events ?? []) as $event): ?><option value="<?= e((string) $event['uuid']) ?>"><?= e((string) $event['name']) ?></option><?php endforeach; ?>
                        </select>
                    </label>
                    <label class="form-label">Nombre del grupo<input class="form-control" name="name" required maxlength="160" placeholder="USAR-1, Equipo Alfa, Rescate Norte"></label>
                    <label class="form-label">Código<input class="form-control" name="code" maxlength="40" placeholder="Opcional"></label>
                    <label class="form-label">Institución<input class="form-control" name="institution" maxlength="160"></label>
                    <label class="form-label">Responsable<input class="form-control" name="leader_name" required maxlength="160"></label>
                    <label class="form-label">Teléfono responsable<input class="form-control" name="leader_phone" maxlength="60"></label>
                    <label class="form-label">Especialidad / función<input class="form-control" name="specialty" maxlength="120" placeholder="Búsqueda, rescate, médico, logística"></label>
                    <label class="form-label">Notas<textarea class="form-control" name="notes" rows="3"></textarea></label>
                    <button class="btn btn-primary">Guardar grupo</button>
                </div>
            </form>
        </div>
        <div class="col-12 col-xl-8">
            <form class="card card-body mb-3" method="get" action="/emergency/rescuer/groups">
                <div class="row g-2 align-items-end">
                    <div class="col-12 col-md-5">
                        <label class="form-label w-100">Evento
                            <select class="form-select" name="event">
                                <option value="">Todos</option>
                                <?php foreach (($events ?? []) as $event): ?><option value="<?= e((string) $event['uuid']) ?>" <?= (($filters['event_uuid'] ?? '') === $event['uuid']) ? 'selected' : '' ?>><?= e((string) $event['name']) ?></option><?php endforeach; ?>
                            </select>
                        </label>
                    </div>
                    <div class="col-12 col-md-5">
                        <label class="form-label w-100">Estado
                            <select class="form-select" name="status">
                                <option value="">Todos</option>
                                <?php foreach ($labels['groupStatuses'] as $value => $label): ?><option value="<?= e($value) ?>" <?= (($filters['status'] ?? '') === $value) ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
                            </select>
                        </label>
                    </div>
                    <div class="col-12 col-md-2"><button class="btn btn-outline-primary w-100">Filtrar</button></div>
                </div>
            </form>

            <section class="card">
                <div class="card-header"><h2 class="h5 mb-0">Grupos registrados</h2></div>
                <div class="card-body p-0">
                    <?php if (($groups ?? []) === []): ?><p class="p-3 text-muted mb-0">Sin grupos operativos registrados.</p><?php else: ?>
                        <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Grupo</th><th>Evento</th><th>Responsable</th><th>Estado</th></tr></thead><tbody>
                        <?php foreach ($groups as $group): ?><tr>
                            <td><strong><?= e((string) $group['code']) ?></strong> · <?= e((string) $group['name']) ?><br><span class="small text-muted"><?= e((string) ($group['institution'] ?? '')) ?> <?= e((string) ($group['specialty'] ?? '')) ?></span></td>
                            <td><?= e((string) $group['event_name']) ?></td>
                            <td><?= e((string) $group['leader_name']) ?><br><span class="small text-muted"><?= e((string) ($group['leader_phone'] ?? '')) ?></span></td>
                            <td><span class="badge text-bg-<?= e($badge((string) $group['status'])) ?>"><?= e($groupStatusLabel((string) $group['status'])) ?></span></td>
                        </tr><?php endforeach; ?>
                        </tbody></table></div>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </section>
</main>
