<?php

declare(strict_types=1);

use Catalyst\Framework\Database\Migration;

/**
 * Adds operational map coordinates to SIR-EC emergency events.
 *
 * Responsibility: Lets each event define the map center used by mobile structure registration.
 */
return new class extends Migration
{
    public function getVersion(): string
    {
        return '20260626000200';
    }

    public function up(): void
    {
        if (!$this->tableExists('emergency_events')) {
            return;
        }

        if (!$this->columnExists('emergency_events', 'operational_latitude')) {
            $this->statement('ALTER TABLE emergency_events ADD COLUMN operational_latitude DECIMAL(10,7) NULL AFTER corregimiento');
        }
        if (!$this->columnExists('emergency_events', 'operational_longitude')) {
            $this->statement('ALTER TABLE emergency_events ADD COLUMN operational_longitude DECIMAL(10,7) NULL AFTER operational_latitude');
        }
        if (!$this->columnExists('emergency_events', 'operational_zoom')) {
            $this->statement('ALTER TABLE emergency_events ADD COLUMN operational_zoom TINYINT UNSIGNED NULL AFTER operational_longitude');
        }
        if (!$this->columnExists('emergency_events', 'operational_address')) {
            $this->statement('ALTER TABLE emergency_events ADD COLUMN operational_address VARCHAR(255) NULL AFTER operational_zoom');
        }
        if (!$this->indexExists('emergency_events', 'idx_emergency_events_operational_coordinates')) {
            $this->statement('CREATE INDEX idx_emergency_events_operational_coordinates ON emergency_events (operational_latitude, operational_longitude)');
        }
    }

    public function down(): void
    {
        if (!$this->tableExists('emergency_events')) {
            return;
        }

        if ($this->indexExists('emergency_events', 'idx_emergency_events_operational_coordinates')) {
            $this->statement('DROP INDEX idx_emergency_events_operational_coordinates ON emergency_events');
        }

        foreach (['operational_address', 'operational_zoom', 'operational_longitude', 'operational_latitude'] as $column) {
            if ($this->columnExists('emergency_events', $column)) {
                $this->statement('ALTER TABLE emergency_events DROP COLUMN ' . $this->quoteIdentifier($column));
            }
        }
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
