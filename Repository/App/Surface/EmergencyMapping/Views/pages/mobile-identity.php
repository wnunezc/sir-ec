<main class="sir-ec sir-ec-mobile d-grid gap-3" data-sir-ec-page="mobile-identity">
    <?php if (!$installed): ?>
        <div class="alert alert-warning">Ejecuta la migración SIR-EC antes de identificarte.</div>
    <?php endif; ?>

    <div>
        <h1 class="h3 mb-0">Identificación operativa</h1>
    </div>

    <section class="card" data-sir-ec-identity-form>
        <div class="card-header"><h2 class="h5 mb-0">Validación del reportante</h2></div>
        <div class="card-body d-grid gap-3">
            <?php if (empty($identityProfileSchemaInstalled)): ?>
                <div class="alert alert-warning mb-0">Ejecute la migración SIR-EC de identidad operativa antes de registrar estructuras.</div>
            <?php elseif (!empty($reporterProfileComplete)): ?>
                <div class="alert alert-success mb-0">Identificación operativa completada. Este paso solo se realiza una vez.</div>
                <dl class="row mb-0">
                    <dt class="col-sm-4">Cédula o identidad</dt>
                    <dd class="col-sm-8"><?= e((string) ($profile['identification'] ?? '')) ?></dd>
                    <dt class="col-sm-4">Teléfono</dt>
                    <dd class="col-sm-8"><?= e((string) ($profile['phone'] ?? '')) ?></dd>
                </dl>
                <div><a class="btn btn-danger btn-lg" href="/emergency/mobile/report">Registrar estructura</a></div>
            <?php else: ?>
                <div class="alert alert-danger mb-0">Antes de registrar estructuras debe tomar una selfie e indicar su cédula o identidad y teléfono.</div>
                <form method="post" action="/emergency/mobile/identity" enctype="multipart/form-data" class="row g-2">
                    <?= $csrfField ?>
                    <div class="col-12 col-md-6"><label class="form-label w-100">Cédula o identidad<input class="form-control form-control-lg" name="identification" value="<?= e((string) ($profile['identification'] ?? '')) ?>" required maxlength="80"></label></div>
                    <div class="col-12 col-md-6"><label class="form-label w-100">Teléfono<input class="form-control form-control-lg" name="phone" value="<?= e((string) ($profile['phone'] ?? '')) ?>" required maxlength="40"></label></div>
                    <div class="col-12"><label class="form-label w-100">Selfie de identificación<input class="form-control form-control-lg" type="file" name="identity_selfie" accept="image/*" capture="user" required></label></div>
                    <div class="col-12"><button class="btn btn-primary btn-lg" type="submit">Guardar identificación</button></div>
                </form>
            <?php endif; ?>
        </div>
    </section>
</main>
