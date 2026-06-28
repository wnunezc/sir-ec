<?php

declare(strict_types=1);

use Catalyst\Framework\Database\Migration;

/**
 * Creates operational workflow tables for validated structures.
 *
 * Responsibility: Stores work fronts, crew check-ins, jobs, extraction records and QR traceability for emergency structures.
 */
return new class extends Migration
{
    public function getVersion(): string
    {
        return '20260627000100';
    }

    public function up(): void
    {
        $this->statement("CREATE TABLE IF NOT EXISTS emergency_worksites (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
            uuid CHAR(36) NOT NULL,
            structure_report_id BIGINT UNSIGNED NOT NULL,
            emergency_event_id BIGINT UNSIGNED NOT NULL,
            code VARCHAR(40) NOT NULL,
            status ENUM('abierto','asignado','en_progreso','suspendido','completado') NOT NULL DEFAULT 'abierto',
            priority ENUM('baja','normal','alta','critica') NOT NULL DEFAULT 'normal',
            marking_code VARCHAR(80) NULL,
            qr_token CHAR(64) NOT NULL,
            notes TEXT NULL,
            created_by INT UNSIGNED NOT NULL,
            updated_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            UNIQUE KEY uq_emergency_worksites_tenant_uuid (tenant_id, uuid),
            UNIQUE KEY uq_emergency_worksites_report (tenant_id, structure_report_id),
            UNIQUE KEY uq_emergency_worksites_token (tenant_id, qr_token),
            INDEX idx_emergency_worksites_event_status (tenant_id, emergency_event_id, status),
            INDEX idx_emergency_worksites_code (tenant_id, code),
            CONSTRAINT fk_emergency_worksites_report FOREIGN KEY (structure_report_id) REFERENCES structure_reports(id) ON DELETE CASCADE,
            CONSTRAINT fk_emergency_worksites_event FOREIGN KEY (emergency_event_id) REFERENCES emergency_events(id) ON DELETE CASCADE,
            CONSTRAINT fk_emergency_worksites_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
            CONSTRAINT fk_emergency_worksites_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->statement("CREATE TABLE IF NOT EXISTS emergency_worksite_assignments (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
            worksite_id BIGINT UNSIGNED NOT NULL,
            assignee_user_id INT UNSIGNED NULL,
            team_name VARCHAR(160) NOT NULL,
            role_name VARCHAR(120) NULL,
            status ENUM('check_in','check_out') NOT NULL DEFAULT 'check_in',
            checked_in_at DATETIME NOT NULL,
            checked_out_at DATETIME NULL,
            notes TEXT NULL,
            created_by INT UNSIGNED NOT NULL,
            updated_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            INDEX idx_worksite_assignments_site_status (tenant_id, worksite_id, status),
            INDEX idx_worksite_assignments_assignee (tenant_id, assignee_user_id),
            CONSTRAINT fk_worksite_assignments_site FOREIGN KEY (worksite_id) REFERENCES emergency_worksites(id) ON DELETE CASCADE,
            CONSTRAINT fk_worksite_assignments_assignee FOREIGN KEY (assignee_user_id) REFERENCES users(id) ON DELETE SET NULL,
            CONSTRAINT fk_worksite_assignments_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
            CONSTRAINT fk_worksite_assignments_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->statement("CREATE TABLE IF NOT EXISTS emergency_worksite_jobs (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
            worksite_id BIGINT UNSIGNED NOT NULL,
            assignment_id BIGINT UNSIGNED NULL,
            job_type ENUM('evaluacion','busqueda','rescate','medico','apuntalamiento','logistica','otro') NOT NULL DEFAULT 'evaluacion',
            status ENUM('planificado','en_progreso','completado','bloqueado') NOT NULL DEFAULT 'planificado',
            description TEXT NOT NULL,
            outcome TEXT NULL,
            started_at DATETIME NULL,
            completed_at DATETIME NULL,
            created_by INT UNSIGNED NOT NULL,
            updated_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            INDEX idx_worksite_jobs_site_status (tenant_id, worksite_id, status),
            INDEX idx_worksite_jobs_assignment (tenant_id, assignment_id),
            CONSTRAINT fk_worksite_jobs_site FOREIGN KEY (worksite_id) REFERENCES emergency_worksites(id) ON DELETE CASCADE,
            CONSTRAINT fk_worksite_jobs_assignment FOREIGN KEY (assignment_id) REFERENCES emergency_worksite_assignments(id) ON DELETE SET NULL,
            CONSTRAINT fk_worksite_jobs_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
            CONSTRAINT fk_worksite_jobs_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->statement("CREATE TABLE IF NOT EXISTS emergency_worksite_extractions (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
            worksite_id BIGINT UNSIGNED NOT NULL,
            assignment_id BIGINT UNSIGNED NULL,
            extraction_type ENUM('persona_con_vida','persona_sin_vida','sin_extraccion') NOT NULL,
            person_reference VARCHAR(160) NULL,
            victim_condition VARCHAR(180) NULL,
            destination VARCHAR(180) NULL,
            extracted_at DATETIME NOT NULL,
            notes TEXT NULL,
            created_by INT UNSIGNED NOT NULL,
            created_at DATETIME NOT NULL,
            INDEX idx_worksite_extractions_site (tenant_id, worksite_id),
            INDEX idx_worksite_extractions_assignment (tenant_id, assignment_id),
            INDEX idx_worksite_extractions_type (tenant_id, extraction_type),
            CONSTRAINT fk_worksite_extractions_site FOREIGN KEY (worksite_id) REFERENCES emergency_worksites(id) ON DELETE CASCADE,
            CONSTRAINT fk_worksite_extractions_assignment FOREIGN KEY (assignment_id) REFERENCES emergency_worksite_assignments(id) ON DELETE SET NULL,
            CONSTRAINT fk_worksite_extractions_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down(): void
    {
        $this->statement('DROP TABLE IF EXISTS emergency_worksite_extractions');
        $this->statement('DROP TABLE IF EXISTS emergency_worksite_jobs');
        $this->statement('DROP TABLE IF EXISTS emergency_worksite_assignments');
        $this->statement('DROP TABLE IF EXISTS emergency_worksites');
    }
};
