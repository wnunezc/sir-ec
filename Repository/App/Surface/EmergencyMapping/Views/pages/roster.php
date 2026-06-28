<main class="sir-ec d-grid gap-3" data-sir-ec-page="roster">
    <div>
        <h1 class="h3 mb-0">Roster operativo SIR-EC</h1>
    </div>

    <section class="card">
        <div class="card-body p-0">
            <?php if ($users === []): ?>
                <div class="p-4 text-muted">No hay usuarios para mostrar.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Usuario</th><th>Tipo operativo</th><th>Identificación</th><th>Teléfono</th><th>Institución</th><th class="text-end">Acciones</th></tr></thead>
                        <tbody>
                        <?php foreach ($users as $user): ?>
                            <?php $type = (string) ($user['user_type'] ?? 'civil'); ?>
                            <tr>
                                <td><strong><?= e((string) ($user['name'] ?? 'Usuario')) ?></strong><br><span class="text-muted small"><?= e((string) ($user['email'] ?? '')) ?></span></td>
                                <td><span class="badge text-bg-<?= $type === 'im_roster' ? 'success' : ($type === 'rescatista' ? 'info' : 'secondary') ?>"><?= e($labels['userTypes'][$type] ?? $type) ?></span></td>
                                <td><?= e((string) ($user['identification'] ?? '')) ?></td>
                                <td><?= e((string) ($user['phone'] ?? '')) ?></td>
                                <td><?= e((string) ($user['institution'] ?? '')) ?></td>
                                <td class="text-end">
                                    <details class="sir-ec-details text-start">
                                        <summary class="btn btn-sm btn-outline-primary">Editar perfil</summary>
                                        <form class="card card-body mt-2 d-grid gap-2" method="post" action="/emergency/users/<?= e((string) $user['id']) ?>/update-emergency-profile">
                                            <?= $csrfField ?>
                                            <label class="form-label">Tipo<select class="form-select" name="user_type"><?php foreach ($labels['userTypes'] as $key => $label): ?><option value="<?= e($key) ?>" <?= $type === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
                                            <label class="form-label">Identificación<input class="form-control" name="identification" value="<?= e((string) ($user['identification'] ?? '')) ?>"></label>
                                            <label class="form-label">Teléfono<input class="form-control" name="phone" value="<?= e((string) ($user['phone'] ?? '')) ?>"></label>
                                            <label class="form-label">Institución<input class="form-control" name="institution" value="<?= e((string) ($user['institution'] ?? '')) ?>"></label>
                                            <label class="form-label">Cargo<input class="form-control" name="position_title" value="<?= e((string) ($user['position_title'] ?? '')) ?>"></label>
                                            <label class="form-label">Código acreditación<input class="form-control" name="accreditation_code" value="<?= e((string) ($user['accreditation_code'] ?? '')) ?>"></label>
                                            <button class="btn btn-primary btn-sm" type="submit">Guardar</button>
                                        </form>
                                    </details>
                                    <?php if ($type !== 'rescatista'): ?>
                                        <form class="d-inline" method="post" action="/emergency/users/<?= e((string) $user['id']) ?>/promote-rescuer" data-sir-ec-confirm="¿Promover este usuario a Rescatista?">
                                            <?= $csrfField ?>
                                            <button class="btn btn-sm btn-outline-info" type="submit">Promover Rescatista</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </section>
</main>
