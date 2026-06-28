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
                <?php foreach ($labels['worksiteStatuses'] as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= (($filters['status'] ?? '') === $value) ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
    </div>
    <div class="col-12 col-md-2"><button class="btn btn-outline-primary w-100">Filtrar</button></div>
</div>
