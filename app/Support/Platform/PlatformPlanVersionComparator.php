<?php

namespace App\Support\Platform;

use App\Models\PlanVersion;
use Illuminate\Support\Collection;

final class PlatformPlanVersionComparator
{
    private const UNAVAILABLE = 'Sin información disponible';

    public function compare(PlanVersion $from, PlanVersion $to): array
    {
        $fromCommercial = PlatformPlanCommercialSnapshot::forVersion($from);
        $toCommercial = PlatformPlanCommercialSnapshot::forVersion($to);

        $fieldGroups = [
            [
                'label' => 'Información de la versión',
                'rows' => [
                    $this->field('Resumen', $from->summary, $to->summary),
                    $this->field('Notas', $from->notes, $to->notes),
                    $this->field('Estado', $this->statusLabel($from), $this->statusLabel($to)),
                    $this->field(
                        'Fecha de publicación',
                        $from->published_at?->toIso8601String(),
                        $to->published_at?->toIso8601String(),
                        'date',
                    ),
                    $this->field(
                        'Alcance registrado',
                        PlatformPlanPresentation::scopeLabel($from->published_scope),
                        PlatformPlanPresentation::scopeLabel($to->published_scope),
                    ),
                ],
            ],
            [
                'label' => 'Datos comerciales inmutables',
                'rows' => [
                    $this->field(
                        'Moneda',
                        $fromCommercial['currency_code'],
                        $toCommercial['currency_code'],
                    ),
                    $this->field(
                        'Precio mensual',
                        $fromCommercial['monthly_price_display'],
                        $toCommercial['monthly_price_display'],
                    ),
                    $this->field(
                        'Precio anual',
                        $fromCommercial['annual_price_display'],
                        $toCommercial['annual_price_display'],
                    ),
                    $this->field(
                        'Periodicidad',
                        $fromCommercial['billing_period_label'],
                        $toCommercial['billing_period_label'],
                    ),
                ],
            ],
        ];

        $limitChanges = $this->limitChanges($fromCommercial['limits'], $toCommercial['limits']);

        return [
            'from' => $this->version($from),
            'to' => $this->version($to),
            'summary' => $this->summary($fieldGroups, $limitChanges),
            'field_groups' => $fieldGroups,
            'limit_changes' => $limitChanges,
        ];
    }

    private function version(PlanVersion $version): array
    {
        return [
            'public_id' => $version->public_id,
            'version' => (int) $version->version,
            'label' => 'v'.$version->version,
            'summary' => $version->summary,
            'status_label' => $this->statusLabel($version),
            'published_at' => $version->published_at?->toIso8601String(),
            'scope_label' => PlatformPlanPresentation::scopeLabel($version->published_scope),
        ];
    }

    private function statusLabel(PlanVersion $version): string
    {
        return PlatformPlanPresentation::versionStatusLabel((string) $version->status, true);
    }

    private function field(string $label, mixed $from, mixed $to, string $format = 'text'): array
    {
        $fromValue = $this->normalize($from);
        $toValue = $this->normalize($to);
        $changed = $fromValue !== $toValue;

        return [
            'label' => $label,
            'from' => $fromValue,
            'to' => $toValue,
            'from_display' => $fromValue ?? self::UNAVAILABLE,
            'to_display' => $toValue ?? self::UNAVAILABLE,
            'format' => $format,
            'change' => $changed ? 'modified' : 'unchanged',
            'change_label' => $changed ? 'Modificado' : 'Sin cambios',
        ];
    }

    private function normalize(mixed $value): ?string
    {
        if ($value === null || is_bool($value)) {
            if (is_bool($value)) {
                return $value ? 'Sí' : 'No';
            }

            return null;
        }

        $normalized = trim((string) $value);

        return $normalized === '' ? null : $normalized;
    }

    private function limitChanges(array $fromLimits, array $toLimits): array
    {
        $fromByKey = collect($fromLimits)->keyBy('feature_key');
        $toByKey = collect($toLimits)->keyBy('feature_key');
        $keys = $this->limitKeys($fromByKey, $toByKey);

        return $keys->map(function (string $key) use ($fromByKey, $toByKey): array {
            $fromLimit = $fromByKey->get($key);
            $toLimit = $toByKey->get($key);
            $fromValue = $fromLimit === null ? null : $this->limitDisplay($fromLimit);
            $toValue = $toLimit === null ? null : $this->limitDisplay($toLimit);

            if ($fromLimit === null) {
                $change = 'added';
                $changeLabel = 'Agregado';
            } elseif ($toLimit === null) {
                $change = 'removed';
                $changeLabel = 'Eliminado';
            } elseif ($this->sameLimit($fromLimit, $toLimit)) {
                $change = 'unchanged';
                $changeLabel = 'Sin cambios';
            } else {
                $change = 'modified';
                $changeLabel = 'Modificado';
            }

            return [
                'feature_key' => $key,
                'label' => $fromLimit['feature_label'] ?? $toLimit['feature_label'] ?? $key,
                'from' => $fromValue,
                'to' => $toValue,
                'from_display' => $fromValue ?? self::UNAVAILABLE,
                'to_display' => $toValue ?? self::UNAVAILABLE,
                'change' => $change,
                'change_label' => $changeLabel,
            ];
        })->all();
    }

    private function limitKeys(Collection $fromLimits, Collection $toLimits): Collection
    {
        $order = PlanVersionCommercial::limitKeys();

        return collect([...$fromLimits->keys()->all(), ...$toLimits->keys()->all()])
            ->unique()
            ->sort(function (string $left, string $right) use ($order): int {
                $leftPosition = array_search($left, $order, true);
                $rightPosition = array_search($right, $order, true);

                if ($leftPosition === false && $rightPosition === false) {
                    return strcmp($left, $right);
                }

                if ($leftPosition === false) {
                    return 1;
                }

                if ($rightPosition === false) {
                    return -1;
                }

                return $leftPosition <=> $rightPosition;
            })
            ->values();
    }

    private function sameLimit(array $fromLimit, array $toLimit): bool
    {
        return $fromLimit['limit_value'] === $toLimit['limit_value']
            && $fromLimit['limit_unit'] === $toLimit['limit_unit']
            && $fromLimit['enforcement'] === $toLimit['enforcement'];
    }

    private function limitDisplay(array $limit): string
    {
        return $limit['limit_value'].' '.$limit['limit_unit'].' · '.$limit['enforcement_label'];
    }

    private function summary(array $fieldGroups, array $limitChanges): array
    {
        $rows = [];

        foreach ($fieldGroups as $group) {
            foreach ($group['rows'] as $row) {
                $rows[] = $row;
            }
        }

        $counts = [
            'added' => 0,
            'removed' => 0,
            'modified' => 0,
            'unchanged' => 0,
        ];

        foreach ([...$rows, ...$limitChanges] as $row) {
            $counts[$row['change']]++;
        }

        $counts['total_changes'] = $counts['added'] + $counts['removed'] + $counts['modified'];

        return $counts;
    }
}
