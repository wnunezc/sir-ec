<?php

declare(strict_types=1);

namespace App\Surface\EmergencyMapping\Services;

use Throwable;

final class EmergencyNavigationContext
{
    public function __construct(
        private readonly EmergencyRepository $repository = new EmergencyRepository(),
        private readonly ?EmergencyAccess $access = null
    ) {
    }

    /** @param array<string,mixed> $navigationModelData @return array<string,mixed> */
    public function apply(array $navigationModelData = []): array
    {
        $hidden = array_values(array_filter((array) ($navigationModelData['hidden_application_hrefs'] ?? []), 'is_string'));
        $access = $this->access ?? new EmergencyAccess($this->repository);

        try {
            if (!in_array($access->type(), ['rescatista', 'im_roster'], true)) {
                array_push(
                    $hidden,
                    '/emergency/rescuer/worksites',
                    '/emergency/rescuer/open',
                    '/emergency/rescuer/groups',
                    '/emergency/rescuer/check-ins',
                    '/emergency/rescuer/jobs',
                    '/emergency/rescuer/extractions',
                    '/emergency/rescuer/qr'
                );
            }
        } catch (Throwable) {
            array_push(
                $hidden,
                '/emergency/rescuer/worksites',
                '/emergency/rescuer/open',
                '/emergency/rescuer/groups',
                '/emergency/rescuer/check-ins',
                '/emergency/rescuer/jobs',
                '/emergency/rescuer/extractions',
                '/emergency/rescuer/qr'
            );
        }

        $navigationModelData['hidden_application_hrefs'] = array_values(array_unique($hidden));

        return $navigationModelData;
    }
}
