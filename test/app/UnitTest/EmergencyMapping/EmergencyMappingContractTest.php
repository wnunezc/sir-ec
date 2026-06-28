<?php

declare(strict_types=1);

namespace CatalystAppTest\EmergencyMapping;

use CatalystTest\Support\Assert;
use CatalystTest\TestCase;

final class EmergencyMappingContractTest extends TestCase
{
    private string $root;

    public function setUp(): void
    {
        $this->root = dirname(__DIR__, 4);
    }

    public function testEventValidationRejectsInvalidDateRanges(): void
    {
        $controller = $this->read('Repository/App/Surface/EmergencyMapping/Controllers/EmergencyMappingController.php');

        Assert::contains('ended_at debe ser mayor o igual a started_at', $controller);
    }

    public function testValidationTransitionsAreRestrictedByLevel(): void
    {
        $repository = $this->read('Repository/App/Surface/EmergencyMapping/Services/EmergencyRepository.php');

        Assert::contains('La validación en campo solo puede aplicarse a reportes pendientes.', $repository);
        Assert::contains('La validación oficial solo puede aplicarse a reportes pendientes, validados en campo o en revisión.', $repository);
    }

    public function testTableDetectionUsesInformationSchema(): void
    {
        $repository = $this->read('Repository/App/Surface/EmergencyMapping/Services/EmergencyRepository.php');

        Assert::contains('information_schema.tables', $repository);
        Assert::false(str_contains($repository, 'SHOW TABLES LIKE ?'));
    }

    public function testEmergencyNavigationBelongsToApplicationModel(): void
    {
        $module = require $this->path('Repository/App/Surface/EmergencyMapping/module.php');
        $navigation = $module['navigation']['application'] ?? [];
        $root = $navigation[0] ?? [];

        Assert::same([], $module['navigation']['shell'] ?? null, 'App modules must not project SIR-EC into the administrative shell navigation.');
        Assert::same('container', $root['kind'] ?? null, 'SIR-EC navigation must be grouped under one application container.');
        Assert::same('SIR-EC', $root['label'] ?? null);
        Assert::same(
            ['SIR-EC', 'Identificación operativa', 'Registrar Estructura', 'Mapa Operativo', 'Validaciones', 'Evento/Misión', 'Roster IM'],
            array_column($root['children'] ?? [], 'label')
        );
        $operations = array_values(array_filter($navigation, static fn (array $node): bool => ($node['label'] ?? '') === 'Área Operativa'))[0] ?? [];
        Assert::same('container', $operations['kind'] ?? null, 'Área Operativa debe desplegar el procedimiento operativo en el menú lateral.');
        Assert::same(6, $operations['order'] ?? null);
        Assert::same(
            ['Frentes operativos', 'Abrir desde validaciones', 'Grupos operativos', 'Check-in / Check-out', 'Trabajos y extracciones', 'Fichas QR'],
            array_column($operations['children'] ?? [], 'label')
        );
        Assert::same(
            ['/emergency/rescuer/worksites', '/emergency/rescuer/open', '/emergency/rescuer/groups', '/emergency/rescuer/check-ins', '/emergency/rescuer/jobs', '/emergency/rescuer/qr'],
            array_column($operations['children'] ?? [], 'href')
        );
    }

    public function testEmergencyMapsUseLocalLeafletAssets(): void
    {
        $controller = $this->read('Repository/App/Surface/EmergencyMapping/Controllers/EmergencyMappingController.php');
        $script = $this->read('Repository/App/Surface/EmergencyMapping/front/script.js');
        $routes = $this->read('Repository/App/Surface/EmergencyMapping/routes.php');
        $eventForm = $this->read('Repository/App/Surface/EmergencyMapping/Views/pages/event-form.php');
        $map = $this->read('Repository/App/Surface/EmergencyMapping/Views/pages/map.php');
        $mobileReport = $this->read('Repository/App/Surface/EmergencyMapping/Views/pages/mobile-report.php');

        Assert::contains('/assets/vendor/leaflet/leaflet.css', $controller);
        Assert::contains('/assets/vendor/leaflet/leaflet.js', $controller);
        Assert::contains('https://tile.openstreetmap.org/{z}/{x}/{y}.png', $controller);
        Assert::contains('https://nominatim.openstreetmap.org/search', $controller);
        Assert::contains('https://nominatim.openstreetmap.org/reverse', $controller);
        Assert::contains('/emergency/map/tiles/{z}/{x}/{y}/tile.png', $routes);
        Assert::contains("setAttribute('permissions_policy', 'camera=(self), microphone=(), geolocation=(self)')", $controller);
        Assert::contains("setAttribute('csp_img_sources'", $controller);
        Assert::contains("setAttribute('csp_connect_sources'", $controller);
        Assert::contains('window.L', $script);
        Assert::contains('data-sir-ec-map-center-marker', $mobileReport);
        Assert::contains('data-sir-ec-map-selected-marker', $mobileReport);
        Assert::contains('data-sir-ec-location-state', $mobileReport);
        Assert::contains('data-sir-ec-copy-address', $mobileReport);
        Assert::contains('data-sir-ec-zoom-in', $mobileReport);
        Assert::contains('data-sir-ec-event-lat', $mobileReport);
        Assert::contains('data-sir-ec-event-map', $eventForm);
        Assert::contains('data-sir-ec-geocode-url', $eventForm);
        Assert::contains('data-sir-ec-location-query', $eventForm);
        Assert::contains('data-sir-ec-search-location', $eventForm);
        Assert::contains('data-sir-ec-country', $eventForm);
        Assert::contains('data-sir-ec-province', $eventForm);
        Assert::contains('data-sir-ec-district', $eventForm);
        Assert::contains('data-sir-ec-corregimiento', $eventForm);
        Assert::contains('data-sir-ec-event-lat', $map);
        Assert::contains('data-sir-ec-event-lng', $map);
        Assert::contains('operational_latitude', $eventForm);
        Assert::contains('operational_longitude', $eventForm);
        Assert::contains('initEventFormMap', $script);
        Assert::contains('initEventFormSubmitGuard', $script);
        Assert::contains("event.key !== 'Enter'", $script);
        Assert::contains('hasEventCenter', $script);
        Assert::contains('sirEcEventLat', $script);
        Assert::contains('function optionalNumber', $script);
        Assert::contains('function validLatLng', $script);
        Assert::contains('eventLocationQuery', $script);
        Assert::contains('selectedMarker', $script);
        Assert::contains('updateLocationState', $script);
        Assert::contains('function geocode', $script);
        Assert::contains('buildGeocodeUrl', $script);
        Assert::contains('reverseGeocode', $script);
        Assert::contains('copyText', $script);
        Assert::false(str_contains($script, 'maps.googleapis.com'));
        Assert::false(str_contains($controller, 'GOOGLE_MAPS_API_KEY'));
    }

    public function testReporterIdentityProfileIsRequiredBeforeReports(): void
    {
        $controller = $this->read('Repository/App/Surface/EmergencyMapping/Controllers/EmergencyMappingController.php');
        $access = $this->read('Repository/App/Surface/EmergencyMapping/Services/EmergencyAccess.php');
        $repository = $this->read('Repository/App/Surface/EmergencyMapping/Services/EmergencyRepository.php');
        $navigationContext = $this->read('Repository/App/Surface/EmergencyMapping/Services/EmergencyNavigationContext.php');
        $applicationNavigation = $this->read('app/Framework/Navigation/ApplicationNavigationProvider.php');
        $routes = $this->read('Repository/App/Surface/EmergencyMapping/routes.php');
        $mobileReport = $this->read('Repository/App/Surface/EmergencyMapping/Views/pages/mobile-report.php');
        $mobileIdentity = $this->read('Repository/App/Surface/EmergencyMapping/Views/pages/mobile-identity.php');
        $migration = $this->read('boot-core/database/migrations/20260626000300_add_identity_selfie_to_user_emergency_profiles.php');

        Assert::contains('/emergency/mobile/identity', $routes);
        Assert::contains('profileComplete', $access);
        Assert::contains('mobileIdentity', $controller);
        Assert::contains('storeMobileIdentity', $controller);
        Assert::contains("return \$this->redirect('/emergency/mobile/identity')", $controller);
        Assert::contains('La identificación operativa ya fue completada.', $controller);
        Assert::contains('hidden_application_hrefs', $navigationContext);
        Assert::contains('/emergency/mobile/identity', $controller);
        Assert::false(str_contains($navigationContext, "\$hidden[] = '/emergency/mobile/identity';"));
        Assert::contains('EmergencyNavigationContext', $controller);
        Assert::contains('filterHiddenHrefs', $applicationNavigation);
        Assert::contains('hidden_application_hrefs', $applicationNavigation);
        Assert::contains('identity_selfie_path', $repository);
        Assert::contains('identity_verified_at', $repository);
        Assert::contains('data-sir-ec-identity-form', $mobileIdentity);
        Assert::contains('enctype="multipart/form-data"', $mobileIdentity);
        Assert::contains('accept="image/*"', $mobileIdentity);
        Assert::contains('capture="user"', $mobileIdentity);
        Assert::contains('Identificación operativa completada', $mobileIdentity);
        Assert::contains('readonly', $mobileReport);
        Assert::false(str_contains($mobileReport, 'data-sir-ec-profile-gate'));
        Assert::false(str_contains($mobileReport, 'identity_selfie'));
        Assert::contains('identity_selfie_path', $migration);
        Assert::contains('identity_verified_at', $migration);
    }

    public function testEmergencyEventsPersistOperationalMapFields(): void
    {
        $repository = $this->read('Repository/App/Surface/EmergencyMapping/Services/EmergencyRepository.php');
        $controller = $this->read('Repository/App/Surface/EmergencyMapping/Controllers/EmergencyMappingController.php');
        $migration = $this->read('boot-core/database/migrations/20260626000200_add_operational_map_to_emergency_events.php');

        foreach (['operational_latitude', 'operational_longitude', 'operational_zoom', 'operational_address'] as $field) {
            Assert::contains($field, $repository);
            Assert::contains($field, $controller);
            Assert::contains($field, $migration);
        }
        Assert::contains('idx_emergency_events_operational_coordinates', $migration);
    }

    public function testOperationalMapSchemaFailuresAreNotSilent(): void
    {
        $repository = $this->read('Repository/App/Surface/EmergencyMapping/Services/EmergencyRepository.php');
        $controller = $this->read('Repository/App/Surface/EmergencyMapping/Controllers/EmergencyMappingController.php');
        $eventForm = $this->read('Repository/App/Surface/EmergencyMapping/Views/pages/event-form.php');

        Assert::contains('operationalMapSchemaInstalled', $repository);
        Assert::contains('requireOperationalMapSchema', $repository);
        Assert::contains('La base de datos SIR-EC no tiene las columnas del mapa operativo.', $repository);
        Assert::contains('catch (Throwable $exception)', $controller);
        Assert::contains('operationalMapSchemaInstalled', $controller);
        Assert::contains('El esquema del mapa operativo no está instalado', $eventForm);
        Assert::false(str_contains($repository, "if (!\$this->columnExists('emergency_events', 'operational_latitude')) {\n            return;\n        }"));
    }

    public function testCoreSecurityPolicyAllowsSurfaceLevelGeolocationOptIn(): void
    {
        $controller = $this->read('Repository/App/Surface/EmergencyMapping/Controllers/EmergencyMappingController.php');
        $middleware = $this->read('app/Framework/Middleware/SecurityHeadersMiddleware.php');

        Assert::contains('resolvePermissionsPolicy', $middleware);
        Assert::contains('resolveCspUrlSources', $middleware);
        Assert::contains("'camera=(self), microphone=(), geolocation=(self)'", $controller);
        Assert::contains("default => 'camera=(), microphone=(), geolocation=()'", $middleware);
        Assert::contains("img-src 'self' data:", $middleware);
        Assert::contains('connect-src {$connectSrc}', $middleware);
    }

    public function testOperationalWorkflowIsAppOwnedAndTraceable(): void
    {
        $module = $this->read('Repository/App/Surface/EmergencyMapping/module.php');
        $routes = $this->read('Repository/App/Surface/EmergencyMapping/routes.php');
        $controller = $this->read('Repository/App/Surface/EmergencyMapping/Controllers/EmergencyMappingController.php');
        $repository = $this->read('Repository/App/Surface/EmergencyMapping/Services/EmergencyRepository.php');
        $access = $this->read('Repository/App/Surface/EmergencyMapping/Services/EmergencyAccess.php');
        $migration = $this->read('boot-core/database/migrations/20260627000100_create_emergency_operational_workflow_tables.php');
        $reportShow = $this->read('Repository/App/Surface/EmergencyMapping/Views/pages/report-show.php');
        $worksiteShow = $this->read('Repository/App/Surface/EmergencyMapping/Views/pages/worksite-show.php');
        $worksiteScan = $this->read('Repository/App/Surface/EmergencyMapping/Views/pages/worksite-scan.php');
        $worksitePrint = $this->read('Repository/App/Surface/EmergencyMapping/Views/pages/worksite-print.php');
        $worksiteOpen = $this->read('Repository/App/Surface/EmergencyMapping/Views/pages/worksite-open.php');
        $worksiteCheckIns = $this->read('Repository/App/Surface/EmergencyMapping/Views/pages/worksite-check-ins.php');
        $worksiteActivity = $this->read('Repository/App/Surface/EmergencyMapping/Views/pages/worksite-activity.php');
        $worksiteQr = $this->read('Repository/App/Surface/EmergencyMapping/Views/pages/worksite-qr.php');
        $worksiteOptionLabel = $this->read('Repository/App/Surface/EmergencyMapping/Views/partials/worksite-option-label.php');
        $worksiteGroups = $this->read('Repository/App/Surface/EmergencyMapping/Views/pages/worksite-groups.php');
        $dashboard = $this->read('Repository/App/Surface/EmergencyMapping/Views/pages/dashboard.php');
        $groupMigration = $this->read('boot-core/database/migrations/20260627000200_add_emergency_operational_groups.php');

        Assert::contains('Área Operativa', $module);
        Assert::contains('/emergency/rescuer/worksites', $routes);
        Assert::contains('/emergency/rescuer/open', $routes);
        Assert::contains('/emergency/rescuer/groups', $routes);
        Assert::contains("post('/emergency/rescuer/groups'", $routes);
        Assert::contains('/emergency/rescuer/check-ins', $routes);
        Assert::contains("post('/emergency/rescuer/check-ins'", $routes);
        Assert::contains('/emergency/rescuer/jobs', $routes);
        Assert::contains("post('/emergency/rescuer/jobs'", $routes);
        Assert::contains("post('/emergency/rescuer/extractions'", $routes);
        Assert::contains('/emergency/rescuer/qr', $routes);
        Assert::contains('/emergency/reports/{uuid}/worksite/start', $routes);
        Assert::contains('/emergency/worksites/{uuid}/check-in', $routes);
        Assert::contains('/emergency/worksites/{uuid}/check-out', $routes);
        Assert::contains('/emergency/worksites/{uuid}/jobs', $routes);
        Assert::contains('/emergency/worksites/{uuid}/extractions', $routes);
        Assert::contains('/emergency/worksites/{uuid}/scan', $routes);
        Assert::contains('/emergency/worksites/{uuid}/qr', $routes);
        Assert::contains('canOperateWorksites', $access);
        Assert::contains("in_array(\$this->type(), ['rescatista', 'im_roster'], true)", $access);
        Assert::contains('EmergencyNavigationContext', $this->read('Repository/App/Surface/Dashboard/Controllers/DashboardController.php'));
        Assert::contains('/emergency/rescuer/worksites', $this->read('Repository/App/Surface/EmergencyMapping/Services/EmergencyNavigationContext.php'));
        Assert::contains('/emergency/rescuer/groups', $this->read('Repository/App/Surface/EmergencyMapping/Services/EmergencyNavigationContext.php'));
        Assert::contains("!in_array(\$access->type(), ['rescatista', 'im_roster'], true)", $this->read('Repository/App/Surface/EmergencyMapping/Services/EmergencyNavigationContext.php'));
        Assert::contains('operationalWorkflowSchemaInstalled', $repository);
        Assert::contains('operationalGroupsSchemaInstalled', $repository);
        Assert::contains('emergency_operational_groups', $groupMigration);
        Assert::contains('emergency_operational_group_members', $groupMigration);
        Assert::contains('operational_group_id', $groupMigration);
        Assert::contains('checked_out_by', $groupMigration);
        Assert::contains('createOperationalGroup', $repository);
        Assert::contains('availableOperationalGroupsForWorksite', $repository);
        Assert::contains('Solo el responsable del grupo puede registrar check-in o check-out.', $repository);
        Assert::contains('r.reference_text', $repository);
        Assert::contains('worksiteOpeningCandidates', $repository);
        Assert::contains('worksiteAssignments', $repository);
        Assert::contains('worksiteActivity', $repository);
        Assert::contains('createOrGetWorksite', $repository);
        Assert::contains('autoOpenWorksiteForValidatedCollapsedReport', $repository);
        Assert::contains('Apertura automática por validación de estructura colapsada.', $repository);
        Assert::contains("'structure_condition'] !== 'estructura_colapsada'", $repository);
        Assert::contains("['validado_campo', 'validado_oficial']", $repository);
        Assert::contains('checkInWorksite', $repository);
        Assert::contains('checkOutAssignment', $repository);
        Assert::contains('addWorksiteJob', $repository);
        Assert::contains('addWorksiteExtraction', $repository);
        Assert::contains('Solo se puede abrir un frente operativo para estructuras validadas.', $repository);
        Assert::contains('emergency_worksites', $migration);
        Assert::contains('emergency_worksite_assignments', $migration);
        Assert::contains('emergency_worksite_jobs', $migration);
        Assert::contains('emergency_worksite_extractions', $migration);
        Assert::contains('Procedimiento operativo', $reportShow);
        Assert::contains('data-sir-ec-page="worksite-show"', $worksiteShow);
        Assert::contains('Operar estructura', $worksiteShow);
        Assert::false(str_contains($worksiteShow, 'Registrar check-in'));
        Assert::false(str_contains($worksiteShow, 'Registrar trabajo'));
        Assert::false(str_contains($worksiteShow, 'Registrar extracción'));
        Assert::contains('data-sir-ec-page="worksite-scan"', $worksiteScan);
        Assert::contains('Dashboard QR de estructura', $worksiteScan);
        Assert::contains('Equipos activos dentro de la estructura', $worksiteScan);
        Assert::contains('Grupo operativo', $worksiteScan);
        Assert::contains('action="/emergency/worksites/', $worksiteScan);
        Assert::contains('operational_group_id', $worksiteScan);
        Assert::contains('data-sir-ec-print', $worksitePrint);
        Assert::contains('worksiteScan', $controller);
        Assert::contains("'/scan'", $controller);
        Assert::contains("'-scan.png'", $controller);
        Assert::contains("'qrUrl' => '/emergency/worksites/' . \$uuid . '/qr'", $controller);
        Assert::contains('worksiteQr', $controller);
        Assert::contains('api.qrserver.com', $controller);
        Assert::contains("return \$this->render('worksite-open'", $controller);
        Assert::contains("return \$this->render('worksite-groups'", $controller);
        Assert::contains("return \$this->render('worksite-check-ins'", $controller);
        Assert::contains("return \$this->render('worksite-activity'", $controller);
        Assert::contains("return \$this->render('worksite-qr'", $controller);
        Assert::contains('data-sir-ec-page="worksite-open"', $worksiteOpen);
        Assert::contains('action="/emergency/reports/', $worksiteOpen);
        Assert::contains('data-sir-ec-page="worksite-check-ins"', $worksiteCheckIns);
        Assert::contains('action="/emergency/rescuer/check-ins"', $worksiteCheckIns);
        Assert::contains('operational_group_id', $worksiteCheckIns);
        Assert::contains('selectedWorksiteUuid', $worksiteCheckIns);
        Assert::contains('$worksiteOptionLabel($worksite)', $worksiteCheckIns);
        Assert::contains('data-sir-ec-page="worksite-groups"', $worksiteGroups);
        Assert::contains('action="/emergency/rescuer/groups"', $worksiteGroups);
        Assert::contains('El usuario que crea el grupo queda como responsable', $worksiteGroups);
        Assert::contains('data-sir-ec-page="worksite-activity"', $worksiteActivity);
        Assert::contains('action="/emergency/rescuer/jobs"', $worksiteActivity);
        Assert::contains('action="/emergency/rescuer/extractions"', $worksiteActivity);
        Assert::contains('selectedWorksiteUuid', $worksiteActivity);
        Assert::contains('$worksiteOptionLabel($worksite)', $worksiteActivity);
        Assert::contains("['address_text']", $worksiteOptionLabel);
        Assert::contains("['reference_text']", $worksiteOptionLabel);
        Assert::contains("['structure_condition']", $worksiteOptionLabel);
        Assert::contains('data-sir-ec-page="worksite-qr"', $worksiteQr);
        Assert::contains('sir-ec-qr-grid', $worksiteQr);
        Assert::contains('Área Operativa', $this->read('Repository/App/Surface/EmergencyMapping/Views/pages/worksites.php'));
        Assert::false(str_contains($dashboard, 'Acciones rápidas'));
        Assert::false(str_contains($worksiteOpen, 'worksite-tabs'));
        Assert::false(str_contains($worksiteCheckIns, 'worksite-tabs'));
        Assert::false(str_contains($worksiteActivity, 'worksite-tabs'));
        Assert::false(str_contains($worksiteGroups, 'worksite-tabs'));
        Assert::false(str_contains($worksiteQr, 'worksite-tabs'));
        Assert::false(str_contains($module, 'INSARAG'));
        Assert::false(str_contains($routes, 'INSARAG'));
        Assert::false(str_contains($controller, 'INSARAG'));
        Assert::false(str_contains($worksiteShow, 'INSARAG'));
    }

    public function testModuleViewsDoNotUseInlineHandlers(): void
    {
        foreach ($this->viewFiles() as $file) {
            $contents = $this->read($file);

            Assert::false(str_contains($contents, 'onsubmit='), "{$file} must not use inline submit handlers.");
            Assert::false(str_contains($contents, 'onclick='), "{$file} must not use inline click handlers.");
            Assert::false(str_contains($contents, 'javascript:'), "{$file} must not use javascript: URLs.");
        }
    }

    /** @return list<string> */
    private function viewFiles(): array
    {
        $base = $this->path('Repository/App/Surface/EmergencyMapping/Views');
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS));
        $paths = [];

        foreach ($files as $file) {
            if (!$file instanceof \SplFileInfo || !$file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $paths[] = str_replace($this->root . DIRECTORY_SEPARATOR, '', $file->getPathname());
        }

        sort($paths);
        return $paths;
    }

    private function read(string $path): string
    {
        $contents = file_get_contents($this->path($path));

        if (!is_string($contents)) {
            throw new \RuntimeException("Unable to read {$path}.");
        }

        return $contents;
    }

    private function path(string $path): string
    {
        return $this->root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path);
    }
}
