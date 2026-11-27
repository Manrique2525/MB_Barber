<?php

namespace App\Support\Loyalty;

use Illuminate\Support\Facades\Artisan;
use Symfony\Component\Console\Output\BufferedOutput;

final readonly class ArtisanLoyaltyExpiryCommandInvoker implements LoyaltyExpiryCommandInvoker
{
    public function invoke(string $tenantPublicId, ?string $businessDate, bool $dryRun): array
    {
        $parameters = ['tenant' => $tenantPublicId];

        if ($businessDate !== null) {
            $parameters['--date'] = $businessDate;
        }

        if ($dryRun) {
            $parameters['--dry-run'] = true;
        }

        $output = new BufferedOutput;
        $exitCode = Artisan::call('loyalty:expire-lots', $parameters, $output);

        return [
            'exit_code' => (int) $exitCode,
            'output' => $output->fetch(),
        ];
    }
}
