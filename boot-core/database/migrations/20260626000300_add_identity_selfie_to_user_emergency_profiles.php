<?php

declare(strict_types=1);

use Catalyst\Framework\Database\Migration;

/**
 * Adds reporter identity evidence to SIR-EC operational profiles.
 *
 * Responsibility: Requires a verified local profile before a user can register structure reports.
 */
return new class extends Migration
{
    public function getVersion(): string
    {
        return '20260626000300';
    }

    public function up(): void
    {
        if (!$this->tableExists('user_emergency_profiles')) {
            return;
        }

        if (!$this->columnExists('user_emergency_profiles', 'identity_selfie_path')) {
            $this->statement('ALTER TABLE user_emergency_profiles ADD COLUMN identity_selfie_path VARCHAR(255) NULL AFTER phone');
        }
        if (!$this->columnExists('user_emergency_profiles', 'identity_verified_at')) {
            $this->statement('ALTER TABLE user_emergency_profiles ADD COLUMN identity_verified_at DATETIME NULL AFTER identity_selfie_path');
        }
    }

    public function down(): void
    {
        if (!$this->tableExists('user_emergency_profiles')) {
            return;
        }

        foreach (['identity_verified_at', 'identity_selfie_path'] as $column) {
            if ($this->columnExists('user_emergency_profiles', $column)) {
                $this->statement('ALTER TABLE user_emergency_profiles DROP COLUMN ' . $this->quoteIdentifier($column));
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
};
