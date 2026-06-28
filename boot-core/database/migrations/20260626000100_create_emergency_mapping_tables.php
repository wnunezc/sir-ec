<?php

declare(strict_types=1);

use Catalyst\Framework\Database\Migration;

/**
 * Creates SIR-EC emergency mapping tables.
 *
 * Responsibility: Stores emergency events, structure reports, operational user profiles and validation history.
 */
return new class extends Migration
{
    public function getVersion(): string
    {
        return '20260626000100';
    }

    public function up(): void
    {
        $this->statement("CREATE TABLE IF NOT EXISTS user_emergency_profiles (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
            user_id INT UNSIGNED NOT NULL,
            user_type ENUM('civil','rescatista','im_roster') NOT NULL DEFAULT 'civil',
            identification VARCHAR(80) NULL,
            phone VARCHAR(40) NULL,
            identity_selfie_path VARCHAR(255) NULL,
            identity_verified_at DATETIME NULL,
            institution VARCHAR(180) NULL,
            position_title VARCHAR(120) NULL,
            accreditation_code VARCHAR(120) NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_by INT UNSIGNED NULL,
            updated_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            UNIQUE KEY uq_user_emergency_profiles_tenant_user (tenant_id, user_id),
            INDEX idx_user_emergency_profiles_type (tenant_id, user_type),
            CONSTRAINT fk_user_emergency_profiles_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            CONSTRAINT fk_user_emergency_profiles_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
            CONSTRAINT fk_user_emergency_profiles_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->statement("CREATE TABLE IF NOT EXISTS emergency_events (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
            uuid CHAR(36) NOT NULL,
            name VARCHAR(180) NOT NULL,
            emergency_type ENUM('terremoto','climatico','tsunami') NOT NULL,
            status ENUM('borrador','activo','cerrado','archivado') NOT NULL DEFAULT 'borrador',
            description TEXT NULL,
            country VARCHAR(120) NULL,
            province VARCHAR(120) NULL,
            district VARCHAR(120) NULL,
            corregimiento VARCHAR(120) NULL,
            operational_latitude DECIMAL(10,7) NULL,
            operational_longitude DECIMAL(10,7) NULL,
            operational_zoom TINYINT UNSIGNED NULL,
            operational_address VARCHAR(255) NULL,
            started_at DATETIME NULL,
            ended_at DATETIME NULL,
            created_by INT UNSIGNED NOT NULL,
            updated_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            UNIQUE KEY uq_emergency_events_tenant_uuid (tenant_id, uuid),
            INDEX idx_emergency_events_status (tenant_id, status),
            INDEX idx_emergency_events_type (tenant_id, emergency_type),
            INDEX idx_emergency_events_operational_coordinates (operational_latitude, operational_longitude),
            INDEX idx_emergency_events_started_at (tenant_id, started_at),
            CONSTRAINT fk_emergency_events_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
            CONSTRAINT fk_emergency_events_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->statement("CREATE TABLE IF NOT EXISTS structure_reports (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
            uuid CHAR(36) NOT NULL,
            emergency_event_id BIGINT UNSIGNED NOT NULL,
            reported_by INT UNSIGNED NOT NULL,
            reporter_user_type ENUM('civil','rescatista','im_roster') NOT NULL,
            reporter_identification VARCHAR(80) NOT NULL,
            reporter_phone VARCHAR(40) NOT NULL,
            structure_condition ENUM('normal','dano_visible','estructura_colapsada') NOT NULL,
            status ENUM('pendiente','validado_campo','validado_oficial','rechazado','requiere_revision') NOT NULL DEFAULT 'pendiente',
            latitude DECIMAL(10,7) NOT NULL,
            longitude DECIMAL(10,7) NOT NULL,
            location_accuracy_meters DECIMAL(10,2) NULL,
            location_source ENUM('gps','map_pick','manual_adjusted') NOT NULL,
            address_text VARCHAR(255) NULL,
            reference_text VARCHAR(255) NULL,
            notes TEXT NULL,
            has_trapped_people TINYINT(1) NOT NULL DEFAULT 0,
            alive_confirmed TINYINT(1) NOT NULL DEFAULT 0,
            deceased_confirmed TINYINT(1) NOT NULL DEFAULT 0,
            alive_confirmed_count INT UNSIGNED NULL,
            deceased_confirmed_count INT UNSIGNED NULL,
            created_by INT UNSIGNED NOT NULL,
            updated_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            UNIQUE KEY uq_structure_reports_tenant_uuid (tenant_id, uuid),
            INDEX idx_structure_reports_event_status (tenant_id, emergency_event_id, status),
            INDEX idx_structure_reports_condition (tenant_id, structure_condition),
            INDEX idx_structure_reports_reported_by (tenant_id, reported_by),
            INDEX idx_structure_reports_coordinates (latitude, longitude),
            INDEX idx_structure_reports_created_at (tenant_id, created_at),
            CONSTRAINT fk_structure_reports_event FOREIGN KEY (emergency_event_id) REFERENCES emergency_events(id) ON DELETE CASCADE,
            CONSTRAINT fk_structure_reports_reported_by FOREIGN KEY (reported_by) REFERENCES users(id) ON DELETE RESTRICT,
            CONSTRAINT fk_structure_reports_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
            CONSTRAINT fk_structure_reports_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->statement("CREATE TABLE IF NOT EXISTS structure_report_validations (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
            structure_report_id BIGINT UNSIGNED NOT NULL,
            validated_by INT UNSIGNED NOT NULL,
            validator_user_type ENUM('rescatista','im_roster') NOT NULL,
            validation_level ENUM('campo','oficial') NOT NULL,
            result ENUM('aprobado','rechazado','requiere_revision') NOT NULL,
            comments TEXT NULL,
            previous_status VARCHAR(50) NOT NULL,
            new_status VARCHAR(50) NOT NULL,
            created_at DATETIME NOT NULL,
            INDEX idx_validations_report (tenant_id, structure_report_id),
            INDEX idx_validations_validator (tenant_id, validated_by),
            INDEX idx_validations_created_at (tenant_id, created_at),
            CONSTRAINT fk_structure_report_validations_report FOREIGN KEY (structure_report_id) REFERENCES structure_reports(id) ON DELETE CASCADE,
            CONSTRAINT fk_structure_report_validations_validator FOREIGN KEY (validated_by) REFERENCES users(id) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down(): void
    {
        $this->statement('DROP TABLE IF EXISTS structure_report_validations');
        $this->statement('DROP TABLE IF EXISTS structure_reports');
        $this->statement('DROP TABLE IF EXISTS emergency_events');
        $this->statement('DROP TABLE IF EXISTS user_emergency_profiles');
    }
};
