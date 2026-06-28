<?php

declare(strict_types=1);

namespace App\Surface\EmergencyMapping\Controllers;

use App\Surface\EmergencyMapping\Services\EmergencyAccess;
use App\Surface\EmergencyMapping\Services\EmergencyLabels;
use App\Surface\EmergencyMapping\Services\EmergencyNavigationContext;
use App\Surface\EmergencyMapping\Services\EmergencyRepository;
use Catalyst\Framework\Controllers\Controller;
use Catalyst\Framework\Http\JsonResponse;
use Catalyst\Framework\Http\RedirectResponse;
use Catalyst\Framework\Http\Request;
use Catalyst\Framework\Http\Response;
use Catalyst\Framework\Session\FlashMessage;
use Catalyst\Framework\View\TrustedHtml;
use Catalyst\Helpers\Exceptions\ForbiddenException;
use Catalyst\Helpers\Security\CsrfProtection;
use Throwable;

final class EmergencyMappingController extends Controller
{
    private EmergencyRepository $repository;
    private EmergencyAccess $access;

    public function __construct()
    {
        parent::__construct();
        $this->repository = new EmergencyRepository();
        $this->access = new EmergencyAccess($this->repository);
    }

    public function dashboard(): Response
    {
        return $this->render('dashboard', [
            'stats' => $this->safe(fn () => $this->repository->stats(), []),
            'activeEvents' => $this->safe(fn () => $this->repository->activeEvents(), []),
            'recentReports' => $this->safe(fn () => $this->repository->reports([], $this->access->canViewAllReports() ? null : $this->access->userId(), 8), []),
        ]);
    }

    public function mobileReport(): Response
    {
        $profile = $this->safe(fn () => $this->access->profile(), []);
        if (!$this->safe(fn () => $this->repository->profileComplete($profile), false)) {
            $this->flashError('Debe completar su identificación operativa antes de registrar estructuras.');
            return $this->redirect('/emergency/mobile/identity');
        }

        return $this->render('mobile-report', [
            'events' => $this->safe(fn () => $this->repository->activeEvents(), []),
            'profile' => $profile,
        ]);
    }

    public function mobileIdentity(): Response
    {
        $profile = $this->safe(fn () => $this->access->profile(), []);

        return $this->render('mobile-identity', [
            'profile' => $profile,
            'reporterProfileComplete' => $this->safe(fn () => $this->repository->profileComplete($profile), false),
            'identityProfileSchemaInstalled' => $this->safe(fn () => $this->repository->identityProfileSchemaInstalled(), false),
        ]);
    }

    public function storeMobileIdentity(Request $request): RedirectResponse
    {
        $this->ensureInstalled();
        if ($this->access->userId() <= 0) {
            throw ForbiddenException::forbidden('Debe iniciar sesión para identificarse.');
        }

        $profile = $this->access->profile();
        if ($this->repository->profileComplete($profile)) {
            $this->flashSuccess('La identificación operativa ya fue completada.');
            return $this->redirect('/emergency/mobile/report');
        }

        $data = [
            'identification' => trim((string) $request->post('identification', '')),
            'phone' => trim((string) $request->post('phone', '')),
            'identity_selfie_path' => '',
        ];
        $errors = [];
        if ($data['identification'] === '') {
            $errors['identification'][] = 'Debe ingresar su número de cédula o identidad.';
        }
        if ($data['phone'] === '') {
            $errors['phone'][] = 'Debe ingresar un número telefónico de contacto.';
        }

        try {
            $data['identity_selfie_path'] = $this->storeIdentitySelfie($request, (string) ($profile['identity_selfie_path'] ?? ''));
        } catch (Throwable $exception) {
            $errors['identity_selfie'][] = $exception->getMessage();
        }

        if ($errors !== []) {
            $this->rememberValidationState($data, ['default' => $errors]);
            $this->flashError('Debe completar su identificación operativa antes de registrar estructuras.');
            return $this->redirect('/emergency/mobile/identity');
        }

        try {
            $this->repository->updateOwnIdentityProfile($this->access->userId(), $data);
        } catch (Throwable $exception) {
            $this->rememberValidationState($data, ['default' => ['general' => [$exception->getMessage()]]]);
            $this->flashError($exception->getMessage());
            return $this->redirect('/emergency/mobile/identity');
        }

        $this->flashSuccess('Identificación operativa actualizada correctamente.');
        return $this->redirect('/emergency/mobile/report');
    }

    public function storeMobileReport(Request $request): RedirectResponse
    {
        $this->ensureInstalled();
        $profile = $this->access->profile();
        if (!$this->repository->profileComplete($profile)) {
            $this->flashError('Debe completar su selfie, cédula o identidad y teléfono antes de registrar estructuras.');
            return $this->redirect('/emergency/mobile/identity');
        }

        $data = $this->reportPayload($request);
        $data['reporter_identification'] = trim((string) ($profile['identification'] ?? ''));
        $data['reporter_phone'] = trim((string) ($profile['phone'] ?? ''));
        $errors = $this->validateReportPayload($data);
        if ($errors !== []) {
            $this->rememberValidationState($data, ['default' => $errors]);
            $this->flashError('Revise los campos obligatorios del reporte.');
            return $this->redirect('/emergency/mobile/report');
        }

        try {
            $uuid = $this->repository->createReport($data, $this->access->userId(), $this->access->type());
        } catch (Throwable $exception) {
            $this->flashError($exception->getMessage());
            $this->rememberValidationState($data, ['default' => ['general' => [$exception->getMessage()]]]);
            return $this->redirect('/emergency/mobile/report');
        }

        $this->flashSuccess('Registro guardado correctamente. Quedó pendiente de validación.');
        return $this->redirect('/emergency/reports/' . $uuid);
    }

    public function myReports(): Response
    {
        return $this->render('reports', [
            'title' => 'Mis registros',
            'reports' => $this->safe(fn () => $this->repository->reports([], $this->access->userId(), 100), []),
            'filters' => [],
            'showFilters' => false,
        ]);
    }

    public function reports(Request $request): Response
    {
        if (!$this->access->canViewAllReports()) {
            return $this->myReports();
        }

        $filters = $this->filters($request);
        return $this->render('reports', [
            'title' => 'Reportes del evento',
            'reports' => $this->safe(fn () => $this->repository->reports($filters, null, 200), []),
            'events' => $this->safe(fn () => $this->repository->events(), []),
            'filters' => $filters,
            'showFilters' => true,
        ]);
    }

    public function showReport(string $uuid): Response
    {
        $report = $this->repository->reportByUuid($uuid);
        if ($report === null || !$this->access->canViewReport($report)) {
            throw ForbiddenException::forbidden('No tiene permisos para ver este registro.');
        }

        return $this->render('report-show', [
            'report' => $report,
            'validations' => $this->repository->validationsForReport((int) $report['id']),
            'worksite' => $this->safe(fn () => $this->repository->worksiteByReportId((int) $report['id']), null),
            'canSeeSensitive' => $this->access->canViewAllReports() || (int) $report['reported_by'] === $this->access->userId(),
            'canValidateField' => $this->access->canValidateField(),
            'canValidateOfficial' => $this->access->canValidateOfficial(),
            'canOperateWorksites' => $this->access->canOperateWorksites(),
        ]);
    }

    public function map(Request $request): Response
    {
        $filters = $this->filters($request);
        $selectedEvent = $filters['event_uuid'] !== ''
            ? $this->safe(fn () => $this->repository->eventByUuid($filters['event_uuid']), null)
            : null;

        return $this->render('map', [
            'events' => $this->safe(fn () => $this->repository->events(), []),
            'filters' => $filters,
            'selectedEvent' => $selectedEvent,
        ]);
    }

    public function mapData(Request $request): JsonResponse
    {
        $filters = $this->filters($request);
        $reports = $this->safe(fn () => $this->repository->reports($filters, $this->access->canViewAllReports() ? null : $this->access->userId(), 500), []);
        $canSeeSensitive = $this->access->canViewAllReports();
        $data = array_map(static function (array $row) use ($canSeeSensitive): array {
            $item = [
                'uuid' => (string) $row['uuid'],
                'lat' => (float) $row['latitude'],
                'lng' => (float) $row['longitude'],
                'condition' => (string) $row['structure_condition'],
                'condition_label' => EmergencyLabels::label(EmergencyLabels::CONDITIONS, $row['structure_condition']),
                'status' => (string) $row['status'],
                'status_label' => EmergencyLabels::label(EmergencyLabels::REPORT_STATUSES, $row['status']),
                'has_trapped_people' => (bool) $row['has_trapped_people'],
                'alive_confirmed' => (bool) $row['alive_confirmed'],
                'deceased_confirmed' => (bool) $row['deceased_confirmed'],
                'created_at' => (string) $row['created_at'],
                'detail_url' => '/emergency/reports/' . (string) $row['uuid'],
            ];
            if ($canSeeSensitive) {
                $item['reporter_user_type'] = (string) $row['reporter_user_type'];
            }
            return $item;
        }, $reports);

        return $this->json(['ok' => true, 'data' => $data]);
    }

    public function mapTile(int|string $z, int|string $x, int|string $y): Response
    {
        $tile = $this->resolveTileCoordinates($z, $x, $y);
        if ($tile === null) {
            return new Response('Invalid tile.', 404, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        $path = $this->tileCachePath($tile['z'], $tile['x'], $tile['y']);
        if (!is_file($path)) {
            $contents = $this->fetchTile($tile['z'], $tile['x'], $tile['y']);
            if ($contents === null) {
                return new Response('Tile unavailable.', 502, ['Content-Type' => 'text/plain; charset=UTF-8']);
            }

            $dir = dirname($path);
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            file_put_contents($path, $contents);
        }

        $contents = file_get_contents($path);
        if (!is_string($contents)) {
            return new Response('Tile unavailable.', 502, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        return new Response($contents, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=604800',
        ]);
    }


    public function validations(Request $request): Response
    {
        if (!$this->access->canValidateField() && !$this->access->canValidateOfficial()) {
            throw ForbiddenException::forbidden('No tiene permisos para validar registros.');
        }

        $filters = $this->filters($request);
        if (empty($filters['status'])) {
            $filters['status'] = 'pendiente';
        }

        return $this->render('validations', [
            'reports' => $this->repository->reports($filters, null, 200),
            'events' => $this->repository->events(),
            'filters' => $filters,
        ]);
    }

    public function validationShow(string $uuid): Response
    {
        return $this->showReport($uuid);
    }

    public function validateField(Request $request, string $uuid): RedirectResponse
    {
        if (!$this->access->canValidateField()) {
            throw ForbiddenException::forbidden('No tiene permisos para validar en campo.');
        }
        return $this->handleValidation($request, $uuid, 'campo');
    }

    public function validateOfficial(Request $request, string $uuid): RedirectResponse
    {
        if (!$this->access->canValidateOfficial()) {
            throw ForbiddenException::forbidden('No tiene permisos para validar oficialmente.');
        }
        return $this->handleValidation($request, $uuid, 'oficial');
    }

    public function rescuerWorksites(Request $request): Response
    {
        $filters = $this->worksiteFilters($request);

        return $this->render('worksites', [
            'worksites' => $this->safe(fn () => $this->repository->worksites($filters), []),
            'events' => $this->safe(fn () => $this->repository->events(), []),
            'filters' => $filters,
        ]);
    }

    public function rescuerOpen(Request $request): Response
    {
        $this->ensureCanOperateWorksites();
        $filters = [
            'event_uuid' => trim((string) $request->get('event', '')),
            'condition' => trim((string) $request->get('condition', '')),
        ];

        return $this->render('worksite-open', [
            'candidates' => $this->safe(fn () => $this->repository->worksiteOpeningCandidates($filters), []),
            'events' => $this->safe(fn () => $this->repository->events(), []),
            'filters' => $filters,
        ]);
    }

    public function rescuerCheckIns(Request $request): Response
    {
        $this->ensureCanOperateWorksites();
        $filters = [
            'event_uuid' => trim((string) $request->get('event', '')),
            'status' => trim((string) $request->get('status', '')),
        ];
        $worksiteFilters = ['event_uuid' => $filters['event_uuid'], 'status' => ''];

        return $this->render('worksite-check-ins', [
            'assignments' => $this->safe(fn () => $this->repository->worksiteAssignments($filters), []),
            'worksites' => $this->safe(fn () => $this->repository->worksites($worksiteFilters), []),
            'groups' => $this->safe(fn () => $this->repository->operationalGroups(['event_uuid' => $filters['event_uuid'], 'status' => '']), []),
            'events' => $this->safe(fn () => $this->repository->events(), []),
            'filters' => $filters,
            'selectedWorksiteUuid' => trim((string) $request->get('worksite', '')),
        ]);
    }

    public function rescuerGroups(Request $request): Response
    {
        $this->ensureCanOperateWorksites();
        $filters = [
            'event_uuid' => trim((string) $request->get('event', '')),
            'status' => trim((string) $request->get('status', '')),
        ];

        return $this->render('worksite-groups', [
            'groups' => $this->safe(fn () => $this->repository->operationalGroups($filters), []),
            'events' => $this->safe(fn () => $this->repository->events(), []),
            'filters' => $filters,
            'operationalGroupsSchemaInstalled' => $this->safe(fn () => $this->repository->operationalGroupsSchemaInstalled(), false),
        ]);
    }

    public function rescuerGroupStore(Request $request): RedirectResponse
    {
        $this->ensureCanOperateWorksites();
        $data = [
            'event_uuid' => trim((string) $request->post('event_uuid', '')),
            'name' => trim((string) $request->post('name', '')),
            'code' => trim((string) $request->post('code', '')),
            'institution' => trim((string) $request->post('institution', '')),
            'leader_name' => trim((string) $request->post('leader_name', '')),
            'leader_phone' => trim((string) $request->post('leader_phone', '')),
            'specialty' => trim((string) $request->post('specialty', '')),
            'status' => trim((string) $request->post('status', 'disponible')),
            'notes' => trim((string) $request->post('notes', '')),
        ];

        try {
            $this->repository->createOperationalGroup($data, $this->access->userId());
        } catch (Throwable $exception) {
            $this->flashError($exception->getMessage());
            return $this->redirect('/emergency/rescuer/groups');
        }

        $this->flashSuccess('Grupo operativo registrado.');
        return $this->redirect('/emergency/rescuer/groups');
    }

    public function rescuerJobs(Request $request): Response
    {
        $this->ensureCanOperateWorksites();
        $filters = ['event_uuid' => trim((string) $request->get('event', ''))];
        $activity = $this->safe(fn () => $this->repository->worksiteActivity($filters), ['jobs' => [], 'extractions' => []]);

        return $this->render('worksite-activity', [
            'activity' => $activity,
            'worksites' => $this->safe(fn () => $this->repository->worksites(['event_uuid' => $filters['event_uuid']]), []),
            'events' => $this->safe(fn () => $this->repository->events(), []),
            'filters' => $filters,
            'selectedWorksiteUuid' => trim((string) $request->get('worksite', '')),
        ]);
    }

    public function rescuerExtractions(Request $request): Response
    {
        return $this->rescuerJobs($request);
    }

    public function rescuerQr(Request $request): Response
    {
        $this->ensureCanOperateWorksites();
        $filters = $this->worksiteFilters($request);

        return $this->render('worksite-qr', [
            'worksites' => $this->safe(fn () => $this->repository->worksites($filters), []),
            'events' => $this->safe(fn () => $this->repository->events(), []),
            'filters' => $filters,
        ]);
    }

    public function rescuerCheckInStore(Request $request): RedirectResponse
    {
        $this->ensureCanOperateWorksites();
        $uuid = trim((string) $request->post('worksite_uuid', ''));
        if ($uuid === '') {
            $this->flashError('Debe seleccionar un frente operativo.');
            return $this->redirect('/emergency/rescuer/check-ins');
        }

        $data = [
            'operational_group_id' => (int) $request->post('operational_group_id', 0),
            'team_name' => trim((string) $request->post('team_name', '')),
            'role_name' => trim((string) $request->post('role_name', '')),
            'notes' => trim((string) $request->post('notes', '')),
        ];
        if ((int) $data['operational_group_id'] <= 0 && $data['team_name'] === '') {
            $this->flashError('Debe seleccionar un grupo operativo o indicar persona/equipo.');
            return $this->redirect('/emergency/rescuer/check-ins');
        }

        try {
            $this->repository->checkInWorksite($uuid, $data, $this->access->userId());
        } catch (Throwable $exception) {
            $this->flashError($exception->getMessage());
            return $this->redirect('/emergency/rescuer/check-ins?worksite=' . rawurlencode($uuid));
        }
        $this->flashSuccess('Check-in registrado.');
        return $this->redirect('/emergency/rescuer/check-ins');
    }

    public function rescuerJobStore(Request $request): RedirectResponse
    {
        $this->ensureCanOperateWorksites();
        $uuid = trim((string) $request->post('worksite_uuid', ''));
        if ($uuid === '') {
            $this->flashError('Debe seleccionar un frente operativo.');
            return $this->redirect('/emergency/rescuer/jobs');
        }

        return $this->storeWorksiteJobFromRequest($request, $uuid, '/emergency/rescuer/jobs');
    }

    public function rescuerExtractionStore(Request $request): RedirectResponse
    {
        $this->ensureCanOperateWorksites();
        $uuid = trim((string) $request->post('worksite_uuid', ''));
        if ($uuid === '') {
            $this->flashError('Debe seleccionar un frente operativo.');
            return $this->redirect('/emergency/rescuer/jobs');
        }

        return $this->storeWorksiteExtractionFromRequest($request, $uuid, '/emergency/rescuer/jobs');
    }

    public function worksiteShow(string $uuid): Response
    {
        if (!$this->access->canOperateWorksites()) {
            throw ForbiddenException::forbidden('No tiene permisos para ver frentes de trabajo.');
        }

        $worksite = $this->repository->requireWorksite($uuid);

        return $this->render('worksite-show', [
            'worksite' => $worksite,
            'assignments' => $this->repository->assignmentsForWorksite((int) $worksite['id']),
            'activeAssignments' => $this->repository->activeAssignmentsForWorksite((int) $worksite['id']),
            'groups' => $this->repository->availableOperationalGroupsForWorksite((int) $worksite['id']),
            'jobs' => $this->repository->jobsForWorksite((int) $worksite['id']),
            'extractions' => $this->repository->extractionsForWorksite((int) $worksite['id']),
            'qrUrl' => '/emergency/worksites/' . $uuid . '/qr',
            'publicTraceUrl' => $this->worksiteTraceUrl($uuid),
        ]);
    }

    public function worksiteScan(string $uuid): Response
    {
        if (!$this->access->canOperateWorksites()) {
            throw ForbiddenException::forbidden('No tiene permisos para operar este frente.');
        }

        $worksite = $this->repository->requireWorksite($uuid);

        return $this->render('worksite-scan', [
            'worksite' => $worksite,
            'assignments' => $this->repository->assignmentsForWorksite((int) $worksite['id']),
            'activeAssignments' => $this->repository->activeAssignmentsForWorksite((int) $worksite['id']),
            'groups' => $this->repository->availableOperationalGroupsForWorksite((int) $worksite['id']),
            'jobs' => $this->repository->jobsForWorksite((int) $worksite['id']),
            'extractions' => $this->repository->extractionsForWorksite((int) $worksite['id']),
            'qrUrl' => '/emergency/worksites/' . $uuid . '/qr',
            'publicTraceUrl' => $this->worksiteTraceUrl($uuid),
        ]);
    }

    public function worksitePrint(string $uuid): Response
    {
        if (!$this->access->canOperateWorksites()) {
            throw ForbiddenException::forbidden('No tiene permisos para imprimir frentes de trabajo.');
        }

        $worksite = $this->repository->requireWorksite($uuid);

        return $this->render('worksite-print', [
            'worksite' => $worksite,
            'assignments' => $this->repository->assignmentsForWorksite((int) $worksite['id']),
            'jobs' => $this->repository->jobsForWorksite((int) $worksite['id']),
            'extractions' => $this->repository->extractionsForWorksite((int) $worksite['id']),
            'qrUrl' => '/emergency/worksites/' . $uuid . '/qr',
            'publicTraceUrl' => $this->worksiteTraceUrl($uuid),
        ]);
    }

    public function worksiteQr(string $uuid): Response
    {
        if (!$this->access->canOperateWorksites()) {
            throw ForbiddenException::forbidden('No tiene permisos para consultar este código.');
        }

        $this->repository->requireWorksite($uuid);
        $path = $this->worksiteQrCachePath($uuid);
        if (!is_file($path)) {
            $png = $this->fetchQrPng($this->worksiteTraceUrl($uuid));
            if ($png !== null) {
                $dir = dirname($path);
                if (!is_dir($dir)) {
                    mkdir($dir, 0755, true);
                }
                file_put_contents($path, $png);
            }
        }

        if (is_file($path)) {
            $contents = file_get_contents($path);
            if (is_string($contents)) {
                return new Response($contents, 200, ['Content-Type' => 'image/png', 'Cache-Control' => 'public, max-age=604800']);
            }
        }

        return new Response($this->fallbackQrSvg($uuid), 200, ['Content-Type' => 'image/svg+xml; charset=UTF-8']);
    }

    public function startWorksite(Request $request, string $uuid): RedirectResponse
    {
        if (!$this->access->canOperateWorksites()) {
            throw ForbiddenException::forbidden('No tiene permisos para abrir frentes de trabajo.');
        }

        try {
            $worksiteUuid = $this->repository->createOrGetWorksite($uuid, [
                'priority' => (string) $request->post('priority', 'normal'),
                'marking_code' => trim((string) $request->post('marking_code', '')),
                'notes' => trim((string) $request->post('notes', '')),
            ], $this->access->userId());
        } catch (Throwable $exception) {
            $this->flashError($exception->getMessage());
            return $this->redirect('/emergency/reports/' . $uuid);
        }

        $this->flashSuccess('Frente operativo disponible.');
        return $this->redirect('/emergency/worksites/' . $worksiteUuid);
    }

    public function worksiteCheckIn(Request $request, string $uuid): RedirectResponse
    {
        if (!$this->access->canOperateWorksites()) {
            throw ForbiddenException::forbidden('No tiene permisos para registrar check-in.');
        }

        $data = [
            'operational_group_id' => (int) $request->post('operational_group_id', 0),
            'team_name' => trim((string) $request->post('team_name', '')),
            'role_name' => trim((string) $request->post('role_name', '')),
            'notes' => trim((string) $request->post('notes', '')),
        ];
        if ((int) $data['operational_group_id'] <= 0 && $data['team_name'] === '') {
            $this->flashError('Debe seleccionar un grupo operativo o indicar persona/equipo.');
            return $this->redirect('/emergency/worksites/' . $uuid);
        }

        try {
            $this->repository->checkInWorksite($uuid, $data, $this->access->userId());
        } catch (Throwable $exception) {
            $this->flashError($exception->getMessage());
            return $this->redirect('/emergency/worksites/' . $uuid . '/scan');
        }
        $this->flashSuccess('Check-in registrado.');
        return $this->redirect('/emergency/worksites/' . $uuid . '/scan');
    }

    public function worksiteCheckOut(Request $request, string $uuid): RedirectResponse
    {
        if (!$this->access->canOperateWorksites()) {
            throw ForbiddenException::forbidden('No tiene permisos para registrar check-out.');
        }

        $assignmentId = (int) $request->post('assignment_id', 0);
        if ($assignmentId <= 0) {
            $this->flashError('Debe seleccionar un check-in activo.');
            return $this->redirect('/emergency/worksites/' . $uuid);
        }

        try {
            $this->repository->checkOutAssignment($uuid, $assignmentId, trim((string) $request->post('notes', '')), $this->access->userId());
        } catch (Throwable $exception) {
            $this->flashError($exception->getMessage());
            return $this->redirect('/emergency/worksites/' . $uuid . '/scan');
        }
        $this->flashSuccess('Check-out registrado.');
        return $this->redirect('/emergency/worksites/' . $uuid . '/scan');
    }

    public function worksiteJobStore(Request $request, string $uuid): RedirectResponse
    {
        if (!$this->access->canOperateWorksites()) {
            throw ForbiddenException::forbidden('No tiene permisos para registrar trabajos.');
        }

        return $this->storeWorksiteJobFromRequest($request, $uuid, '/emergency/worksites/' . $uuid);
    }

    public function worksiteExtractionStore(Request $request, string $uuid): RedirectResponse
    {
        if (!$this->access->canOperateWorksites()) {
            throw ForbiddenException::forbidden('No tiene permisos para registrar extracciones.');
        }

        return $this->storeWorksiteExtractionFromRequest($request, $uuid, '/emergency/worksites/' . $uuid);
    }

    private function storeWorksiteJobFromRequest(Request $request, string $uuid, string $redirectTo): RedirectResponse
    {
        $data = [
            'assignment_id' => (int) $request->post('assignment_id', 0),
            'job_type' => (string) $request->post('job_type', ''),
            'status' => (string) $request->post('status', 'planificado'),
            'description' => trim((string) $request->post('description', '')),
            'outcome' => trim((string) $request->post('outcome', '')),
        ];
        if (!array_key_exists($data['job_type'], EmergencyLabels::JOB_TYPES) || !array_key_exists($data['status'], EmergencyLabels::JOB_STATUSES) || $data['description'] === '') {
            $this->flashError('Debe completar tipo, estado y descripción del trabajo.');
            return $this->redirect($redirectTo);
        }

        $this->repository->addWorksiteJob($uuid, $data, $this->access->userId());
        $this->flashSuccess('Trabajo registrado.');
        return $this->redirect($redirectTo);
    }

    private function storeWorksiteExtractionFromRequest(Request $request, string $uuid, string $redirectTo): RedirectResponse
    {
        $data = [
            'assignment_id' => (int) $request->post('assignment_id', 0),
            'extraction_type' => (string) $request->post('extraction_type', ''),
            'person_reference' => trim((string) $request->post('person_reference', '')),
            'victim_condition' => trim((string) $request->post('victim_condition', '')),
            'destination' => trim((string) $request->post('destination', '')),
            'extracted_at' => trim((string) $request->post('extracted_at', '')),
            'notes' => trim((string) $request->post('notes', '')),
        ];
        if (!array_key_exists($data['extraction_type'], EmergencyLabels::EXTRACTION_TYPES)) {
            $this->flashError('Debe seleccionar un tipo de extracción válido.');
            return $this->redirect($redirectTo);
        }

        $this->repository->addWorksiteExtraction($uuid, $data, $this->access->userId());
        $this->flashSuccess('Extracción registrada.');
        return $this->redirect($redirectTo);
    }

    public function worksiteStatusUpdate(Request $request, string $uuid): RedirectResponse
    {
        if (!$this->access->canOperateWorksites()) {
            throw ForbiddenException::forbidden('No tiene permisos para actualizar el frente.');
        }

        try {
            $this->repository->updateWorksiteStatus($uuid, (string) $request->post('status', ''), $this->access->userId());
            $this->flashSuccess('Estado operativo actualizado.');
        } catch (Throwable $exception) {
            $this->flashError($exception->getMessage());
        }

        return $this->redirect('/emergency/worksites/' . $uuid);
    }

    public function events(): Response
    {
        if (!$this->access->canManageEvents()) {
            throw ForbiddenException::forbidden('No tiene permisos para gestionar eventos.');
        }
        return $this->render('events', ['events' => $this->repository->events()]);
    }

    public function eventCreate(): Response
    {
        if (!$this->access->canManageEvents()) {
            throw ForbiddenException::forbidden('No tiene permisos para crear eventos.');
        }
        return $this->render('event-form', ['event' => null, 'action' => '/emergency/events']);
    }

    public function eventStore(Request $request): RedirectResponse
    {
        if (!$this->access->canManageEvents()) {
            throw ForbiddenException::forbidden('No tiene permisos para crear eventos.');
        }
        $data = $this->eventPayload($request);
        $errors = $this->validateEventPayload($data);
        if ($errors !== []) {
            $this->rememberValidationState($data, ['default' => $errors]);
            $this->flashError('Revise los datos del evento.');
            return $this->redirect('/emergency/events/create');
        }
        try {
            $this->repository->createEvent($data, $this->access->userId());
        } catch (Throwable $exception) {
            $this->rememberValidationState($data, ['default' => ['general' => [$exception->getMessage()]]]);
            $this->flashError($exception->getMessage());
            return $this->redirect('/emergency/events/create');
        }
        $this->flashSuccess('Evento creado correctamente.');
        return $this->redirect('/emergency/events');
    }

    public function eventEdit(string $uuid): Response
    {
        if (!$this->access->canManageEvents()) {
            throw ForbiddenException::forbidden('No tiene permisos para editar eventos.');
        }
        $event = $this->repository->eventByUuid($uuid);
        if ($event === null) {
            throw ForbiddenException::forbidden('El evento no existe.');
        }
        return $this->render('event-form', ['event' => $event, 'action' => '/emergency/events/' . $uuid]);
    }

    public function eventUpdate(Request $request, string $uuid): RedirectResponse
    {
        if (!$this->access->canManageEvents()) {
            throw ForbiddenException::forbidden('No tiene permisos para editar eventos.');
        }
        $data = $this->eventPayload($request);
        $errors = $this->validateEventPayload($data);
        if ($errors !== []) {
            $this->rememberValidationState($data, ['default' => $errors]);
            $this->flashError('Revise los datos del evento.');
            return $this->redirect('/emergency/events/' . $uuid . '/edit');
        }
        try {
            $this->repository->updateEvent($uuid, $data, $this->access->userId());
        } catch (Throwable $exception) {
            $this->rememberValidationState($data, ['default' => ['general' => [$exception->getMessage()]]]);
            $this->flashError($exception->getMessage());
            return $this->redirect('/emergency/events/' . $uuid . '/edit');
        }
        $this->flashSuccess('Evento actualizado correctamente.');
        return $this->redirect('/emergency/events');
    }

    public function eventActivate(string $uuid): RedirectResponse { return $this->setEventStatus($uuid, 'activo', 'Evento activado correctamente.'); }
    public function eventClose(string $uuid): RedirectResponse { return $this->setEventStatus($uuid, 'cerrado', 'Evento cerrado correctamente.'); }
    public function eventArchive(string $uuid): RedirectResponse { return $this->setEventStatus($uuid, 'archivado', 'Evento archivado correctamente.'); }

    public function roster(): Response
    {
        if (!$this->access->canManageRoster()) {
            throw ForbiddenException::forbidden('No tiene permisos para gestionar roster.');
        }
        return $this->render('roster', ['users' => $this->repository->usersForRoster()]);
    }

    public function promoteRescuer(int $id): RedirectResponse
    {
        if (!$this->access->canManageRoster()) {
            throw ForbiddenException::forbidden('No tiene permisos para promover usuarios.');
        }
        if ($id === $this->access->userId()) {
            $this->flashError('No se permite autopromoción operativa.');
            return $this->redirect('/emergency/users/roster');
        }
        $this->repository->promoteRescuer($id, $this->access->userId());
        $this->flashSuccess('Usuario promovido a Rescatista correctamente.');
        return $this->redirect('/emergency/users/roster');
    }

    public function updateEmergencyProfile(Request $request, int $id): RedirectResponse
    {
        if (!$this->access->canManageRoster()) {
            throw ForbiddenException::forbidden('No tiene permisos para actualizar perfiles.');
        }
        if ($id === $this->access->userId() && (string) $request->post('user_type', '') !== $this->access->type()) {
            $this->flashError('No se permite autopromoción operativa.');
            return $this->redirect('/emergency/users/roster');
        }
        $this->repository->updateProfile($id, $request->getAllPost(), $this->access->userId());
        $this->flashSuccess('Perfil operativo actualizado correctamente.');
        return $this->redirect('/emergency/users/roster');
    }

    /** @return array{event_uuid:string,status:string} */
    private function worksiteFilters(Request $request): array
    {
        return [
            'event_uuid' => trim((string) $request->get('event', '')),
            'status' => trim((string) $request->get('status', '')),
        ];
    }

    private function ensureCanOperateWorksites(): void
    {
        if (!$this->access->canOperateWorksites()) {
            throw ForbiddenException::forbidden('El área operativa requiere perfil Rescatista o IM Roster.');
        }
    }

    /** @param array<string,mixed> $data */
    private function render(string $view, array $data = []): Response
    {
        $installed = $this->safe(fn () => $this->repository->installed(), false);
        $profileComplete = $this->safe(fn () => $this->repository->profileComplete($this->access->profile()), false);
        $tileUrl = $this->mapTileUrl();
        $reverseGeocodeUrl = $this->mapReverseGeocodeUrl();
        $geocodeUrl = $this->mapGeocodeUrl();
        $navigationModelData = (new EmergencyNavigationContext($this->repository, $this->access))
            ->apply((array) ($data['navigation_model_data'] ?? []));

        $response = $this->view('emergencymapping.' . $view, array_merge([
            'title' => 'SIR-EC',
            'pageTitle' => 'SIR-EC',
            'surface_context' => 'emergency',
            'surface_page' => 'emergency',
            'navigation_model' => 'application',
            'navigation_model_data' => $navigationModelData,
            'styles' => [
                '/assets/vendor/leaflet/leaflet.css',
            ],
            'scripts' => [
                ['src' => '/assets/vendor/leaflet/leaflet.js', 'defer' => true],
            ],
            'page_header' => [
                'eyebrow' => 'SIR-EC',
                'title' => 'Sistema de Información y Registro de Edificios Colapsados',
                'description' => 'Registro, mapa operativo y validación de estructuras afectadas durante emergencias.',
            ],
            'breadcrumb_items' => [
                ['label' => 'SIR-EC', 'href' => '/emergency', 'is_active' => $view === 'dashboard'],
            ],
            'has_breadcrumbs' => true,
            'installed' => $installed,
            'operationalMapSchemaInstalled' => $this->safe(fn () => $this->repository->operationalMapSchemaInstalled(), false),
            'operationalWorkflowSchemaInstalled' => $this->safe(fn () => $this->repository->operationalWorkflowSchemaInstalled(), false),
            'operationalGroupsSchemaInstalled' => $this->safe(fn () => $this->repository->operationalGroupsSchemaInstalled(), false),
            'mapTileUrl' => $tileUrl,
            'mapTileAttribution' => $this->mapTileAttribution(),
            'mapReverseGeocodeUrl' => $reverseGeocodeUrl,
            'mapGeocodeUrl' => $geocodeUrl,
            'csrfField' => TrustedHtml::fromString(CsrfProtection::getInstance()->getTokenField()),
            'labels' => [
                'types' => EmergencyLabels::TYPES,
                'eventStatuses' => EmergencyLabels::EVENT_STATUSES,
                'conditions' => EmergencyLabels::CONDITIONS,
                'reportStatuses' => EmergencyLabels::REPORT_STATUSES,
                'userTypes' => EmergencyLabels::USER_TYPES,
                'worksiteStatuses' => EmergencyLabels::WORKSITE_STATUSES,
                'worksitePriorities' => EmergencyLabels::WORKSITE_PRIORITIES,
                'assignmentStatuses' => EmergencyLabels::ASSIGNMENT_STATUSES,
                'groupStatuses' => EmergencyLabels::GROUP_STATUSES,
                'jobTypes' => EmergencyLabels::JOB_TYPES,
                'jobStatuses' => EmergencyLabels::JOB_STATUSES,
                'extractionTypes' => EmergencyLabels::EXTRACTION_TYPES,
            ],
            'access' => [
                'type' => $this->access->type(),
                'canViewAllReports' => $this->access->canViewAllReports(),
                'canValidateField' => $this->access->canValidateField(),
                'canValidateOfficial' => $this->access->canValidateOfficial(),
                'canManageEvents' => $this->access->canManageEvents(),
                'canManageRoster' => $this->access->canManageRoster(),
                'canOperateWorksites' => $this->access->canOperateWorksites(),
            ],
        ], $data))->setAttribute('permissions_policy', 'camera=(self), microphone=(), geolocation=(self)');

        $tileSource = $this->cspSourceFromUrl($tileUrl);
        if ($tileSource !== '') {
            $response->setAttribute('csp_img_sources', [$tileSource]);
        }
        $reverseGeocodeSource = $this->cspSourceFromUrl($reverseGeocodeUrl);
        $geocodeSource = $this->cspSourceFromUrl($geocodeUrl);
        $connectSources = array_values(array_unique(array_filter([$reverseGeocodeSource, $geocodeSource])));
        if ($connectSources !== []) {
            $response->setAttribute('csp_connect_sources', $connectSources);
        }

        return $response;
    }

    private function handleValidation(Request $request, string $uuid, string $level): RedirectResponse
    {
        try {
            $this->repository->validateReport(
                $uuid,
                $this->access->userId(),
                $this->access->type(),
                $level,
                (string) $request->post('result', ''),
                trim((string) $request->post('comments', ''))
            );
        } catch (Throwable $exception) {
            $this->flashError($exception->getMessage());
            return $this->redirect('/emergency/reports/' . $uuid);
        }
        $this->flashSuccess($level === 'oficial' ? 'Registro validado oficialmente correctamente.' : 'Registro validado en campo correctamente.');
        return $this->redirect('/emergency/reports/' . $uuid);
    }

    private function setEventStatus(string $uuid, string $status, string $message): RedirectResponse
    {
        if (!$this->access->canManageEvents()) {
            throw ForbiddenException::forbidden('No tiene permisos para modificar eventos.');
        }
        $this->repository->setEventStatus($uuid, $status, $this->access->userId());
        $this->flashSuccess($message);
        return $this->redirect('/emergency/events');
    }

    private function storeIdentitySelfie(Request $request, string $existingPath): string
    {
        $file = $request->file('identity_selfie');
        if ($file === null) {
            if ($existingPath !== '') {
                return $existingPath;
            }

            throw new \RuntimeException('Debe tomar o cargar una selfie de identificación.');
        }

        $mime = strtolower($file->getMimeType());
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw new \RuntimeException('La selfie debe ser una imagen JPG, PNG o WEBP.');
        }
        if ($file->getSize() > 5 * 1024 * 1024) {
            throw new \RuntimeException('La selfie no debe superar 5 MB.');
        }

        return $file->store('sir-ec-identities');
    }

    /** @return array<string,mixed> */
    private function reportPayload(Request $request): array
    {
        return [
            'emergency_event_id' => (int) $request->post('emergency_event_id', 0),
            'structure_condition' => (string) $request->post('structure_condition', ''),
            'latitude' => (string) $request->post('latitude', ''),
            'longitude' => (string) $request->post('longitude', ''),
            'location_accuracy_meters' => (string) $request->post('location_accuracy_meters', ''),
            'location_source' => (string) $request->post('location_source', ''),
            'address_text' => trim((string) $request->post('address_text', '')),
            'reference_text' => trim((string) $request->post('reference_text', '')),
            'notes' => trim((string) $request->post('notes', '')),
            'has_trapped_people' => $request->post('has_trapped_people', '0') === '1',
            'alive_confirmed' => $request->post('alive_confirmed', '0') === '1',
            'deceased_confirmed' => $request->post('deceased_confirmed', '0') === '1',
            'alive_confirmed_count' => trim((string) $request->post('alive_confirmed_count', '')),
            'deceased_confirmed_count' => trim((string) $request->post('deceased_confirmed_count', '')),
            'reporter_identification' => trim((string) $request->post('reporter_identification', '')),
            'reporter_phone' => trim((string) $request->post('reporter_phone', '')),
        ];
    }

    /** @param array<string,mixed> $data @return array<string,list<string>> */
    private function validateReportPayload(array $data): array
    {
        $errors = [];
        if ((int) $data['emergency_event_id'] <= 0) { $errors['emergency_event_id'][] = 'Debe seleccionar un evento activo.'; }
        if (!array_key_exists((string) $data['structure_condition'], EmergencyLabels::CONDITIONS)) { $errors['structure_condition'][] = 'Debe seleccionar el estado de la estructura.'; }
        if (!$this->validDecimal((string) $data['latitude'], -90, 90)) { $errors['latitude'][] = 'Debe seleccionar una latitud válida en el mapa.'; }
        if (!$this->validDecimal((string) $data['longitude'], -180, 180)) { $errors['longitude'][] = 'Debe seleccionar una longitud válida en el mapa.'; }
        if (!in_array((string) $data['location_source'], ['gps', 'map_pick', 'manual_adjusted'], true)) { $errors['location_source'][] = 'Debe confirmar la fuente de ubicación.'; }
        if ((string) $data['reporter_identification'] === '') { $errors['reporter_identification'][] = 'Debe ingresar la identificación de quien realiza el registro.'; }
        if ((string) $data['reporter_phone'] === '') { $errors['reporter_phone'][] = 'Debe ingresar el teléfono de quien realiza el registro.'; }
        foreach (['alive_confirmed_count', 'deceased_confirmed_count'] as $field) {
            if ($data[$field] !== '' && (!ctype_digit((string) $data[$field]) || (int) $data[$field] <= 0)) {
                $errors[$field][] = 'La cantidad debe ser un número entero positivo.';
            }
        }
        if (empty($data['has_trapped_people']) && (!empty($data['alive_confirmed']) || !empty($data['deceased_confirmed']))) {
            $errors['has_trapped_people'][] = 'No se permite confirmar personas si primero no indica que hay personas atrapadas.';
        }
        return $errors;
    }

    /** @return array<string,string> */
    private function eventPayload(Request $request): array
    {
        return [
            'name' => trim((string) $request->post('name', '')),
            'emergency_type' => (string) $request->post('emergency_type', ''),
            'status' => (string) $request->post('status', 'borrador'),
            'description' => trim((string) $request->post('description', '')),
            'country' => trim((string) $request->post('country', 'Panama')),
            'province' => trim((string) $request->post('province', '')),
            'district' => trim((string) $request->post('district', '')),
            'corregimiento' => trim((string) $request->post('corregimiento', '')),
            'operational_latitude' => trim((string) $request->post('operational_latitude', '')),
            'operational_longitude' => trim((string) $request->post('operational_longitude', '')),
            'operational_zoom' => trim((string) $request->post('operational_zoom', '')),
            'operational_address' => trim((string) $request->post('operational_address', '')),
            'started_at' => trim((string) $request->post('started_at', '')),
            'ended_at' => trim((string) $request->post('ended_at', '')),
        ];
    }

    /** @param array<string,string> $data @return array<string,list<string>> */
    private function validateEventPayload(array $data): array
    {
        $errors = [];
        if ($data['name'] === '') { $errors['name'][] = 'El nombre del evento es obligatorio.'; }
        if (!array_key_exists($data['emergency_type'], EmergencyLabels::TYPES)) { $errors['emergency_type'][] = 'Tipo de emergencia inválido.'; }
        if (!array_key_exists($data['status'], EmergencyLabels::EVENT_STATUSES)) { $errors['status'][] = 'Estado de evento inválido.'; }
        if ($data['started_at'] !== '' && strtotime($data['started_at']) === false) { $errors['started_at'][] = 'Fecha de inicio inválida.'; }
        if ($data['ended_at'] !== '' && strtotime($data['ended_at']) === false) { $errors['ended_at'][] = 'Fecha de cierre inválida.'; }
        if ($data['operational_latitude'] !== '' && !$this->validDecimal($data['operational_latitude'], -90, 90)) { $errors['operational_latitude'][] = 'Latitud operativa inválida.'; }
        if ($data['operational_longitude'] !== '' && !$this->validDecimal($data['operational_longitude'], -180, 180)) { $errors['operational_longitude'][] = 'Longitud operativa inválida.'; }
        if (($data['operational_latitude'] === '') !== ($data['operational_longitude'] === '')) { $errors['operational_latitude'][] = 'Debe definir latitud y longitud operativas juntas.'; }
        if ($data['operational_zoom'] !== '' && (!ctype_digit($data['operational_zoom']) || (int) $data['operational_zoom'] < 3 || (int) $data['operational_zoom'] > 19)) { $errors['operational_zoom'][] = 'Zoom operativo inválido.'; }
        if (
            $data['started_at'] !== ''
            && $data['ended_at'] !== ''
            && strtotime($data['started_at']) !== false
            && strtotime($data['ended_at']) !== false
            && strtotime($data['ended_at']) < strtotime($data['started_at'])
        ) {
            $errors['ended_at'][] = 'ended_at debe ser mayor o igual a started_at.';
        }
        return $errors;
    }

    /** @return array<string,string> */
    private function filters(Request $request): array
    {
        return [
            'event_uuid' => trim((string) $request->get('event', '')),
            'status' => trim((string) $request->get('status', '')),
            'condition' => trim((string) $request->get('condition', '')),
            'trapped' => trim((string) $request->get('trapped', '')),
        ];
    }

    private function validDecimal(string $value, float $min, float $max): bool
    {
        if ($value === '' || !is_numeric($value)) {
            return false;
        }
        $number = (float) $value;
        return $number >= $min && $number <= $max;
    }

    /** @template T @param callable():T $callback @param T $fallback @return T */
    private function safe(callable $callback, mixed $fallback): mixed
    {
        try { return $callback(); } catch (Throwable) { return $fallback; }
    }

    private function mapTileUrl(): string
    {
        $env = defined('GET_ENV_VAR') && is_array(GET_ENV_VAR) ? GET_ENV_VAR : [];
        $url = trim((string) ($env['EMERGENCY_MAP_TILE_URL'] ?? getenv('EMERGENCY_MAP_TILE_URL') ?: ''));

        return $url !== '' ? $url : 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
    }

    private function mapTileAttribution(): string
    {
        $env = defined('GET_ENV_VAR') && is_array(GET_ENV_VAR) ? GET_ENV_VAR : [];
        $attribution = trim((string) ($env['EMERGENCY_MAP_TILE_ATTRIBUTION'] ?? getenv('EMERGENCY_MAP_TILE_ATTRIBUTION') ?: ''));

        return $attribution;
    }

    private function mapReverseGeocodeUrl(): string
    {
        $env = defined('GET_ENV_VAR') && is_array(GET_ENV_VAR) ? GET_ENV_VAR : [];
        $url = trim((string) ($env['EMERGENCY_MAP_REVERSE_GEOCODE_URL'] ?? getenv('EMERGENCY_MAP_REVERSE_GEOCODE_URL') ?: ''));

        return $url !== ''
            ? $url
            : 'https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat={lat}&lon={lng}&zoom=18&addressdetails=1';
    }

    private function mapGeocodeUrl(): string
    {
        $env = defined('GET_ENV_VAR') && is_array(GET_ENV_VAR) ? GET_ENV_VAR : [];
        $url = trim((string) ($env['EMERGENCY_MAP_GEOCODE_URL'] ?? getenv('EMERGENCY_MAP_GEOCODE_URL') ?: ''));

        return $url !== ''
            ? $url
            : 'https://nominatim.openstreetmap.org/search?format=jsonv2&q={query}&limit=1&addressdetails=1';
    }

    /** @return array{z:int,x:int,y:int}|null */
    private function resolveTileCoordinates(int|string $z, int|string $x, int|string $y): ?array
    {
        foreach ([$z, $x, $y] as $value) {
            if (!ctype_digit((string) $value)) {
                return null;
            }
        }

        $z = (int) $z;
        $x = (int) $x;
        $y = (int) $y;
        if ($z < 0 || $z > 19) {
            return null;
        }

        $max = (2 ** $z) - 1;
        if ($x < 0 || $x > $max || $y < 0 || $y > $max) {
            return null;
        }

        return ['z' => $z, 'x' => $x, 'y' => $y];
    }

    private function tileCachePath(int $z, int $x, int $y): string
    {
        return implode(DS, [PD, 'boot-core', 'storage', 'emergency-map-tiles', (string) $z, (string) $x, $y . '.png']);
    }

    private function fetchTile(int $z, int $x, int $y): ?string
    {
        $env = defined('GET_ENV_VAR') && is_array(GET_ENV_VAR) ? GET_ENV_VAR : [];
        $upstream = trim((string) ($env['EMERGENCY_MAP_TILE_UPSTREAM'] ?? getenv('EMERGENCY_MAP_TILE_UPSTREAM') ?: ''));
        $upstream = $upstream !== '' ? $upstream : 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
        $url = str_replace(['{z}', '{x}', '{y}'], [(string) $z, (string) $x, (string) $y], $upstream);

        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => 2,
                'header' => "User-Agent: SIR-EC-Catalyst/1.0\r\nAccept: image/png,image/*;q=0.8,*/*;q=0.5\r\n",
            ],
        ]);

        $contents = @file_get_contents($url, false, $context);
        return is_string($contents) && $contents !== '' ? $contents : null;
    }

    private function worksiteTraceUrl(string $uuid): string
    {
        $env = defined('GET_ENV_VAR') && is_array(GET_ENV_VAR) ? GET_ENV_VAR : [];
        $base = trim((string) ($env['APP_URL'] ?? getenv('APP_URL') ?: ''));
        $base = $base !== '' ? rtrim($base, '/') : 'https://sir-ec.dock';

        return $base . '/emergency/worksites/' . rawurlencode($uuid) . '/scan';
    }

    private function worksiteQrCachePath(string $uuid): string
    {
        return implode(DS, [PD, 'boot-core', 'storage', 'emergency-worksite-qr', preg_replace('/[^A-Za-z0-9-]/', '', $uuid) . '-scan.png']);
    }

    private function fetchQrPng(string $text): ?string
    {
        $url = 'https://api.qrserver.com/v1/create-qr-code/?size=280x280&data=' . rawurlencode($text);
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => 3,
                'header' => "User-Agent: SIR-EC-Catalyst/1.0\r\nAccept: image/png,image/*;q=0.8,*/*;q=0.5\r\n",
            ],
        ]);

        $contents = @file_get_contents($url, false, $context);
        return is_string($contents) && str_starts_with($contents, "\x89PNG") ? $contents : null;
    }

    private function fallbackQrSvg(string $uuid): string
    {
        $safe = htmlspecialchars($uuid, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return '<svg xmlns="http://www.w3.org/2000/svg" width="280" height="280" viewBox="0 0 280 280" role="img" aria-label="Código operativo">'
            . '<rect width="280" height="280" fill="#fff"/>'
            . '<rect x="16" y="16" width="248" height="248" fill="none" stroke="#111827" stroke-width="6"/>'
            . '<text x="140" y="125" text-anchor="middle" font-family="Arial, sans-serif" font-size="18" font-weight="700" fill="#111827">SIN QR</text>'
            . '<text x="140" y="154" text-anchor="middle" font-family="Arial, sans-serif" font-size="11" fill="#111827">Use el código del frente</text>'
            . '<text x="140" y="178" text-anchor="middle" font-family="Arial, sans-serif" font-size="9" fill="#374151">' . $safe . '</text>'
            . '</svg>';
    }

    private function cspSourceFromUrl(string $url): string
    {
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $port = parse_url($url, PHP_URL_PORT);

        if (($scheme !== 'https' && $scheme !== 'http') || $host === '') {
            return '';
        }

        return $scheme . '://' . $host . (is_int($port) ? ':' . $port : '');
    }

    private function ensureInstalled(): void
    {
        if (!$this->repository->installed()) {
            throw ForbiddenException::forbidden('Debe ejecutar la migración SIR-EC antes de usar el módulo.');
        }
    }

    private function flashSuccess(string $message): void { FlashMessage::getInstance()->success($message); }
    private function flashError(string $message): void { FlashMessage::getInstance()->error($message); }
}
