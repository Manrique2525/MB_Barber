<?php

namespace App\Console\Scheduling;

use Illuminate\Console\Scheduling\Schedule;

final class LoyaltyExpirySchedule
{
    public const COMMAND = 'loyalty:expire-lots:scheduled';

    public static function register(Schedule $schedule): void
    {
        if (! (bool) config('loyalty.expiry.scheduler.enabled', true)) {
            return;
        }

        $event = $schedule->command(self::COMMAND)
            ->name('loyalty-expiry-scheduled')
            ->cron((string) config('loyalty.expiry.scheduler.expression', '0 0 * * *'))
            ->timezone((string) (config('loyalty.expiry.scheduler.timezone') ?: config('app.timezone')))
            ->withoutOverlapping(max(1, (int) config('loyalty.expiry.scheduler.overlap_ttl', 120)));

        if ((bool) config('loyalty.expiry.scheduler.distributed_lock', false)) {
            $event->onOneServer();
        }
    }
}
