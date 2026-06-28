<?php
$conditionLabel = static fn ($v) => $labels['conditions'][$v] ?? $v;
$statusLabel = static fn ($v) => $labels['reportStatuses'][$v] ?? ($labels['eventStatuses'][$v] ?? $v);
$badge = static fn ($v) => match ((string) $v) {
    'activo', 'validado_oficial' => 'success',
    'validado_campo' => 'info',
    'pendiente', 'borrador' => 'secondary',
    'requiere_revision', 'dano_visible' => 'warning',
    'rechazado', 'estructura_colapsada' => 'danger',
    'cerrado', 'archivado' => 'dark',
    default => 'secondary',
};
?>

<main class="sir-ec sir-ec-mobile d-grid gap-3" data-sir-ec-page="mobile-report">
    <?php if (!$installed): ?>
        <div class="alert alert-warning">Ejecuta la migración SIR-EC antes de registrar estructuras.</div>
    <?php endif; ?>
    <div class="alert alert-info" data-sir-ec-connectivity>Verificando conexión...</div>
    <div class="alert alert-warning mb-0">Registre únicamente información confirmada. No publique rumores ni datos personales de víctimas.</div>

    <form method="post" action="/emergency/mobile/report" class="d-grid gap-3 needs-validation" novalidate data-sir-ec-report-form>
        <?= $csrfField ?>
        <section class="card">
            <div class="card-header"><h2 class="h5 mb-0">1. Evento activo</h2></div>
            <div class="card-body">
                <label class="form-label" for="emergency_event_id">Emergencia</label>
                <select class="form-select form-select-lg" id="emergency_event_id" name="emergency_event_id" required>
                    <option value="">Seleccione un evento activo</option>
                    <?php foreach ($events as $event): ?>
                        <option value="<?= e((string) $event['id']) ?>" data-sir-ec-event-lat="<?= e((string) ($event['operational_latitude'] ?? '')) ?>" data-sir-ec-event-lng="<?= e((string) ($event['operational_longitude'] ?? '')) ?>" data-sir-ec-event-zoom="<?= e((string) ($event['operational_zoom'] ?? '')) ?>" data-sir-ec-event-address="<?= e((string) ($event['operational_address'] ?? '')) ?>"><?= e((string) $event['name']) ?> — <?= e($labels['types'][$event['emergency_type']] ?? $event['emergency_type']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if ($events === []): ?><div class="form-text text-danger">No hay eventos activos disponibles para registrar estructuras.</div><?php endif; ?>
            </div>
        </section>

        <section class="card">
            <div class="card-header"><h2 class="h5 mb-0">2. Estado de la estructura</h2></div>
            <div class="card-body d-grid gap-2">
                <?php foreach ($labels['conditions'] as $value => $label): ?>
                    <label class="sir-ec-radio-card">
                        <input type="radio" name="structure_condition" value="<?= e($value) ?>" required>
                        <span><?= e($label) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="card" data-sir-ec-map-root data-sir-ec-tile-url="<?= e((string) $mapTileUrl) ?>" data-sir-ec-tile-attribution="<?= e((string) $mapTileAttribution) ?>" data-sir-ec-reverse-geocode-url="<?= e((string) $mapReverseGeocodeUrl) ?>">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h2 class="h5 mb-0">3. Ubicación</h2>
                <div class="btn-group btn-group-sm sir-ec-map-actions" role="group" aria-label="Controles del mapa">
                    <button type="button" class="btn btn-outline-secondary" data-sir-ec-zoom-out aria-label="Alejar mapa">-</button>
                    <button type="button" class="btn btn-outline-secondary" data-sir-ec-zoom-in aria-label="Acercar mapa">+</button>
                    <button type="button" class="btn btn-outline-primary" data-sir-ec-use-gps>GPS</button>
                    <button type="button" class="btn btn-outline-secondary" data-sir-ec-refresh-address>Dirección</button>
                    <button type="button" class="btn btn-outline-secondary" data-sir-ec-copy-address>Copiar</button>
                </div>
            </div>
            <div class="card-body d-grid gap-2">
                <div class="sir-ec-map-shell">
                    <div class="sir-ec-map" data-sir-ec-map aria-label="Mapa de ubicación de estructura"></div>
                    <div class="sir-ec-map-pin" data-sir-ec-map-center-marker aria-hidden="true"></div>
                    <div class="sir-ec-map-selected-marker" data-sir-ec-map-selected-marker aria-hidden="true"></div>
                    <output class="sir-ec-map-coordinates" data-sir-ec-coordinates>Seleccione una estructura en el mapa</output>
                    <output class="sir-ec-map-location-state" data-sir-ec-location-state>Sin punto seleccionado</output>
                </div>
                <p class="small text-muted mb-0">La precisión GPS puede variar. Verifique el punto en el mapa antes de guardar.</p>
                <input type="hidden" name="latitude" data-sir-ec-lat required>
                <input type="hidden" name="longitude" data-sir-ec-lng required>
                <input type="hidden" name="location_accuracy_meters" data-sir-ec-accuracy>
                <input type="hidden" name="location_source" data-sir-ec-source required>
                <div class="row g-2">
                    <div class="col-12 col-md-6"><label class="form-label">Dirección aproximada<input class="form-control" name="address_text" maxlength="255" data-sir-ec-address></label></div>
                    <div class="col-12 col-md-6"><label class="form-label">Referencia visual<input class="form-control" name="reference_text" maxlength="255"></label></div>
                </div>
            </div>
        </section>

        <section class="card">
            <div class="card-header"><h2 class="h5 mb-0">4. Personas atrapadas</h2></div>
            <div class="card-body d-grid gap-2">
                <label class="form-check form-switch"><input class="form-check-input" type="checkbox" name="has_trapped_people" value="1" data-sir-ec-trapped> <span class="form-check-label">¿Hay personas atrapadas?</span></label>
                <label class="form-check form-switch"><input class="form-check-input" type="checkbox" name="alive_confirmed" value="1" data-sir-ec-trapped-detail> <span class="form-check-label">¿Hay personas con vida confirmadas?</span></label>
                <input class="form-control" type="number" min="1" name="alive_confirmed_count" placeholder="Cantidad con vida confirmada (opcional)" data-sir-ec-trapped-detail>
                <label class="form-check form-switch"><input class="form-check-input" type="checkbox" name="deceased_confirmed" value="1" data-sir-ec-trapped-detail> <span class="form-check-label">¿Hay personas sin vida confirmadas?</span></label>
                <input class="form-control" type="number" min="1" name="deceased_confirmed_count" placeholder="Cantidad sin vida confirmada (opcional)" data-sir-ec-trapped-detail>
            </div>
        </section>

        <section class="card">
            <div class="card-header"><h2 class="h5 mb-0">5. Datos del reportante</h2></div>
            <div class="card-body row g-2">
                <div class="col-12 col-md-6"><label class="form-label">ID o identificación<input class="form-control form-control-lg" name="reporter_identification" value="<?= e((string) ($profile['identification'] ?? '')) ?>" required readonly maxlength="80"></label></div>
                <div class="col-12 col-md-6"><label class="form-label">Teléfono<input class="form-control form-control-lg" name="reporter_phone" value="<?= e((string) ($profile['phone'] ?? '')) ?>" required readonly maxlength="40"></label></div>
                <div class="col-12"><label class="form-label">Observaciones<textarea class="form-control" name="notes" rows="3" maxlength="3000"></textarea></label></div>
            </div>
        </section>

        <button type="submit" class="btn btn-danger btn-lg sir-ec-save" <?= $events === [] ? 'disabled' : '' ?>>Guardar registro</button>
    </form>
</main>
