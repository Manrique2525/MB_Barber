<?php

namespace App\Providers;

use App\Models\BarberSchedule;
use App\Models\BarberTimeOff;
use App\Models\BookingSetting;
use App\Models\CommissionRule;
use App\Models\LoyaltyCard;
use App\Models\LoyaltyProgram;
use App\Models\TenantMembership;
use App\Policies\BarberSchedulePolicy;
use App\Policies\BarberTimeOffPolicy;
use App\Policies\BookingSettingPolicy;
use App\Policies\CommissionRulePolicy;
use App\Policies\LoyaltyCardPolicy;
use App\Policies\LoyaltyProgramPolicy;
use App\Services\Agenda\BookingSettingsResolver;
use App\Services\Loyalty\LoyaltyLedgerExpiryProcessor;
use App\Support\Loyalty\ArtisanLoyaltyExpiryCommandInvoker;
use App\Support\Loyalty\D05PendingPointsCalculator;
use App\Support\Loyalty\DatabaseLoyaltyExpiryTenantSource;
use App\Support\Loyalty\LoyaltyExpiryCommandInvoker;
use App\Support\Loyalty\LoyaltyExpiryTenantSource;
use App\Support\Loyalty\LoyaltyLotExpiryProcessor;
use App\Support\Loyalty\PointsCalculator;
use App\Support\LoyaltyCardValidationLimiter;
use App\Support\TenantContext;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(TenantContext::class);
        $this->app->scoped(BookingSettingsResolver::class);
        $this->app->bind(PointsCalculator::class, D05PendingPointsCalculator::class);
        $this->app->bind(LoyaltyLotExpiryProcessor::class, LoyaltyLedgerExpiryProcessor::class);
        $this->app->bind(LoyaltyExpiryTenantSource::class, DatabaseLoyaltyExpiryTenantSource::class);
        $this->app->bind(LoyaltyExpiryCommandInvoker::class, ArtisanLoyaltyExpiryCommandInvoker::class);
    }

    public function boot(): void
    {
        Gate::policy(BookingSetting::class, BookingSettingPolicy::class);
        Gate::policy(BarberSchedule::class, BarberSchedulePolicy::class);
        Gate::policy(BarberTimeOff::class, BarberTimeOffPolicy::class);
        Gate::policy(CommissionRule::class, CommissionRulePolicy::class);
        Gate::policy(LoyaltyCard::class, LoyaltyCardPolicy::class);
        Gate::policy(LoyaltyProgram::class, LoyaltyProgramPolicy::class);

        RateLimiter::for(LoyaltyCardValidationLimiter::NAME, fn (Request $request) => Limit::perMinute(
            LoyaltyCardValidationLimiter::ATTEMPTS_PER_MINUTE,
        )->by(LoyaltyCardValidationLimiter::key($request)));

        Gate::define('view-system-status', function ($user): bool {
            return TenantMembership::query()
                ->withoutGlobalScope('tenant')
                ->where('user_id', $user->id)
                ->where('is_active', true)
                ->whereHas('role', fn ($query) => $query
                    ->withoutGlobalScope('tenant')
                    ->where('slug', 'owner'))
                ->exists();
        });
    }
}
