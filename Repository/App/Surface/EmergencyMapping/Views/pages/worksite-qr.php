<?php
$priorityLabel = static fn ($v) => $labels['worksitePriorities'][$v] ?? $v;
$badge = static fn ($v) => \App\Surface\EmergencyMapping\Services\EmergencyLabels::badge((string) $v);
$currentWorksitePage = 'qr';
?>
<main class="sir-ec d-grid gap-3" data-sir-ec-page="worksite-qr">
    <div>
        <p class="text-uppercase text-muted small fw-semibold mb-1">Área Operativa</p>
        <h1 class="h3 mb-0">Fichas QR</h1>
        <p class="text-muted mb-0">Fichas visibles para impresión, escaneo y trazabilidad del frente.</p>
    </div>

    <form class="card card-body" method="get" action="/emergency/rescuer/qr">
        <?php require __DIR__ . '/../partials/worksite-filters.php'; ?>
    </form>

    <?php if ($worksites === []): ?>
        <section class="card"><div class="card-body"><p class="text-muted mb-0">No hay fichas QR para los filtros seleccionados.</p></div></section>
    <?php else: ?>
        <section class="sir-ec-qr-grid">
            <?php foreach ($worksites as $worksite): ?>
                <?php $uuid = (string) $worksite['uuid']; ?>
                <article class="card h-100">
                    <div class="card-body d-grid gap-2 text-center">
                        <p class="text-uppercase text-muted small fw-semibold mb-0"><?= e((string) $worksite['event_name']) ?></p>
                        <h2 class="h5 mb-0"><?= e((string) $worksite['code']) ?></h2>
                        <img class="sir-ec-qr mx-auto" src="/emergency/worksites/<?= e($uuid) ?>/qr" alt="Código QR del frente <?= e((string) $worksite['code']) ?>">
                        <span class="badge text-bg-<?= e($badge((string) $worksite['priority'])) ?> mx-auto"><?= e($priorityLabel((string) $worksite['priority'])) ?></span>
                        <p class="small text-muted mb-0 text-break"><?= e((string) $worksite['latitude']) ?>, <?= e((string) $worksite['longitude']) ?></p>
                        <div class="d-flex flex-wrap justify-content-center gap-2">
                            <a class="btn btn-sm btn-primary" href="/emergency/worksites/<?= e($uuid) ?>/scan">Operar</a>
                            <a class="btn btn-sm btn-outline-primary" href="/emergency/worksites/<?= e($uuid) ?>/print">Imprimir</a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
</main>
