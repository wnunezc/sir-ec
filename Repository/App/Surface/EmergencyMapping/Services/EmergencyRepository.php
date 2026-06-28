<?php

declare(strict_types=1);

namespace App\Surface\EmergencyMapping\Services;

use Catalyst\Framework\Database\Connection;
use Catalyst\Framework\Database\DatabaseManager;
use Catalyst\Framework\Tenancy\TenancyManager;
use Throwable;

final class EmergencyRepository
{
    private Connection $connection;

    public function __construct()
    {
        $this->connection = DatabaseManager::getInstance()->connection();
    }

    public function installed(): bool
    {
        try {
            return $this->tableExists('emergency_events')
                && $this->tableExists('structure_reports')
                && $this->tableExists('user_emergency_profiles')
                && $this->tableExists('structure_report_validations');
        } catch (Throwable) {
            return false;
        }
    }

    public function operationalMapSchemaInstalled(): bool
    {
        try {
            return $this->tableExists('emergency_events')
                && $this->columnExists('emergency_events', 'operational_latitude')
                && $this->columnExists('emergency_events', 'operational_longitude')
                && $this->columnExists('emergency_events', 'operational_zoom')
                && $this->columnExists('emergency_events', 'operational_address');
        } catch (Throwable) {
            return false;
        }
    }

    public function identityProfileSchemaInstalled(): bool
    {
        try {
            return $this->tableExists('user_emergency_profiles')
                && $this->columnExists('user_emergency_profiles', 'identity_selfie_path')
                && $this->columnExists('user_emergency_profiles', 'identity_verified_at');
        } catch (Throwable) {
            return false;
        }
    }

    public function operationalWorkflowSchemaInstalled(): bool
    {
        try {
            return $this->tableExists('emergency_worksites')
                && $this->tableExists('emergency_worksite_assignments')
                && $this->tableExists('emergency_worksite_jobs')
                && $this->tableExists('emergency_worksite_extractions');
        } catch (Throwable) {
            return false;
        }
    }

    public function operationalGroupsSchemaInstalled(): bool
    {
        try {
            return $this->tableExists('emergency_operational_groups')
                && $this->tableExists('emergency_operational_group_members')
                && $this->columnExists('emergency_worksite_assignments', 'operational_group_id')
                && $this->columnExists('emergency_worksite_assignments', 'checked_out_by');
        } catch (Throwable) {
            return false;
        }
    }

    public function tableExists(string $table): bool
    {
        $row = $this->connection->selectOne(
            'SELECT 1
             FROM information_schema.tables
             WHERE table_schema = DATABASE()
               AND table_name = :table
             LIMIT 1',
            [':table' => $table]
        );

        return $row !== null;
    }

    public function columnExists(string $table, string $column): bool
    {
        $row = $this->connection->selectOne(
            'SELECT 1
             FROM information_schema.columns
             WHERE table_schema = DATABASE()
               AND table_name = :table
               AND column_name = :column
             LIMIT 1',
            [':table' => $table, ':column' => $column]
        );

        return $row !== null;
    }

    public function tenantId(): int
    {
        return (int) (TenancyManager::getInstance()->resolveCurrentTenant()['tenant_id'] ?? 1);
    }

    /** @return array<string,mixed>|null */
    public function profile(int $userId): ?array
    {
        if ($userId <= 0 || !$this->tableExists('user_emergency_profiles')) {
            return null;
        }

        return $this->connection->selectOne(
            'SELECT * FROM user_emergency_profiles WHERE tenant_id = ? AND user_id = ? LIMIT 1',
            [$this->tenantId(), $userId]
        );
    }

    /** @return array<string,mixed> */
    public function ensureProfile(int $userId, string $defaultType = 'civil'): array
    {
        $existing = $this->profile($userId);
        if ($existing !== null) {
            return $existing;
        }

        if (!$this->tableExists('user_emergency_profiles')) {
            return ['user_id' => $userId, 'user_type' => $defaultType, 'identification' => '', 'phone' => ''];
        }

        $now = date('Y-m-d H:i:s');
        $this->connection->insert('user_emergency_profiles', [
            'tenant_id' => $this->tenantId(),
            'user_id' => $userId,
            'user_type' => $defaultType,
            'identification' => null,
            'phone' => null,
            'identity_selfie_path' => null,
            'identity_verified_at' => null,
            'institution' => null,
            'position_title' => null,
            'accreditation_code' => null,
            'is_active' => 1,
            'created_by' => $userId,
            'updated_by' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $this->profile($userId) ?? ['user_id' => $userId, 'user_type' => $defaultType];
    }

    /** @param array<string,mixed> $profile */
    public function profileComplete(array $profile): bool
    {
        return trim((string) ($profile['identification'] ?? '')) !== ''
            && trim((string) ($profile['phone'] ?? '')) !== ''
            && trim((string) ($profile['identity_selfie_path'] ?? '')) !== ''
            && trim((string) ($profile['identity_verified_at'] ?? '')) !== ''
            && (int) ($profile['is_active'] ?? 1) === 1;
    }

    /** @return list<array<string,mixed>> */
    public function activeEvents(): array
    {
        if (!$this->installed()) {
            return [];
        }

        return $this->connection->select(
            'SELECT * FROM emergency_events WHERE tenant_id = ? AND status = ? ORDER BY started_at DESC, created_at DESC',
            [$this->tenantId(), 'activo']
        );
    }

    /** @return list<array<string,mixed>> */
    public function events(): array
    {
        if (!$this->installed()) {
            return [];
        }

        return $this->connection->select(
            'SELECT * FROM emergency_events WHERE tenant_id = ? ORDER BY created_at DESC',
            [$this->tenantId()]
        );
    }

    /** @return array<string,mixed>|null */
    public function eventByUuid(string $uuid): ?array
    {
        if (!$this->installed()) {
            return null;
        }

        return $this->connection->selectOne(
            'SELECT * FROM emergency_events WHERE tenant_id = ? AND uuid = ? LIMIT 1',
            [$this->tenantId(), $uuid]
        );
    }

    /** @return array<string,mixed>|null */
    public function eventById(int $id): ?array
    {
        if (!$this->installed()) {
            return null;
        }

        return $this->connection->selectOne(
            'SELECT * FROM emergency_events WHERE tenant_id = ? AND id = ? LIMIT 1',
            [$this->tenantId(), $id]
        );
    }

    /** @return array<string,int> */
    public function stats(): array
    {
        $empty = [
            'total' => 0,
            'pendiente' => 0,
            'validado_campo' => 0,
            'validado_oficial' => 0,
            'requiere_revision' => 0,
            'rechazado' => 0,
            'estructura_colapsada' => 0,
            'dano_visible' => 0,
            'normal' => 0,
            'trapped' => 0,
        ];
        if (!$this->installed()) {
            return $empty;
        }

        $row = $this->connection->selectOne(
            'SELECT COUNT(*) total,
                SUM(status = "pendiente") pendiente,
                SUM(status = "validado_campo") validado_campo,
                SUM(status = "validado_oficial") validado_oficial,
                SUM(status = "requiere_revision") requiere_revision,
                SUM(status = "rechazado") rechazado,
                SUM(structure_condition = "estructura_colapsada") estructura_colapsada,
                SUM(structure_condition = "dano_visible") dano_visible,
                SUM(structure_condition = "normal") normal,
                SUM(has_trapped_people = 1) trapped
             FROM structure_reports WHERE tenant_id = ?',
            [$this->tenantId()]
        ) ?? [];

        foreach ($empty as $key => $value) {
            $empty[$key] = (int) ($row[$key] ?? 0);
        }
        return $empty;
    }

    /** @param array<string,mixed> $filters @return list<array<string,mixed>> */
    public function reports(array $filters = [], ?int $reportedBy = null, int $limit = 100): array
    {
        if (!$this->installed()) {
            return [];
        }

        $where = ['r.tenant_id = ?'];
        $params = [$this->tenantId()];

        if ($reportedBy !== null) {
            $where[] = 'r.reported_by = ?';
            $params[] = $reportedBy;
        }
        if (!empty($filters['event_uuid'])) {
            $where[] = 'e.uuid = ?';
            $params[] = (string) $filters['event_uuid'];
        }
        if (!empty($filters['status'])) {
            $where[] = 'r.status = ?';
            $params[] = (string) $filters['status'];
        }
        if (!empty($filters['condition'])) {
            $where[] = 'r.structure_condition = ?';
            $params[] = (string) $filters['condition'];
        }
        if (($filters['trapped'] ?? '') !== '') {
            $where[] = 'r.has_trapped_people = ?';
            $params[] = ((string) $filters['trapped'] === '1') ? 1 : 0;
        }

        $limit = max(1, min(500, $limit));

        return $this->connection->select(
            'SELECT r.*, e.name AS event_name, e.uuid AS event_uuid, e.status AS event_status
             FROM structure_reports r
             INNER JOIN emergency_events e ON e.id = r.emergency_event_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY r.created_at DESC
             LIMIT ' . $limit,
            $params
        );
    }

    /** @return array<string,mixed>|null */
    public function reportByUuid(string $uuid): ?array
    {
        if (!$this->installed()) {
            return null;
        }

        return $this->connection->selectOne(
            'SELECT r.*, e.name AS event_name, e.uuid AS event_uuid, e.status AS event_status,
                    e.emergency_type, e.country, e.province, e.district, e.corregimiento
             FROM structure_reports r
             INNER JOIN emergency_events e ON e.id = r.emergency_event_id
             WHERE r.tenant_id = ? AND r.uuid = ? LIMIT 1',
            [$this->tenantId(), $uuid]
        );
    }

    /** @return list<array<string,mixed>> */
    public function validationsForReport(int $reportId): array
    {
        if (!$this->installed()) {
            return [];
        }

        return $this->connection->select(
            'SELECT * FROM structure_report_validations WHERE tenant_id = ? AND structure_report_id = ? ORDER BY created_at DESC',
            [$this->tenantId(), $reportId]
        );
    }

    /** @param array<string,mixed> $data */
    public function createReport(array $data, int $userId, string $userType): string
    {
        $event = $this->eventById((int) ($data['emergency_event_id'] ?? 0));
        if ($event === null || (string) $event['status'] !== 'activo') {
            throw new \InvalidArgumentException('La emergencia seleccionada no está activa para nuevos registros.');
        }

        $uuid = $this->uuid();
        $now = date('Y-m-d H:i:s');
        $hasTrapped = !empty($data['has_trapped_people']) ? 1 : 0;
        $alive = $hasTrapped && !empty($data['alive_confirmed']) ? 1 : 0;
        $deceased = $hasTrapped && !empty($data['deceased_confirmed']) ? 1 : 0;

        $this->connection->insert('structure_reports', [
            'tenant_id' => $this->tenantId(),
            'uuid' => $uuid,
            'emergency_event_id' => (int) $data['emergency_event_id'],
            'reported_by' => $userId,
            'reporter_user_type' => $userType,
            'reporter_identification' => (string) $data['reporter_identification'],
            'reporter_phone' => (string) $data['reporter_phone'],
            'structure_condition' => (string) $data['structure_condition'],
            'status' => 'pendiente',
            'latitude' => (string) $data['latitude'],
            'longitude' => (string) $data['longitude'],
            'location_accuracy_meters' => ($data['location_accuracy_meters'] ?? '') !== '' ? (string) $data['location_accuracy_meters'] : null,
            'location_source' => (string) $data['location_source'],
            'address_text' => $data['address_text'] !== '' ? (string) $data['address_text'] : null,
            'reference_text' => $data['reference_text'] !== '' ? (string) $data['reference_text'] : null,
            'notes' => $data['notes'] !== '' ? (string) $data['notes'] : null,
            'has_trapped_people' => $hasTrapped,
            'alive_confirmed' => $alive,
            'deceased_confirmed' => $deceased,
            'alive_confirmed_count' => ($data['alive_confirmed_count'] ?? '') !== '' ? (int) $data['alive_confirmed_count'] : null,
            'deceased_confirmed_count' => ($data['deceased_confirmed_count'] ?? '') !== '' ? (int) $data['deceased_confirmed_count'] : null,
            'created_by' => $userId,
            'updated_by' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $uuid;
    }

    /** @param array<string,mixed> $data */
    public function createEvent(array $data, int $userId): string
    {
        $this->requireOperationalMapSchema();

        $uuid = $this->uuid();
        $now = date('Y-m-d H:i:s');
        $payload = [
            'tenant_id' => $this->tenantId(),
            'uuid' => $uuid,
            'name' => (string) $data['name'],
            'emergency_type' => (string) $data['emergency_type'],
            'status' => (string) ($data['status'] ?? 'borrador'),
            'description' => $data['description'] !== '' ? (string) $data['description'] : null,
            'country' => $data['country'] !== '' ? (string) $data['country'] : null,
            'province' => $data['province'] !== '' ? (string) $data['province'] : null,
            'district' => $data['district'] !== '' ? (string) $data['district'] : null,
            'corregimiento' => $data['corregimiento'] !== '' ? (string) $data['corregimiento'] : null,
            'started_at' => $this->dateTimeOrNull((string) $data['started_at']),
            'ended_at' => $this->dateTimeOrNull((string) $data['ended_at']),
            'created_by' => $userId,
            'updated_by' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ];
        $this->appendOperationalMapPayload($payload, $data);
        $this->connection->insert('emergency_events', $payload);

        return $uuid;
    }

    /** @param array<string,mixed> $data */
    public function updateEvent(string $uuid, array $data, int $userId): void
    {
        $this->requireOperationalMapSchema();

        $this->connection->execute(
            'UPDATE emergency_events SET name = ?, emergency_type = ?, status = ?, description = ?, country = ?, province = ?, district = ?, corregimiento = ?, operational_latitude = ?, operational_longitude = ?, operational_zoom = ?, operational_address = ?, started_at = ?, ended_at = ?, updated_by = ?, updated_at = ? WHERE tenant_id = ? AND uuid = ?',
            [
                (string) $data['name'],
                (string) $data['emergency_type'],
                (string) $data['status'],
                $data['description'] !== '' ? (string) $data['description'] : null,
                $data['country'] !== '' ? (string) $data['country'] : null,
                $data['province'] !== '' ? (string) $data['province'] : null,
                $data['district'] !== '' ? (string) $data['district'] : null,
                $data['corregimiento'] !== '' ? (string) $data['corregimiento'] : null,
                $data['operational_latitude'] !== '' ? (string) $data['operational_latitude'] : null,
                $data['operational_longitude'] !== '' ? (string) $data['operational_longitude'] : null,
                $data['operational_zoom'] !== '' ? (int) $data['operational_zoom'] : null,
                $data['operational_address'] !== '' ? (string) $data['operational_address'] : null,
                $this->dateTimeOrNull((string) $data['started_at']),
                $this->dateTimeOrNull((string) $data['ended_at']),
                $userId,
                date('Y-m-d H:i:s'),
                $this->tenantId(),
                $uuid,
            ]
        );
    }

    /**
     * @param array<string,mixed> $payload
     * @param array<string,mixed> $data
     */
    private function appendOperationalMapPayload(array &$payload, array $data): void
    {
        $payload['operational_latitude'] = $data['operational_latitude'] !== '' ? (string) $data['operational_latitude'] : null;
        $payload['operational_longitude'] = $data['operational_longitude'] !== '' ? (string) $data['operational_longitude'] : null;
        $payload['operational_zoom'] = $data['operational_zoom'] !== '' ? (int) $data['operational_zoom'] : null;
        $payload['operational_address'] = $data['operational_address'] !== '' ? (string) $data['operational_address'] : null;
    }

    private function requireOperationalMapSchema(): void
    {
        if (!$this->operationalMapSchemaInstalled()) {
            throw new \RuntimeException('La base de datos SIR-EC no tiene las columnas del mapa operativo. Ejecute la migración 20260626000200_add_operational_map_to_emergency_events antes de guardar eventos.');
        }
    }

    public function setEventStatus(string $uuid, string $status, int $userId): void
    {
        $ended = in_array($status, ['cerrado', 'archivado'], true) ? ', ended_at = COALESCE(ended_at, ?)' : '';
        $params = in_array($status, ['cerrado', 'archivado'], true)
            ? [$status, date('Y-m-d H:i:s'), $userId, date('Y-m-d H:i:s'), $this->tenantId(), $uuid]
            : [$status, $userId, date('Y-m-d H:i:s'), $this->tenantId(), $uuid];
        $sql = 'UPDATE emergency_events SET status = ?' . $ended . ', updated_by = ?, updated_at = ? WHERE tenant_id = ? AND uuid = ?';
        $this->connection->execute($sql, $params);
    }

    public function validateReport(string $uuid, int $userId, string $validatorType, string $level, string $result, string $comments): void
    {
        $report = $this->reportByUuid($uuid);
        if ($report === null) {
            throw new \InvalidArgumentException('El reporte no existe.');
        }
        if (!in_array($level, ['campo', 'oficial'], true)) {
            throw new \InvalidArgumentException('Nivel de validación inválido.');
        }
        if (!in_array($validatorType, ['rescatista', 'im_roster'], true)) {
            throw new \InvalidArgumentException('No tiene permisos para validar este registro.');
        }
        if ($level === 'campo' && (string) $report['status'] !== 'pendiente') {
            throw new \InvalidArgumentException('La validación en campo solo puede aplicarse a reportes pendientes.');
        }
        if (
            $level === 'oficial'
            && !in_array((string) $report['status'], ['pendiente', 'validado_campo', 'requiere_revision'], true)
        ) {
            throw new \InvalidArgumentException('La validación oficial solo puede aplicarse a reportes pendientes, validados en campo o en revisión.');
        }
        if (in_array($result, ['rechazado', 'requiere_revision'], true) && trim($comments) === '') {
            throw new \InvalidArgumentException('Debe agregar un comentario para rechazar o solicitar revisión.');
        }

        $newStatus = match ($result) {
            'aprobado' => $level === 'oficial' ? 'validado_oficial' : 'validado_campo',
            'rechazado' => 'rechazado',
            'requiere_revision' => 'requiere_revision',
            default => throw new \InvalidArgumentException('Resultado de validación inválido.'),
        };

        $this->connection->transaction(function () use ($uuid, $userId, $validatorType, $level, $result, $comments, $report, $newStatus): void {
            $now = date('Y-m-d H:i:s');
            $this->connection->insert('structure_report_validations', [
                'tenant_id' => $this->tenantId(),
                'structure_report_id' => (int) $report['id'],
                'validated_by' => $userId,
                'validator_user_type' => $validatorType,
                'validation_level' => $level,
                'result' => $result,
                'comments' => $comments !== '' ? $comments : null,
                'previous_status' => (string) $report['status'],
                'new_status' => $newStatus,
                'created_at' => $now,
            ]);
            $this->connection->execute(
                'UPDATE structure_reports SET status = ?, updated_by = ?, updated_at = ? WHERE tenant_id = ? AND uuid = ?',
                [$newStatus, $userId, $now, $this->tenantId(), $uuid]
            );
            $this->autoOpenWorksiteForValidatedCollapsedReport($uuid, $userId);
        });
    }

    /** @return list<array<string,mixed>> */
    public function usersForRoster(): array
    {
        if (!$this->tableExists('users')) {
            return [];
        }
        if (!$this->tableExists('user_emergency_profiles')) {
            return [];
        }

        return $this->connection->select(
            'SELECT u.id, u.name, u.email, COALESCE(p.user_type, "civil") AS user_type,
                    p.identification, p.phone, p.identity_selfie_path, p.identity_verified_at,
                    p.institution, p.position_title, p.accreditation_code, p.is_active
             FROM users u
             LEFT JOIN user_emergency_profiles p ON p.user_id = u.id AND p.tenant_id = ?
             ORDER BY u.id DESC
             LIMIT 200',
            [$this->tenantId()]
        );
    }

    /** @param array<string,mixed> $data */
    public function updateProfile(int $targetUserId, array $data, int $actorId): void
    {
        $profile = $this->ensureProfile($targetUserId, 'civil');
        $now = date('Y-m-d H:i:s');
        $type = (string) ($data['user_type'] ?? $profile['user_type'] ?? 'civil');
        if (!in_array($type, ['civil', 'rescatista', 'im_roster'], true)) {
            $type = 'civil';
        }

        $this->connection->execute(
            'UPDATE user_emergency_profiles SET user_type = ?, identification = ?, phone = ?, institution = ?, position_title = ?, accreditation_code = ?, is_active = ?, updated_by = ?, updated_at = ? WHERE tenant_id = ? AND user_id = ?',
            [
                $type,
                (string) ($data['identification'] ?? ''),
                (string) ($data['phone'] ?? ''),
                (string) ($data['institution'] ?? ''),
                (string) ($data['position_title'] ?? ''),
                (string) ($data['accreditation_code'] ?? ''),
                array_key_exists('is_active', $data) ? (!empty($data['is_active']) ? 1 : 0) : (int) ($profile['is_active'] ?? 1),
                $actorId,
                $now,
                $this->tenantId(),
                $targetUserId,
            ]
        );
    }

    /** @param array<string,mixed> $data */
    public function updateOwnIdentityProfile(int $targetUserId, array $data): void
    {
        if (!$this->identityProfileSchemaInstalled()) {
            throw new \RuntimeException('La base de datos SIR-EC no tiene las columnas de identidad operativa. Ejecute la migración 20260626000300_add_identity_selfie_to_user_emergency_profiles.');
        }

        $profile = $this->ensureProfile($targetUserId, 'civil');
        $selfiePath = trim((string) ($data['identity_selfie_path'] ?? ''));
        if ($selfiePath === '') {
            $selfiePath = (string) ($profile['identity_selfie_path'] ?? '');
        }
        $verifiedAt = $selfiePath !== '' ? date('Y-m-d H:i:s') : null;

        $this->connection->execute(
            'UPDATE user_emergency_profiles SET identification = ?, phone = ?, identity_selfie_path = ?, identity_verified_at = ?, is_active = 1, updated_by = ?, updated_at = ? WHERE tenant_id = ? AND user_id = ?',
            [
                trim((string) ($data['identification'] ?? '')),
                trim((string) ($data['phone'] ?? '')),
                $selfiePath !== '' ? $selfiePath : null,
                $verifiedAt,
                $targetUserId,
                date('Y-m-d H:i:s'),
                $this->tenantId(),
                $targetUserId,
            ]
        );
    }

    public function promoteRescuer(int $targetUserId, int $actorId): void
    {
        $this->ensureProfile($targetUserId, 'civil');
        $this->connection->execute(
            'UPDATE user_emergency_profiles SET user_type = ?, is_active = 1, updated_by = ?, updated_at = ? WHERE tenant_id = ? AND user_id = ?',
            ['rescatista', $actorId, date('Y-m-d H:i:s'), $this->tenantId(), $targetUserId]
        );
    }

    /** @return list<array<string,mixed>> */
    public function operationalGroups(array $filters = [], int $limit = 200): array
    {
        if (!$this->operationalGroupsSchemaInstalled()) {
            return [];
        }

        $where = ['g.tenant_id = ?'];
        $params = [$this->tenantId()];
        if (!empty($filters['event_uuid'])) {
            $where[] = 'e.uuid = ?';
            $params[] = (string) $filters['event_uuid'];
        }
        if (!empty($filters['event_id'])) {
            $where[] = 'g.emergency_event_id = ?';
            $params[] = (int) $filters['event_id'];
        }
        if (!empty($filters['status'])) {
            $where[] = 'g.status = ?';
            $params[] = (string) $filters['status'];
        }

        $limit = max(1, min(500, $limit));

        return $this->connection->select(
            'SELECT g.*, e.name AS event_name, e.uuid AS event_uuid, u.name AS leader_account_name, u.email AS leader_email
             FROM emergency_operational_groups g
             INNER JOIN emergency_events e ON e.id = g.emergency_event_id
             INNER JOIN users u ON u.id = g.leader_user_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY e.started_at DESC, g.name ASC
             LIMIT ' . $limit,
            $params
        );
    }

    /** @return list<array<string,mixed>> */
    public function availableOperationalGroupsForWorksite(int $worksiteId): array
    {
        $worksite = $this->worksiteById($worksiteId);
        if ($worksite === null) {
            return [];
        }

        return $this->operationalGroups([
            'event_id' => (int) $worksite['emergency_event_id'],
        ]);
    }

    /** @param array<string,mixed> $data */
    public function createOperationalGroup(array $data, int $userId): string
    {
        $this->requireOperationalGroupsSchema();
        $event = $this->eventByUuid((string) ($data['event_uuid'] ?? ''));
        if ($event === null) {
            throw new \InvalidArgumentException('Debe seleccionar un evento válido para el grupo.');
        }

        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Debe indicar el nombre del grupo operativo.');
        }

        $now = date('Y-m-d H:i:s');
        $uuid = $this->uuid();
        $code = trim((string) ($data['code'] ?? ''));
        if ($code === '') {
            $code = $this->nextOperationalGroupCode((int) $event['id']);
        }

        $this->connection->insert('emergency_operational_groups', [
            'tenant_id' => $this->tenantId(),
            'uuid' => $uuid,
            'emergency_event_id' => (int) $event['id'],
            'name' => $name,
            'code' => strtoupper(substr(preg_replace('/[^A-Za-z0-9-]/', '', $code) ?: $code, 0, 40)),
            'institution' => trim((string) ($data['institution'] ?? '')) !== '' ? trim((string) $data['institution']) : null,
            'leader_user_id' => $userId,
            'leader_name' => trim((string) ($data['leader_name'] ?? '')) !== '' ? trim((string) $data['leader_name']) : $name,
            'leader_phone' => trim((string) ($data['leader_phone'] ?? '')) !== '' ? trim((string) $data['leader_phone']) : null,
            'specialty' => trim((string) ($data['specialty'] ?? '')) !== '' ? trim((string) $data['specialty']) : null,
            'status' => in_array((string) ($data['status'] ?? 'disponible'), ['disponible', 'asignado', 'fuera_servicio'], true) ? (string) $data['status'] : 'disponible',
            'notes' => trim((string) ($data['notes'] ?? '')) !== '' ? trim((string) $data['notes']) : null,
            'created_by' => $userId,
            'updated_by' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $uuid;
    }

    /** @return array<string,mixed>|null */
    public function operationalGroupById(int $id): ?array
    {
        if (!$this->operationalGroupsSchemaInstalled()) {
            return null;
        }

        return $this->connection->selectOne(
            'SELECT g.*, e.uuid AS event_uuid, e.name AS event_name
             FROM emergency_operational_groups g
             INNER JOIN emergency_events e ON e.id = g.emergency_event_id
             WHERE g.tenant_id = ? AND g.id = ?
             LIMIT 1',
            [$this->tenantId(), $id]
        );
    }

    /** @return list<array<string,mixed>> */
    public function worksites(array $filters = [], int $limit = 200): array
    {
        if (!$this->operationalWorkflowSchemaInstalled()) {
            return [];
        }

        $where = ['w.tenant_id = ?'];
        $params = [$this->tenantId()];
        if (!empty($filters['event_uuid'])) {
            $where[] = 'e.uuid = ?';
            $params[] = (string) $filters['event_uuid'];
        }
        if (!empty($filters['status'])) {
            $where[] = 'w.status = ?';
            $params[] = (string) $filters['status'];
        }

        $limit = max(1, min(500, $limit));

        return $this->connection->select(
            'SELECT w.*, r.uuid AS report_uuid, r.structure_condition, r.latitude, r.longitude, r.address_text, r.reference_text,
                    e.name AS event_name, e.uuid AS event_uuid
             FROM emergency_worksites w
             INNER JOIN structure_reports r ON r.id = w.structure_report_id
             INNER JOIN emergency_events e ON e.id = w.emergency_event_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY FIELD(w.priority, "critica", "alta", "normal", "baja"), w.updated_at DESC
             LIMIT ' . $limit,
            $params
        );
    }

    /** @return list<array<string,mixed>> */
    public function worksiteOpeningCandidates(array $filters = [], int $limit = 200): array
    {
        if (!$this->operationalWorkflowSchemaInstalled()) {
            return [];
        }

        $where = ['r.tenant_id = ?', 'r.status IN ("validado_campo", "validado_oficial")', 'w.id IS NULL'];
        $params = [$this->tenantId()];
        if (!empty($filters['event_uuid'])) {
            $where[] = 'e.uuid = ?';
            $params[] = (string) $filters['event_uuid'];
        }
        if (!empty($filters['condition'])) {
            $where[] = 'r.structure_condition = ?';
            $params[] = (string) $filters['condition'];
        }

        $limit = max(1, min(500, $limit));

        return $this->connection->select(
            'SELECT r.*, e.name AS event_name, e.uuid AS event_uuid
             FROM structure_reports r
             INNER JOIN emergency_events e ON e.id = r.emergency_event_id
             LEFT JOIN emergency_worksites w ON w.structure_report_id = r.id AND w.tenant_id = r.tenant_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY r.updated_at DESC, r.created_at DESC
             LIMIT ' . $limit,
            $params
        );
    }

    /** @return list<array<string,mixed>> */
    public function worksiteAssignments(array $filters = [], int $limit = 200): array
    {
        if (!$this->operationalWorkflowSchemaInstalled()) {
            return [];
        }

        $where = ['a.tenant_id = ?'];
        $params = [$this->tenantId()];
        if (!empty($filters['event_uuid'])) {
            $where[] = 'e.uuid = ?';
            $params[] = (string) $filters['event_uuid'];
        }
        if (!empty($filters['status'])) {
            $where[] = 'a.status = ?';
            $params[] = (string) $filters['status'];
        }

        $limit = max(1, min(500, $limit));

        if (!$this->operationalGroupsSchemaInstalled()) {
            return $this->connection->select(
                'SELECT a.*, w.uuid AS worksite_uuid, w.code AS worksite_code, w.status AS worksite_status,
                        e.name AS event_name, e.uuid AS event_uuid,
                        NULL AS group_name, NULL AS group_code, NULL AS leader_name, NULL AS leader_phone
                 FROM emergency_worksite_assignments a
                 INNER JOIN emergency_worksites w ON w.id = a.worksite_id
                 INNER JOIN emergency_events e ON e.id = w.emergency_event_id
                 WHERE ' . implode(' AND ', $where) . '
                 ORDER BY a.checked_in_at DESC
                 LIMIT ' . $limit,
                $params
            );
        }

        return $this->connection->select(
            'SELECT a.*, w.uuid AS worksite_uuid, w.code AS worksite_code, w.status AS worksite_status,
                    e.name AS event_name, e.uuid AS event_uuid,
                    g.name AS group_name, g.code AS group_code, g.leader_name, g.leader_phone
             FROM emergency_worksite_assignments a
             INNER JOIN emergency_worksites w ON w.id = a.worksite_id
             INNER JOIN emergency_events e ON e.id = w.emergency_event_id
             LEFT JOIN emergency_operational_groups g ON g.id = a.operational_group_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY a.checked_in_at DESC
             LIMIT ' . $limit,
            $params
        );
    }

    /** @return array{jobs:list<array<string,mixed>>,extractions:list<array<string,mixed>>} */
    public function worksiteActivity(array $filters = [], int $limit = 200): array
    {
        if (!$this->operationalWorkflowSchemaInstalled()) {
            return ['jobs' => [], 'extractions' => []];
        }

        $jobWhere = ['j.tenant_id = ?'];
        $jobParams = [$this->tenantId()];
        $extractionWhere = ['x.tenant_id = ?'];
        $extractionParams = [$this->tenantId()];
        if (!empty($filters['event_uuid'])) {
            $jobWhere[] = 'e.uuid = ?';
            $jobParams[] = (string) $filters['event_uuid'];
            $extractionWhere[] = 'e.uuid = ?';
            $extractionParams[] = (string) $filters['event_uuid'];
        }

        $limit = max(1, min(500, $limit));

        return [
            'jobs' => $this->connection->select(
                'SELECT j.*, w.uuid AS worksite_uuid, w.code AS worksite_code, e.name AS event_name, a.team_name
                 FROM emergency_worksite_jobs j
                 INNER JOIN emergency_worksites w ON w.id = j.worksite_id
                 INNER JOIN emergency_events e ON e.id = w.emergency_event_id
                 LEFT JOIN emergency_worksite_assignments a ON a.id = j.assignment_id
                 WHERE ' . implode(' AND ', $jobWhere) . '
                 ORDER BY j.created_at DESC
                 LIMIT ' . $limit,
                $jobParams
            ),
            'extractions' => $this->connection->select(
                'SELECT x.*, w.uuid AS worksite_uuid, w.code AS worksite_code, e.name AS event_name, a.team_name
                 FROM emergency_worksite_extractions x
                 INNER JOIN emergency_worksites w ON w.id = x.worksite_id
                 INNER JOIN emergency_events e ON e.id = w.emergency_event_id
                 LEFT JOIN emergency_worksite_assignments a ON a.id = x.assignment_id
                 WHERE ' . implode(' AND ', $extractionWhere) . '
                 ORDER BY x.extracted_at DESC, x.created_at DESC
                 LIMIT ' . $limit,
                $extractionParams
            ),
        ];
    }

    /** @return array<string,mixed>|null */
    public function worksiteByUuid(string $uuid): ?array
    {
        if (!$this->operationalWorkflowSchemaInstalled()) {
            return null;
        }

        return $this->connection->selectOne(
            'SELECT w.*, r.uuid AS report_uuid, r.status AS report_status, r.structure_condition,
                    r.latitude, r.longitude, r.address_text, r.reference_text, r.notes AS report_notes,
                    r.has_trapped_people, r.alive_confirmed_count, r.deceased_confirmed_count,
                    e.name AS event_name, e.uuid AS event_uuid, e.emergency_type, e.country, e.province, e.district
             FROM emergency_worksites w
             INNER JOIN structure_reports r ON r.id = w.structure_report_id
             INNER JOIN emergency_events e ON e.id = w.emergency_event_id
             WHERE w.tenant_id = ? AND w.uuid = ?
             LIMIT 1',
            [$this->tenantId(), $uuid]
        );
    }

    /** @return array<string,mixed>|null */
    public function worksiteByReportId(int $reportId): ?array
    {
        if (!$this->operationalWorkflowSchemaInstalled()) {
            return null;
        }

        return $this->connection->selectOne(
            'SELECT * FROM emergency_worksites WHERE tenant_id = ? AND structure_report_id = ? LIMIT 1',
            [$this->tenantId(), $reportId]
        );
    }

    /** @return array<string,mixed>|null */
    public function worksiteById(int $id): ?array
    {
        if (!$this->operationalWorkflowSchemaInstalled()) {
            return null;
        }

        return $this->connection->selectOne(
            'SELECT * FROM emergency_worksites WHERE tenant_id = ? AND id = ? LIMIT 1',
            [$this->tenantId(), $id]
        );
    }

    /** @return list<array<string,mixed>> */
    public function assignmentsForWorksite(int $worksiteId): array
    {
        if (!$this->operationalWorkflowSchemaInstalled()) {
            return [];
        }

        if (!$this->operationalGroupsSchemaInstalled()) {
            return $this->connection->select(
                'SELECT a.*, u.name AS assignee_name, u.email AS assignee_email,
                        NULL AS group_name, NULL AS group_code, NULL AS leader_name, NULL AS leader_phone
                 FROM emergency_worksite_assignments a
                 LEFT JOIN users u ON u.id = a.assignee_user_id
                 WHERE a.tenant_id = ? AND a.worksite_id = ?
                 ORDER BY a.checked_in_at DESC',
                [$this->tenantId(), $worksiteId]
            );
        }

        return $this->connection->select(
            'SELECT a.*, u.name AS assignee_name, u.email AS assignee_email,
                    g.name AS group_name, g.code AS group_code, g.leader_name, g.leader_phone
             FROM emergency_worksite_assignments a
             LEFT JOIN users u ON u.id = a.assignee_user_id
             LEFT JOIN emergency_operational_groups g ON g.id = a.operational_group_id
             WHERE a.tenant_id = ? AND a.worksite_id = ?
             ORDER BY a.checked_in_at DESC',
            [$this->tenantId(), $worksiteId]
        );
    }

    /** @return list<array<string,mixed>> */
    public function jobsForWorksite(int $worksiteId): array
    {
        if (!$this->operationalWorkflowSchemaInstalled()) {
            return [];
        }

        return $this->connection->select(
            'SELECT j.*, a.team_name' . ($this->operationalGroupsSchemaInstalled() ? ', g.name AS group_name, g.code AS group_code' : ', NULL AS group_name, NULL AS group_code') . '
             FROM emergency_worksite_jobs j
             LEFT JOIN emergency_worksite_assignments a ON a.id = j.assignment_id
             ' . ($this->operationalGroupsSchemaInstalled() ? 'LEFT JOIN emergency_operational_groups g ON g.id = a.operational_group_id' : '') . '
             WHERE j.tenant_id = ? AND j.worksite_id = ?
             ORDER BY j.created_at DESC',
            [$this->tenantId(), $worksiteId]
        );
    }

    /** @return list<array<string,mixed>> */
    public function extractionsForWorksite(int $worksiteId): array
    {
        if (!$this->operationalWorkflowSchemaInstalled()) {
            return [];
        }

        return $this->connection->select(
            'SELECT x.*, a.team_name' . ($this->operationalGroupsSchemaInstalled() ? ', g.name AS group_name, g.code AS group_code' : ', NULL AS group_name, NULL AS group_code') . '
             FROM emergency_worksite_extractions x
             LEFT JOIN emergency_worksite_assignments a ON a.id = x.assignment_id
             ' . ($this->operationalGroupsSchemaInstalled() ? 'LEFT JOIN emergency_operational_groups g ON g.id = a.operational_group_id' : '') . '
             WHERE x.tenant_id = ? AND x.worksite_id = ?
             ORDER BY x.extracted_at DESC, x.created_at DESC',
            [$this->tenantId(), $worksiteId]
        );
    }

    /** @return list<array<string,mixed>> */
    public function activeAssignmentsForWorksite(int $worksiteId): array
    {
        if (!$this->operationalWorkflowSchemaInstalled()) {
            return [];
        }

        if (!$this->operationalGroupsSchemaInstalled()) {
            return $this->connection->select(
                'SELECT *, NULL AS group_name, NULL AS group_code, NULL AS leader_name, NULL AS leader_phone
                 FROM emergency_worksite_assignments
                 WHERE tenant_id = ? AND worksite_id = ? AND status = ?
                 ORDER BY checked_in_at DESC',
                [$this->tenantId(), $worksiteId, 'check_in']
            );
        }

        return $this->connection->select(
            'SELECT a.*, g.name AS group_name, g.code AS group_code, g.leader_name, g.leader_phone
             FROM emergency_worksite_assignments a
             LEFT JOIN emergency_operational_groups g ON g.id = a.operational_group_id
             WHERE a.tenant_id = ? AND a.worksite_id = ? AND a.status = ?
             ORDER BY checked_in_at DESC',
            [$this->tenantId(), $worksiteId, 'check_in']
        );
    }

    public function createOrGetWorksite(string $reportUuid, array $data, int $userId): string
    {
        $this->requireOperationalWorkflowSchema();
        $report = $this->reportByUuid($reportUuid);
        if ($report === null) {
            throw new \InvalidArgumentException('El registro de estructura no existe.');
        }
        if (!in_array((string) $report['status'], ['validado_campo', 'validado_oficial'], true)) {
            throw new \InvalidArgumentException('Solo se puede abrir un frente operativo para estructuras validadas.');
        }

        $existing = $this->worksiteByReportId((int) $report['id']);
        if ($existing !== null) {
            return (string) $existing['uuid'];
        }

        $uuid = $this->uuid();
        $now = date('Y-m-d H:i:s');
        $code = $this->nextWorksiteCode((string) $report['event_uuid']);
        $this->connection->insert('emergency_worksites', [
            'tenant_id' => $this->tenantId(),
            'uuid' => $uuid,
            'structure_report_id' => (int) $report['id'],
            'emergency_event_id' => (int) $report['emergency_event_id'],
            'code' => $code,
            'status' => 'abierto',
            'priority' => in_array((string) ($data['priority'] ?? 'normal'), ['baja', 'normal', 'alta', 'critica'], true) ? (string) $data['priority'] : 'normal',
            'marking_code' => trim((string) ($data['marking_code'] ?? '')) !== '' ? trim((string) $data['marking_code']) : $code,
            'qr_token' => hash('sha256', $uuid . '|' . random_bytes(16)),
            'notes' => trim((string) ($data['notes'] ?? '')) !== '' ? trim((string) $data['notes']) : null,
            'created_by' => $userId,
            'updated_by' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $uuid;
    }

    private function autoOpenWorksiteForValidatedCollapsedReport(string $reportUuid, int $userId): void
    {
        if (!$this->operationalWorkflowSchemaInstalled()) {
            return;
        }

        $report = $this->reportByUuid($reportUuid);
        if ($report === null) {
            return;
        }
        if ((string) $report['structure_condition'] !== 'estructura_colapsada') {
            return;
        }
        if (!in_array((string) $report['status'], ['validado_campo', 'validado_oficial'], true)) {
            return;
        }

        $this->createOrGetWorksite($reportUuid, [
            'priority' => !empty($report['has_trapped_people']) ? 'critica' : 'alta',
            'notes' => 'Apertura automática por validación de estructura colapsada.',
        ], $userId);
    }

    /** @param array<string,mixed> $data */
    public function checkInWorksite(string $uuid, array $data, int $userId): void
    {
        $worksite = $this->requireWorksite($uuid);
        $now = date('Y-m-d H:i:s');
        $group = null;
        if ($this->operationalGroupsSchemaInstalled() && !empty($data['operational_group_id'])) {
            $group = $this->operationalGroupById((int) $data['operational_group_id']);
            if ($group === null || (int) $group['emergency_event_id'] !== (int) $worksite['emergency_event_id']) {
                throw new \InvalidArgumentException('El grupo operativo no pertenece al evento de este frente.');
            }
            if ((int) $group['leader_user_id'] !== $userId) {
                throw new \InvalidArgumentException('Solo el responsable del grupo puede registrar check-in o check-out.');
            }
        }

        $teamName = $group !== null
            ? (string) $group['code'] . ' - ' . (string) $group['name']
            : trim((string) ($data['team_name'] ?? ''));
        if ($teamName === '') {
            throw new \InvalidArgumentException('Debe seleccionar un grupo operativo o indicar persona/equipo.');
        }

        $payload = [
            'tenant_id' => $this->tenantId(),
            'worksite_id' => (int) $worksite['id'],
            'assignee_user_id' => !empty($data['assignee_user_id']) ? (int) $data['assignee_user_id'] : $userId,
            'team_name' => $teamName,
            'role_name' => trim((string) ($data['role_name'] ?? '')) !== '' ? trim((string) $data['role_name']) : ($group['specialty'] ?? null),
            'status' => 'check_in',
            'checked_in_at' => $now,
            'checked_out_at' => null,
            'notes' => trim((string) ($data['notes'] ?? '')) !== '' ? trim((string) $data['notes']) : null,
            'created_by' => $userId,
            'updated_by' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ];
        if ($this->operationalGroupsSchemaInstalled()) {
            $payload['operational_group_id'] = $group !== null ? (int) $group['id'] : null;
            $payload['checked_out_by'] = null;
        }

        $this->connection->insert('emergency_worksite_assignments', $payload);
        $this->updateWorksiteStatus((string) $worksite['uuid'], 'en_progreso', $userId);
        if ($group !== null) {
            $this->connection->execute(
                'UPDATE emergency_operational_groups SET status = ?, updated_by = ?, updated_at = ? WHERE tenant_id = ? AND id = ?',
                ['asignado', $userId, $now, $this->tenantId(), (int) $group['id']]
            );
        }
    }

    public function checkOutAssignment(string $uuid, int $assignmentId, string $notes, int $userId): void
    {
        $worksite = $this->requireWorksite($uuid);
        if ($this->operationalGroupsSchemaInstalled()) {
            $assignment = $this->connection->selectOne(
                'SELECT a.*, g.leader_user_id
                 FROM emergency_worksite_assignments a
                 LEFT JOIN emergency_operational_groups g ON g.id = a.operational_group_id
                 WHERE a.tenant_id = ? AND a.worksite_id = ? AND a.id = ? AND a.status = ?
                 LIMIT 1',
                [$this->tenantId(), (int) $worksite['id'], $assignmentId, 'check_in']
            );
            if ($assignment !== null && !empty($assignment['leader_user_id']) && (int) $assignment['leader_user_id'] !== $userId) {
                throw new \InvalidArgumentException('Solo el responsable del grupo puede registrar el check-out.');
            }

            $this->connection->execute(
                'UPDATE emergency_worksite_assignments
                 SET status = ?, checked_out_at = ?, checked_out_by = ?, notes = CONCAT(COALESCE(notes, ""), ?), updated_by = ?, updated_at = ?
                 WHERE tenant_id = ? AND worksite_id = ? AND id = ? AND status = ?',
                [
                    'check_out',
                    date('Y-m-d H:i:s'),
                    $userId,
                    $notes !== '' ? "\nCheck-out: " . $notes : '',
                    $userId,
                    date('Y-m-d H:i:s'),
                    $this->tenantId(),
                    (int) $worksite['id'],
                    $assignmentId,
                    'check_in',
                ]
            );

            return;
        }

        $this->connection->execute(
            'UPDATE emergency_worksite_assignments
             SET status = ?, checked_out_at = ?, notes = CONCAT(COALESCE(notes, ""), ?), updated_by = ?, updated_at = ?
             WHERE tenant_id = ? AND worksite_id = ? AND id = ? AND status = ?',
            [
                'check_out',
                date('Y-m-d H:i:s'),
                $notes !== '' ? "\nCheck-out: " . $notes : '',
                $userId,
                date('Y-m-d H:i:s'),
                $this->tenantId(),
                (int) $worksite['id'],
                $assignmentId,
                'check_in',
            ]
        );
    }

    /** @param array<string,mixed> $data */
    public function addWorksiteJob(string $uuid, array $data, int $userId): void
    {
        $worksite = $this->requireWorksite($uuid);
        $now = date('Y-m-d H:i:s');
        $status = (string) ($data['status'] ?? 'planificado');
        $this->connection->insert('emergency_worksite_jobs', [
            'tenant_id' => $this->tenantId(),
            'worksite_id' => (int) $worksite['id'],
            'assignment_id' => !empty($data['assignment_id']) ? (int) $data['assignment_id'] : null,
            'job_type' => (string) $data['job_type'],
            'status' => $status,
            'description' => trim((string) $data['description']),
            'outcome' => trim((string) ($data['outcome'] ?? '')) !== '' ? trim((string) $data['outcome']) : null,
            'started_at' => in_array($status, ['en_progreso', 'completado'], true) ? $now : null,
            'completed_at' => $status === 'completado' ? $now : null,
            'created_by' => $userId,
            'updated_by' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /** @param array<string,mixed> $data */
    public function addWorksiteExtraction(string $uuid, array $data, int $userId): void
    {
        $worksite = $this->requireWorksite($uuid);
        $now = date('Y-m-d H:i:s');
        $this->connection->insert('emergency_worksite_extractions', [
            'tenant_id' => $this->tenantId(),
            'worksite_id' => (int) $worksite['id'],
            'assignment_id' => !empty($data['assignment_id']) ? (int) $data['assignment_id'] : null,
            'extraction_type' => (string) $data['extraction_type'],
            'person_reference' => trim((string) ($data['person_reference'] ?? '')) !== '' ? trim((string) $data['person_reference']) : null,
            'victim_condition' => trim((string) ($data['victim_condition'] ?? '')) !== '' ? trim((string) $data['victim_condition']) : null,
            'destination' => trim((string) ($data['destination'] ?? '')) !== '' ? trim((string) $data['destination']) : null,
            'extracted_at' => $this->dateTimeOrNull((string) ($data['extracted_at'] ?? '')) ?? $now,
            'notes' => trim((string) ($data['notes'] ?? '')) !== '' ? trim((string) $data['notes']) : null,
            'created_by' => $userId,
            'created_at' => $now,
        ]);
    }

    public function updateWorksiteStatus(string $uuid, string $status, int $userId): void
    {
        $allowed = ['abierto', 'asignado', 'en_progreso', 'suspendido', 'completado'];
        if (!in_array($status, $allowed, true)) {
            throw new \InvalidArgumentException('Estado operativo inválido.');
        }

        $this->connection->execute(
            'UPDATE emergency_worksites SET status = ?, updated_by = ?, updated_at = ? WHERE tenant_id = ? AND uuid = ?',
            [$status, $userId, date('Y-m-d H:i:s'), $this->tenantId(), $uuid]
        );
    }

    /** @return array<string,mixed> */
    public function requireWorksite(string $uuid): array
    {
        $worksite = $this->worksiteByUuid($uuid);
        if ($worksite === null) {
            throw new \InvalidArgumentException('El frente operativo no existe.');
        }

        return $worksite;
    }

    private function requireOperationalWorkflowSchema(): void
    {
        if (!$this->operationalWorkflowSchemaInstalled()) {
            throw new \RuntimeException('La base de datos SIR-EC no tiene las tablas del procedimiento operativo. Ejecute la migración 20260627000100_create_emergency_operational_workflow_tables.');
        }
    }

    private function requireOperationalGroupsSchema(): void
    {
        if (!$this->operationalGroupsSchemaInstalled()) {
            throw new \RuntimeException('La base de datos SIR-EC no tiene las tablas de grupos operativos. Ejecute la migración 20260627000200_add_emergency_operational_groups.');
        }
    }

    private function nextWorksiteCode(string $eventUuid): string
    {
        $prefix = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $eventUuid) ?: 'EVT', 0, 6));
        $row = $this->connection->selectOne(
            'SELECT COUNT(*) AS total
             FROM emergency_worksites w
             INNER JOIN emergency_events e ON e.id = w.emergency_event_id
             WHERE w.tenant_id = ? AND e.uuid = ?',
            [$this->tenantId(), $eventUuid]
        ) ?? ['total' => 0];

        return $prefix . '-S' . str_pad((string) ((int) $row['total'] + 1), 3, '0', STR_PAD_LEFT);
    }

    private function nextOperationalGroupCode(int $eventId): string
    {
        $row = $this->connection->selectOne(
            'SELECT COUNT(*) AS total
             FROM emergency_operational_groups
             WHERE tenant_id = ? AND emergency_event_id = ?',
            [$this->tenantId(), $eventId]
        ) ?? ['total' => 0];

        return 'G' . str_pad((string) ((int) $row['total'] + 1), 3, '0', STR_PAD_LEFT);
    }


    private function dateTimeOrNull(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        return str_replace('T', ' ', $value);
    }

    public function uuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}
