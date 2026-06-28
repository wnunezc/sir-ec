<?php

declare(strict_types=1);

namespace App\Surface\EmergencyMapping\Services;

use Catalyst\Framework\Auth\AuthManager;
use Catalyst\Framework\Authorization\PermissionRegistry;

final class EmergencyAccess
{
    public function __construct(private readonly EmergencyRepository $repository)
    {
    }

    /** @return array<string,mixed> */
    public function user(): array
    {
        return AuthManager::getInstance()->user() ?? [];
    }

    public function userId(): int
    {
        return (int) ($this->user()['id'] ?? 0);
    }

    public function role(): string
    {
        return (string) ($this->user()['role'] ?? 'user');
    }

    /** @return array<string,mixed> */
    public function profile(): array
    {
        $userId = $this->userId();
        if ($userId <= 0) {
            return ['user_type' => 'civil'];
        }

        $profile = $this->repository->ensureProfile($userId, $this->isAdmin() ? 'im_roster' : 'civil');
        if ($this->isAdmin()) {
            $profile['user_type'] = 'im_roster';
        }

        return $profile;
    }

    public function type(): string
    {
        $type = (string) ($this->profile()['user_type'] ?? 'civil');
        return in_array($type, ['civil', 'rescatista', 'im_roster'], true) ? $type : 'civil';
    }

    public function isAdmin(): bool
    {
        return in_array($this->role(), ['admin', 'super-admin', 'super_admin'], true);
    }

    public function hasPermission(string|array $permissions): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        $user = $this->user();
        if ($user === []) {
            return false;
        }

        return PermissionRegistry::getInstance()->userHasAnyPermission($user, (array) $permissions);
    }

    public function canCreateReport(): bool
    {
        return $this->userId() > 0 && $this->profileComplete();
    }

    public function profileComplete(): bool
    {
        if ($this->userId() <= 0) {
            return false;
        }

        return $this->repository->profileComplete($this->profile());
    }

    public function canViewAllReports(): bool
    {
        return in_array($this->type(), ['rescatista', 'im_roster'], true)
            || $this->hasPermission('emergency.report.view-all');
    }

    public function canValidateField(): bool
    {
        return in_array($this->type(), ['rescatista', 'im_roster'], true)
            || $this->hasPermission('emergency.report.validate-field');
    }

    public function canValidateOfficial(): bool
    {
        return $this->type() === 'im_roster'
            || $this->hasPermission('emergency.report.validate-official');
    }

    public function canManageEvents(): bool
    {
        return $this->type() === 'im_roster' || $this->hasPermission('emergency.event.manage');
    }

    public function canManageRoster(): bool
    {
        return $this->type() === 'im_roster' || $this->hasPermission('emergency.user.manage-roster');
    }

    public function canOperateWorksites(): bool
    {
        return in_array($this->type(), ['rescatista', 'im_roster'], true);
    }

    /** @param array<string,mixed> $report */
    public function canViewReport(array $report): bool
    {
        return $this->canViewAllReports() || (int) ($report['reported_by'] ?? 0) === $this->userId();
    }

    /** @param array<string,mixed> $report */
    public function canEditReport(array $report): bool
    {
        if ($this->canViewAllReports()) {
            return (string) ($report['status'] ?? '') !== 'validado_oficial';
        }

        return (int) ($report['reported_by'] ?? 0) === $this->userId()
            && (string) ($report['status'] ?? '') === 'pendiente';
    }
}
