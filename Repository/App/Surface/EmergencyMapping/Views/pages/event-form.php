<?php
$isEdit = is_array($event);
$value = static fn (string $key, string $default = ''): string => $isEdit ? (string) ($event[$key] ?? $default) : $default;
?>
<main class="sir-ec d-grid gap-3" data-sir-ec-page="event-form">
    <div>
        <h1 class="h3 mb-0"><?= $isEdit ? 'Editar evento' : 'Crear evento' ?></h1>
    </div>
    <form class="card" method="post" action="<?= e((string) $action) ?>">
        <?= $csrfField ?>
        <div class="card-body row g-3">
            <?php if (empty($operationalMapSchemaInstalled)): ?>
                <div class="col-12">
                    <div class="alert alert-warning mb-0">El esquema del mapa operativo no está instalado. Ejecute la migración SIR-EC 20260626000200 antes de guardar eventos.</div>
                </div>
            <?php endif; ?>
            <div class="col-12"><label class="form-label w-100">Nombre del evento<input class="form-control" name="name" maxlength="180" required value="<?= e($value('name')) ?>"></label></div>
            <div class="col-12 col-md-6"><label class="form-label w-100">Tipo<select class="form-select" name="emergency_type" required><option value="">Seleccione</option><?php foreach ($labels['types'] as $key => $text): ?><option value="<?= e($key) ?>" <?= $value('emergency_type') === $key ? 'selected' : '' ?>><?= e($text) ?></option><?php endforeach; ?></select></label></div>
            <div class="col-12 col-md-6"><label class="form-label w-100">Estado<select class="form-select" name="status" required><?php foreach ($labels['eventStatuses'] as $key => $text): ?><option value="<?= e($key) ?>" <?= $value('status', 'borrador') === $key ? 'selected' : '' ?>><?= e($text) ?></option><?php endforeach; ?></select></label></div>
            <div class="col-12"><label class="form-label w-100">Descripción<textarea class="form-control" name="description" rows="3"><?= e($value('description')) ?></textarea></label></div>
            <div class="col-12 col-md-3"><label class="form-label w-100">País<input class="form-control" name="country" maxlength="120" value="<?= e($value('country', 'Panama')) ?>" data-sir-ec-country></label></div>
            <div class="col-12 col-md-3"><label class="form-label w-100">Provincia<input class="form-control" name="province" maxlength="120" value="<?= e($value('province')) ?>" data-sir-ec-province></label></div>
            <div class="col-12 col-md-3"><label class="form-label w-100">Distrito<input class="form-control" name="district" maxlength="120" value="<?= e($value('district')) ?>" data-sir-ec-district></label></div>
            <div class="col-12 col-md-3"><label class="form-label w-100">Corregimiento<input class="form-control" name="corregimiento" maxlength="120" value="<?= e($value('corregimiento')) ?>" data-sir-ec-corregimiento></label></div>
            <div class="col-12">
                <section class="border rounded-3 p-3 d-grid gap-2" data-sir-ec-map-root data-sir-ec-event-map data-sir-ec-tile-url="<?= e((string) $mapTileUrl) ?>" data-sir-ec-tile-attribution="<?= e((string) $mapTileAttribution) ?>" data-sir-ec-reverse-geocode-url="<?= e((string) $mapReverseGeocodeUrl) ?>" data-sir-ec-geocode-url="<?= e((string) $mapGeocodeUrl) ?>">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <h2 class="h5 mb-0">Mapa operativo del evento</h2>
                        <div class="btn-group btn-group-sm sir-ec-map-actions" role="group" aria-label="Controles del mapa operativo">
                            <button type="button" class="btn btn-outline-secondary" data-sir-ec-zoom-out aria-label="Alejar mapa">-</button>
                            <button type="button" class="btn btn-outline-secondary" data-sir-ec-zoom-in aria-label="Acercar mapa">+</button>
                            <button type="button" class="btn btn-outline-primary" data-sir-ec-use-gps>GPS</button>
                            <button type="button" class="btn btn-outline-secondary" data-sir-ec-refresh-address>Dirección</button>
                            <button type="button" class="btn btn-outline-secondary" data-sir-ec-copy-address>Copiar</button>
                        </div>
                    </div>
                    <div class="sir-ec-map-search">
                        <label class="form-label w-100 mb-0">Buscar país, región, provincia o división política
                            <div class="input-group">
                                <input class="form-control" type="search" placeholder="Ej.: Venezuela, La Guaira, Caracas" data-sir-ec-location-query>
                                <button class="btn btn-outline-primary" type="button" data-sir-ec-search-location>Buscar</button>
                            </div>
                        </label>
                        <output class="small text-muted" data-sir-ec-search-status></output>
                    </div>
                    <div class="sir-ec-map-shell">
                        <div class="sir-ec-map sir-ec-map-small" data-sir-ec-map aria-label="Mapa operativo del evento"></div>
                        <div class="sir-ec-map-pin" data-sir-ec-map-center-marker aria-hidden="true"></div>
                        <output class="sir-ec-map-coordinates" data-sir-ec-coordinates>Seleccione el centro operativo del evento</output>
                    </div>
                    <div class="row g-2">
                        <div class="col-12 col-md-8"><label class="form-label w-100">Dirección o punto de referencia operativo<input class="form-control" name="operational_address" maxlength="255" value="<?= e($value('operational_address')) ?>" data-sir-ec-address></label></div>
                        <div class="col-12 col-md-4"><label class="form-label w-100">Zoom<input class="form-control" name="operational_zoom" type="number" min="3" max="19" value="<?= e($value('operational_zoom', '15')) ?>" data-sir-ec-zoom></label></div>
                    </div>
                    <input type="hidden" name="operational_latitude" value="<?= e($value('operational_latitude')) ?>" data-sir-ec-lat>
                    <input type="hidden" name="operational_longitude" value="<?= e($value('operational_longitude')) ?>" data-sir-ec-lng>
                    <input type="hidden" data-sir-ec-accuracy>
                    <input type="hidden" data-sir-ec-source>
                </section>
            </div>
            <div class="col-12 col-md-6"><label class="form-label w-100">Inicio<input class="form-control" type="datetime-local" name="started_at" value="<?= e(str_replace(' ', 'T', substr($value('started_at'), 0, 16))) ?>"></label></div>
            <div class="col-12 col-md-6"><label class="form-label w-100">Finalización<input class="form-control" type="datetime-local" name="ended_at" value="<?= e(str_replace(' ', 'T', substr($value('ended_at'), 0, 16))) ?>"></label></div>
        </div>
        <div class="card-footer text-end"><button class="btn btn-primary" type="submit">Guardar evento</button></div>
    </form>
</main>
