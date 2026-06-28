<?php

declare(strict_types=1);

namespace App\Surface\EmergencyMapping\Services;

final class EmergencyLabels
{
    public const TYPES = [
        'terremoto' => 'Terremoto',
        'climatico' => 'Climático',
        'tsunami' => 'Tsunami',
    ];

    public const EVENT_STATUSES = [
        'borrador' => 'Borrador',
        'activo' => 'Activo',
        'cerrado' => 'Cerrado',
        'archivado' => 'Archivado',
    ];

    public const CONDITIONS = [
        'normal' => 'Normal',
        'dano_visible' => 'Daño Visible',
        'estructura_colapsada' => 'Estructura Colapsada',
    ];

    public const REPORT_STATUSES = [
        'pendiente' => 'Pendiente',
        'validado_campo' => 'Validado Campo',
        'validado_oficial' => 'Validado Oficial',
        'rechazado' => 'Rechazado',
        'requiere_revision' => 'Requiere Revisión',
    ];

    public const USER_TYPES = [
        'civil' => 'Civil',
        'rescatista' => 'Rescatista',
        'im_roster' => 'IM Roster',
    ];

    public const WORKSITE_STATUSES = [
        'abierto' => 'Abierto',
        'asignado' => 'Asignado',
        'en_progreso' => 'En Progreso',
        'suspendido' => 'Suspendido',
        'completado' => 'Completado',
    ];

    public const WORKSITE_PRIORITIES = [
        'baja' => 'Baja',
        'normal' => 'Normal',
        'alta' => 'Alta',
        'critica' => 'Crítica',
    ];

    public const ASSIGNMENT_STATUSES = [
        'check_in' => 'Check-in',
        'check_out' => 'Check-out',
    ];

    public const GROUP_STATUSES = [
        'disponible' => 'Disponible',
        'asignado' => 'Asignado',
        'fuera_servicio' => 'Fuera de servicio',
    ];

    public const JOB_TYPES = [
        'evaluacion' => 'Evaluación',
        'busqueda' => 'Búsqueda',
        'rescate' => 'Rescate',
        'medico' => 'Médico',
        'apuntalamiento' => 'Apuntalamiento',
        'logistica' => 'Logística',
        'otro' => 'Otro',
    ];

    public const JOB_STATUSES = [
        'planificado' => 'Planificado',
        'en_progreso' => 'En Progreso',
        'completado' => 'Completado',
        'bloqueado' => 'Bloqueado',
    ];

    public const EXTRACTION_TYPES = [
        'persona_con_vida' => 'Persona con vida',
        'persona_sin_vida' => 'Persona sin vida',
        'sin_extraccion' => 'Sin extracción',
    ];

    public static function label(array $map, mixed $value): string
    {
        return $map[(string) $value] ?? (string) $value;
    }

    public static function badge(string $status): string
    {
        return match ($status) {
            'activo', 'validado_oficial' => 'success',
            'validado_campo' => 'info',
            'pendiente', 'borrador' => 'secondary',
            'requiere_revision', 'dano_visible' => 'warning',
            'rechazado', 'estructura_colapsada' => 'danger',
            'cerrado', 'archivado' => 'dark',
            'asignado', 'planificado' => 'primary',
            'en_progreso', 'check_in' => 'info',
            'disponible' => 'success',
            'completado', 'check_out', 'persona_con_vida' => 'success',
            'suspendido', 'bloqueado', 'alta', 'fuera_servicio' => 'warning',
            'critica', 'persona_sin_vida' => 'danger',
            default => 'secondary',
        };
    }
}
