<?php

namespace App\Support\Platform;

use App\Services\Platform\PlanChangeScopeService;

final class PlatformPlanPresentation
{
    public static function statusLabel(string $status, bool $hasPublishedVersion): string
    {
        if ($status === 'discontinued') {
            return 'Descontinuado';
        }

        if ($status === 'archived') {
            return 'Archivado';
        }

        return match ($status) {
            'active' => 'Activo',
            'draft' => $hasPublishedVersion ? 'Con versión publicada' : 'Borrador',
            default => 'Estado no identificado',
        };
    }

    public static function versionStatusLabel(string $status, bool $isCurrent = false): string
    {
        if ($status === 'discontinued') {
            return 'Descontinuada';
        }

        return match ($status) {
            'published' => 'Publicada',
            'draft' => 'Borrador',
            default => 'Estado no identificado',
        };
    }

    public static function scopeLabel(?string $scope): ?string
    {
        if ($scope === null) {
            return null;
        }

        return PlanChangeScopeService::label($scope);
    }
}
