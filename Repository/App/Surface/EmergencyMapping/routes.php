<?php

declare(strict_types=1);

use App\Surface\EmergencyMapping\Controllers\EmergencyMappingController;
use Catalyst\Framework\Middleware\AuthMiddleware;
use Catalyst\Framework\Route\Router;
use Catalyst\Framework\View\View;
use Catalyst\Helpers\I18n\Translator;

$router = Router::getInstance();
$auth = AuthMiddleware::class;

View::getInstance()->addPath(
    'emergencymapping',
    implode(DS, [PD, 'Repository', 'App', 'Surface', 'EmergencyMapping', 'Views'])
);

Translator::getInstance()->addPath(
    implode(DS, [PD, 'Repository', 'App', 'Surface', 'EmergencyMapping', 'lang'])
);

$router->get('/emergency', [EmergencyMappingController::class, 'dashboard'])->middleware($auth);
$router->get('/emergency/mobile/identity', [EmergencyMappingController::class, 'mobileIdentity'])->middleware($auth);
$router->post('/emergency/mobile/identity', [EmergencyMappingController::class, 'storeMobileIdentity'])->middleware($auth)->throttle('privileged_mutation');
$router->get('/emergency/mobile/report', [EmergencyMappingController::class, 'mobileReport'])->middleware($auth);
$router->post('/emergency/mobile/report', [EmergencyMappingController::class, 'storeMobileReport'])->middleware($auth)->throttle('privileged_mutation');
$router->get('/emergency/my-reports', [EmergencyMappingController::class, 'myReports'])->middleware($auth);
$router->get('/emergency/reports', [EmergencyMappingController::class, 'reports'])->middleware($auth);
$router->get('/emergency/reports/{uuid}', [EmergencyMappingController::class, 'showReport'])->middleware($auth);
$router->get('/emergency/map', [EmergencyMappingController::class, 'map'])->middleware($auth);
$router->get('/emergency/map/data', [EmergencyMappingController::class, 'mapData'])->middleware($auth);
$router->get('/emergency/map/tiles/{z}/{x}/{y}', [EmergencyMappingController::class, 'mapTile'])->middleware($auth);
$router->get('/emergency/map/tiles/{z}/{x}/{y}/tile.png', [EmergencyMappingController::class, 'mapTile'])->middleware($auth);

$router->get('/emergency/validations', [EmergencyMappingController::class, 'validations'])->middleware($auth);
$router->get('/emergency/validations/{uuid}', [EmergencyMappingController::class, 'validationShow'])->middleware($auth);
$router->post('/emergency/validations/{uuid}/field', [EmergencyMappingController::class, 'validateField'])->middleware($auth)->throttle('privileged_mutation');
$router->post('/emergency/validations/{uuid}/official', [EmergencyMappingController::class, 'validateOfficial'])->middleware($auth)->throttle('privileged_mutation');

$router->get('/emergency/rescuer/worksites', [EmergencyMappingController::class, 'rescuerWorksites'])->middleware($auth);
$router->get('/emergency/rescuer/open', [EmergencyMappingController::class, 'rescuerOpen'])->middleware($auth);
$router->get('/emergency/rescuer/groups', [EmergencyMappingController::class, 'rescuerGroups'])->middleware($auth);
$router->post('/emergency/rescuer/groups', [EmergencyMappingController::class, 'rescuerGroupStore'])->middleware($auth)->throttle('privileged_mutation');
$router->get('/emergency/rescuer/check-ins', [EmergencyMappingController::class, 'rescuerCheckIns'])->middleware($auth);
$router->post('/emergency/rescuer/check-ins', [EmergencyMappingController::class, 'rescuerCheckInStore'])->middleware($auth)->throttle('privileged_mutation');
$router->get('/emergency/rescuer/jobs', [EmergencyMappingController::class, 'rescuerJobs'])->middleware($auth);
$router->post('/emergency/rescuer/jobs', [EmergencyMappingController::class, 'rescuerJobStore'])->middleware($auth)->throttle('privileged_mutation');
$router->get('/emergency/rescuer/extractions', [EmergencyMappingController::class, 'rescuerExtractions'])->middleware($auth);
$router->post('/emergency/rescuer/extractions', [EmergencyMappingController::class, 'rescuerExtractionStore'])->middleware($auth)->throttle('privileged_mutation');
$router->get('/emergency/rescuer/qr', [EmergencyMappingController::class, 'rescuerQr'])->middleware($auth);
$router->get('/emergency/worksites/{uuid}', [EmergencyMappingController::class, 'worksiteShow'])->middleware($auth);
$router->get('/emergency/worksites/{uuid}/scan', [EmergencyMappingController::class, 'worksiteScan'])->middleware($auth);
$router->get('/emergency/worksites/{uuid}/print', [EmergencyMappingController::class, 'worksitePrint'])->middleware($auth);
$router->get('/emergency/worksites/{uuid}/qr', [EmergencyMappingController::class, 'worksiteQr'])->middleware($auth);
$router->post('/emergency/reports/{uuid}/worksite/start', [EmergencyMappingController::class, 'startWorksite'])->middleware($auth)->throttle('privileged_mutation');
$router->post('/emergency/worksites/{uuid}/check-in', [EmergencyMappingController::class, 'worksiteCheckIn'])->middleware($auth)->throttle('privileged_mutation');
$router->post('/emergency/worksites/{uuid}/check-out', [EmergencyMappingController::class, 'worksiteCheckOut'])->middleware($auth)->throttle('privileged_mutation');
$router->post('/emergency/worksites/{uuid}/jobs', [EmergencyMappingController::class, 'worksiteJobStore'])->middleware($auth)->throttle('privileged_mutation');
$router->post('/emergency/worksites/{uuid}/extractions', [EmergencyMappingController::class, 'worksiteExtractionStore'])->middleware($auth)->throttle('privileged_mutation');
$router->post('/emergency/worksites/{uuid}/status', [EmergencyMappingController::class, 'worksiteStatusUpdate'])->middleware($auth)->throttle('privileged_mutation');

$router->get('/emergency/events', [EmergencyMappingController::class, 'events'])->middleware($auth);
$router->get('/emergency/events/create', [EmergencyMappingController::class, 'eventCreate'])->middleware($auth);
$router->post('/emergency/events', [EmergencyMappingController::class, 'eventStore'])->middleware($auth)->throttle('privileged_mutation');
$router->get('/emergency/events/{uuid}/edit', [EmergencyMappingController::class, 'eventEdit'])->middleware($auth);
$router->post('/emergency/events/{uuid}', [EmergencyMappingController::class, 'eventUpdate'])->middleware($auth)->throttle('privileged_mutation');
$router->post('/emergency/events/{uuid}/activate', [EmergencyMappingController::class, 'eventActivate'])->middleware($auth)->throttle('privileged_mutation');
$router->post('/emergency/events/{uuid}/close', [EmergencyMappingController::class, 'eventClose'])->middleware($auth)->throttle('privileged_mutation');
$router->post('/emergency/events/{uuid}/archive', [EmergencyMappingController::class, 'eventArchive'])->middleware($auth)->throttle('privileged_mutation');

$router->get('/emergency/users/roster', [EmergencyMappingController::class, 'roster'])->middleware($auth);
$router->post('/emergency/users/{id}/promote-rescuer', [EmergencyMappingController::class, 'promoteRescuer'])->middleware($auth)->throttle('privileged_mutation');
$router->post('/emergency/users/{id}/update-emergency-profile', [EmergencyMappingController::class, 'updateEmergencyProfile'])->middleware($auth)->throttle('privileged_mutation');
