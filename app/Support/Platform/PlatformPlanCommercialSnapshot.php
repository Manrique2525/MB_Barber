<?php

namespace App\Support\Platform;

use App\Models\PlanVersion;
use App\Support\Currency;
use App\Support\Money;
use Illuminate\Support\Facades\Schema;

final class PlatformPlanCommercialSnapshot
{
    public static function available(): bool
    {
        return Schema::hasTable('plan_version_limits')
            && Schema::hasColumn('plan_versions', 'monthly_price_minor');
    }

    public static function forVersion(PlanVersion $version): array
    {
        if (self::available()) {
            $version->loadMissing('limits');
        }

        $currencyCode = $version->currency_code === null ? null : (string) $version->currency_code;
        $scale = $currencyCode === null ? null : Currency::scale($currencyCode);
        $monthlyMinor = $version->monthly_price_minor === null
            ? null
            : (int) $version->monthly_price_minor;
        $annualMinor = $version->annual_price_minor === null
            ? null
            : (int) $version->annual_price_minor;
        $billingPeriod = $version->billing_period === null
            ? null
            : (string) $version->billing_period;

        $limits = $version->relationLoaded('limits')
            ? $version->limits->map(fn ($limit): array => [
                'public_id' => $limit->public_id,
                'feature_key' => (string) $limit->feature_key,
                'feature_label' => PlanVersionCommercial::limitLabel((string) $limit->feature_key),
                'limit_value' => (int) $limit->limit_value,
                'limit_unit' => (string) $limit->limit_unit,
                'enforcement' => (string) $limit->enforcement,
                'enforcement_label' => PlanVersionCommercial::enforcementLabel((string) $limit->enforcement),
            ])->all()
            : [];

        return [
            'currency_code' => $currencyCode,
            'monthly_price_minor' => $monthlyMinor,
            'annual_price_minor' => $annualMinor,
            'monthly_price' => $monthlyMinor === null || $scale === null
                ? null
                : Money::decimal($monthlyMinor, $scale),
            'annual_price' => $annualMinor === null || $scale === null
                ? null
                : Money::decimal($annualMinor, $scale),
            'monthly_price_display' => $monthlyMinor === null || $currencyCode === null || $scale === null
                ? null
                : Money::format($monthlyMinor, $currencyCode, $scale),
            'annual_price_display' => $annualMinor === null || $currencyCode === null || $scale === null
                ? null
                : Money::format($annualMinor, $currencyCode, $scale),
            'billing_period' => $billingPeriod,
            'billing_period_label' => PlanVersionCommercial::billingPeriodLabel($billingPeriod),
            'limits' => $limits,
        ];
    }
}
