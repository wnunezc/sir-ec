<?php
$label = static fn (array $set, string $value): string => $set[$value] ?? $value;
$badge = static fn (string $status): string => match ($status) {
    'activo' => 'success',
    'cerrado', 'archivado' => 'dark',
    default => 'secondary',
};
?>
<main class="sir-ec d-grid gap-3" data-sir-ec-page="events">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h1 class="h3 mb-0">Eventos de emergencia</h1>
        <a class="btn btn-primary" href="/emergency/events/create">Crear evento</a>
    </div>

    <?php if (!$installed): ?>
        <div class="alert alert-warning">Ejecuta <code>php public/cli.php migrate</code> antes de gestionar eventos.</div>
    <?php endif; ?>

    <section class="card">
        <div class="card-body p-0">
            <?php if ($events === []): ?>
                <div class="p-4 text-muted">No hay eventos creados.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Evento</th><th>Tipo</th><th>Estado</th><th>Ubicación</th><th>Inicio</th><th class="text-end">Acciones</th></tr></thead>
                        <tbody>
                        <?php foreach ($events as $event): ?>
                            <tr>
                                <td><strong><?= e((string) $event['name']) ?></strong><br><span class="text-muted small"><?= e((string) $event['uuid']) ?></span></td>
                                <td><?= e($label($labels['types'], (string) $event['emergency_type'])) ?></td>
                                <td><span class="badge text-bg-<?= e($badge((string) $event['status'])) ?>"><?= e($label($labels['eventStatuses'], (string) $event['status'])) ?></span></td>
                                <td><?= e(trim((string) ($event['province'] ?? '') . ' ' . (string) ($event['district'] ?? ''))) ?></td>
                                <td><?= e((string) ($event['started_at'] ?? '')) ?></td>
                                <td class="text-end">
                                    <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                        <a class="btn btn-sm btn-outline-primary" href="/emergency/events/<?= e((string) $event['uuid']) ?>/edit">Editar</a>
                                        <?php foreach ([['activo','Activar','success'],['cerrado','Cerrar','dark'],['archivado','Archivar','secondary']] as [$status,$text,$class]): ?>
                                            <?php if (($event['status'] ?? '') !== $status): ?>
                                                <form method="post" action="/emergency/events/<?= e((string) $event['uuid']) ?>/<?= e($status === 'activo' ? 'activate' : ($status === 'cerrado' ? 'close' : 'archive')) ?>" data-sir-ec-confirm="¿Confirmar cambio de estado del evento?">
                                                    <?= $csrfField ?>
                                                    <button class="btn btn-sm btn-outline-<?= e($class) ?>" type="submit"><?= e($text) ?></button>
                                                </form>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </div>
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
