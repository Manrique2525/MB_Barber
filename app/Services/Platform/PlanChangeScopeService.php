<?php

namespace App\Services\Platform;

use App\Models\PlanChangeApplication;
use App\Models\PlanVersion;
use App\Support\Platform\PlatformContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class PlanChangeScopeService
{
    public const SCOPE_IMMEDIATE = 'immediate';

    public const SCOPE_NEW_AND_RENEWALS = 'new_and_renewals';

    public const SCOPE_NEW_ONLY = 'new_only';

    public static function definitions(): array
    {
        return [
            [
                'value' => self::SCOPE_IMMEDIATE,
                'label' => 'Inmediato',
                'description' => 'Registra una aplicación en la fecha indicada. No modifica suscripciones automáticamente.',
            ],
            [
                'value' => self::SCOPE_NEW_AND_RENEWALS,
                'label' => 'Nuevas contrataciones y renovaciones',
                'description' => 'Las actuales conservan su versión hasta renovar. No se aplica automáticamente.',
            ],
            [
                'value' => self::SCOPE_NEW_ONLY,
                'label' => 'Sin afectación a existentes',
                'description' => 'Solo nuevas suscripciones. No se aplica automáticamente.',
            ],
        ];
    }

    public static function values(): array
    {
        return array_column(self::definitions(), 'value');
    }

    public static function label(string $scope): string
    {
        foreach (self::definitions() as $definition) {
            if ($definition['value'] === $scope) {
                return $definition['label'];
            }
        }

        return 'Alcance no identificado';
    }

    public function __construct(private readonly PlatformContext $context) {}

    public function record(
        PlanVersion $version,
        string $scope,
        string $notes,
        ?CarbonImmutable $effectiveAt,
    ): PlanChangeApplication {
        if (! in_array($scope, self::values(), true)) {
            throw new RuntimeException('El alcance de la publicación no es válido.');
        }

        return DB::transaction(fn (): PlanChangeApplication => PlanChangeApplication::query()->create([
            'plan_version_id' => $version->id,
            'scope' => $scope,
            'effective_at' => $effectiveAt,
            'notes' => trim($notes),
            'created_by_platform_admin_id' => $this->context->platformAdminId,
        ]));
    }
}
