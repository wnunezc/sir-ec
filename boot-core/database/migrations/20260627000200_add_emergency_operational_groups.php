<?php

declare(strict_types=1);

use Catalyst\Framework\Database\Migration;

/**
 * Adds operational groups and leader-owned worksite check-ins.
 *
 * Responsibility: Models crews/teams used by rescuers so QR dashboards can show who is actively operating a structure.
 */
return new class extends Migration
{
    public function getVersion(): string
    {
        return '20260627000200';
    }

    public function up(): void
    {
        $this->statement("CREATE TABLE IF NOT EXISTS emergency_operational_groups (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
            uuid CHAR(36) NOT NULL,
            emergency_event_id BIGINT UNSIGNED NOT NULL,
            name VARCHAR(160) NOT NULL,
            code VARCHAR(40) NOT NULL,
            institution VARCHAR(160) NULL,
            leader_user_id INT UNSIGNED NOT NULL,
            leader_name VARCHAR(160) NOT NULL,
            leader_phone VARCHAR(60) NULL,
            specialty VARCHAR(120) NULL,
            status ENUM('disponible','asignado','fuera_servicio') NOT NULL DEFAULT 'disponible',
            notes TEXT NULL,
            created_by INT UNSIGNED NOT NULL,
            updated_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            UNIQUE KEY uq_emergency_operational_groups_uuid (tenant_id, uuid),
            UNIQUE KEY uq_emergency_operational_groups_code (tenant_id, emergency_event_id, code),
            INDEX idx_emergency_operational_groups_event_status (tenant_id, emergency_event_id, status),
            INDEX idx_emergency_operational_groups_leader (tenant_id, leader_user_id),
            CONSTRAINT fk_operational_groups_event FOREIGN KEY (emergency_event_id) REFERENCES emergency_events(id) ON DELETE CASCADE,
            CONSTRAINT fk_operational_groups_leader FOREIGN KEY (leader_user_id) REFERENCES users(id) ON DELETE RESTRICT,
            CONSTRAINT fk_operational_groups_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
            CONSTRAINT fk_operational_groups_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->statement("CREATE TABLE IF NOT EXISTS emergency_operational_group_members (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
            operational_group_id BIGINT UNSIGNED NOT NULL,
            user_id INT UNSIGNED NULL,
            display_name VARCHAR(160) NOT NULL,
            role_name VARCHAR(120) NULL,
            phone VARCHAR(60) NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_by INT UNSIGNED NOT NULL,
            updated_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            INDEX idx_operational_group_members_group (tenant_id, operational_group_id, is_active),
            INDEX idx_operational_group_members_user (tenant_id, user_id),
            CONSTRAINT fk_operational_group_members_group FOREIGN KEY (operational_group_id) REFERENCES emergency_operational_groups(id) ON DELETE CASCADE,
            CONSTRAINT fk_operational_group_members_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
            CONSTRAINT fk_operational_group_members_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
            CONSTRAINT fk_operational_group_members_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        if ($this->tableExists('emergency_worksite_assignments') && !$this->columnExists('emergency_worksite_assignments', 'operational_group_id')) {
            $this->statement('ALTER TABLE emergency_worksite_assignments ADD COLUMN operational_group_id BIGINT UNSIGNED NULL AFTER worksite_id');
            $this->statement('ALTER TABLE emergency_worksite_assignments ADD INDEX idx_worksite_assignments_group (tenant_id, operational_group_id)');
            $this->statement('ALTER TABLE emergency_worksite_assignments ADD CONSTRAINT fk_worksite_assignments_group FOREIGN KEY (operational_group_id) REFERENCES emergency_operational_groups(id) ON DELETE SET NULL');
        }

        if ($this->tableExists('emergency_worksite_assignments') && !$this->columnExists('emergency_worksite_assignments', 'checked_out_by')) {
            $this->statement('ALTER TABLE emergency_worksite_assignments ADD COLUMN checked_out_by INT UNSIGNED NULL AFTER checked_out_at');
            $this->statement('ALTER TABLE emergency_worksite_assignments ADD CONSTRAINT fk_worksite_assignments_checked_out_by FOREIGN KEY (checked_out_by) REFERENCES users(id) ON DELETE SET NULL');
        }
    }

    public function down(): void
    {
        if ($this->tableExists('emergency_worksite_assignments')) {
            if ($this->columnExists('emergency_worksite_assignments', 'checked_out_by')) {
                if ($this->foreignKeyExists('emergency_worksite_assignments', 'fk_worksite_assignments_checked_out_by')) {
                    $this->statement('ALTER TABLE emergency_worksite_assignments DROP FOREIGN KEY fk_worksite_assignments_checked_out_by');
                }
                $this->statement('ALTER TABLE emergency_worksite_assignments DROP COLUMN checked_out_by');
            }
            if ($this->columnExists('emergency_worksite_assignments', 'operational_group_id')) {
                if ($this->foreignKeyExists('emergency_worksite_assignments', 'fk_worksite_assignments_group')) {
                    $this->statement('ALTER TABLE emergency_worksite_assignments DROP FOREIGN KEY fk_worksite_assignments_group');
                }
                if ($this->indexExists('emergency_worksite_assignments', 'idx_worksite_assignments_group')) {
                    $this->statement('ALTER TABLE emergency_worksite_assignments DROP INDEX idx_worksite_assignments_group');
                }
                $this->statement('ALTER TABLE emergency_worksite_assignments DROP COLUMN operational_group_id');
            }
        }

        $this->statement('DROP TABLE IF EXISTS emergency_operational_group_members');
        $this->statement('DROP TABLE IF EXISTS emergency_operational_groups');
    }

    private function columnExists(string $table, string $column): bool
    {
        return $this->selectOne(
            'SELECT 1
             FROM information_schema.columns
             WHERE table_schema = DATABASE()
               AND table_name = :table
               AND column_name = :column
             LIMIT 1',
            [':table' => $table, ':column' => $column]
        ) !== null;
    }

    private function indexExists(string $table, string $index): bool
    {
        return $this->selectOne(
            'SELECT 1
             FROM information_schema.statistics
             WHERE table_schema = DATABASE()
               AND table_name = :table
               AND index_name = :index
             LIMIT 1',
            [':table' => $table, ':index' => $index]
        ) !== null;
    }
};
