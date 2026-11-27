<?php

namespace App\Console\Commands;

use App\Models\LoyaltyAccount;
use App\Models\LoyaltyLedgerEntry;
use App\Models\LoyaltyPointLot;
use App\Models\Tenant;
use App\Support\AuditLogger;
use App\Support\Loyalty\LoyaltyBusinessDate;
use App\Support\Loyalty\LoyaltyLotExpiration;
use App\Support\Loyalty\LoyaltyLotExpiryProcessor;
use App\Support\Loyalty\LoyaltyRuleSnapshot;
use App\Support\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Throwable;

class ExpireLoyaltyLots extends Command
{
    protected $signature = 'loyalty:expire-lots
        {tenant : Identificador público del tenant}
        {--date= : Fecha comercial Y-m-d; por defecto la fecha actual del tenant}
        {--dry-run : Simula el vencimiento sin escribir datos ni generar movimientos}';

    protected $description = 'Vence lotes de puntos de un tenant de forma controlada y observable.';

    protected $aliases = ['mb:loyalty:expire-lots'];

    public function __construct(
        private readonly LoyaltyLotExpiryProcessor $engine,
        private readonly TenantContext $context,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $tenantPublicId = trim((string) $this->argument('tenant'));

        if ($tenantPublicId === '') {
            $this->error('Debe indicar el identificador público del tenant.');

            return self::FAILURE;
        }

        try {
            $tenant = $this->resolveTenant($tenantPublicId);
        } catch (Throwable $exception) {
            $this->error($this->errorSummary($exception));

            return self::FAILURE;
        }

        if ($tenant === null) {
            $this->error('Tenant no encontrado.');

            return self::FAILURE;
        }

        if ($tenant->is_active !== true) {
            $this->error('El tenant no permite esta operación.');

            return self::FAILURE;
        }

        $timezone = (string) ($tenant->timezone ?: config('app.timezone'));
        $businessDate = (string) ($this->option('date') ?: CarbonImmutable::now($timezone)->toDateString());

        try {
            LoyaltyBusinessDate::assertValid($businessDate);
        } catch (Throwable $exception) {
            $this->error($this->errorSummary($exception));

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $executedAt = CarbonImmutable::now()->toIso8601String();
        $previousTenant = $this->context->tenant();
        $this->context->setTenant($tenant);

        $reviewed = 0;
        $expired = 0;
        $skipped = 0;
        $errors = [];
        $accounts = [];
        $reconciliation = 'no evaluada';

        try {
            foreach ($this->candidateLots($tenant, $businessDate) as $lot) {
                $reviewed++;

                try {
                    $snapshot = LoyaltyRuleSnapshot::fromArray($lot->metadata['rule_snapshot'] ?? []);
                    $points = LoyaltyLotExpiration::expirablePoints($lot, $snapshot, $businessDate, (int) $tenant->id);

                    if ($points === 0 || $this->hasExistingExpiry($lot, $businessDate)) {
                        $skipped++;

                        continue;
                    }

                    $expired++;

                    if ($dryRun) {
                        continue;
                    }

                    $entry = $this->engine->expire($lot, $businessDate);

                    if ($entry === null) {
                        $expired--;
                        $skipped++;

                        continue;
                    }

                    $account = $lot->account;

                    if ($account instanceof LoyaltyAccount) {
                        $accounts[(int) $account->id] = $account;
                    }
                } catch (Throwable $exception) {
                    if (! $dryRun) {
                        $expired--;
                    }

                    $errors[] = $this->errorSummary($exception);
                }
            }

            if (! $dryRun && $accounts !== []) {
                $consistent = true;

                foreach ($accounts as $account) {
                    try {
                        if (! $this->engine->reconcile($account)->consistent) {
                            $consistent = false;
                        }
                    } catch (Throwable $exception) {
                        $consistent = false;
                        $errors[] = $this->errorSummary($exception);
                    }
                }

                $reconciliation = $consistent ? 'consistente' : 'inconsistente';
            }
        } catch (Throwable $exception) {
            $errors[] = $this->errorSummary($exception);
        } finally {
            if ($previousTenant !== null) {
                $this->context->setTenant($previousTenant);
            } else {
                $this->context->clear();
            }
        }

        $errorCount = count($errors);
        $result = $dryRun
            ? ($errorCount === 0 ? 'simulacion' : 'simulacion_con_errores')
            : ($errorCount === 0 && $reconciliation !== 'inconsistente' ? 'correcto' : 'errores_parciales');

        $this->line('Ejecución: '.$executedAt);
        $this->line(sprintf(
            '%sTenant: %s | Fecha comercial: %s | Revisados: %d | %s: %d | Omitidos: %d | Errores: %d | Reconciliación: %s | Resultado: %s',
            $dryRun ? '[simulación] ' : '',
            (string) $tenant->public_id,
            $businessDate,
            $reviewed,
            $dryRun ? 'Vencidos simulados' : 'Vencidos',
            $expired,
            $skipped,
            $errorCount,
            $reconciliation,
            $result,
        ));

        foreach ($errors as $index => $error) {
            $this->error('Error '.($index + 1).': '.$error);
        }

        if (! $dryRun) {
            $this->recordAudit(
                $tenant,
                $businessDate,
                $executedAt,
                $reviewed,
                $expired,
                $skipped,
                $errorCount,
                $reconciliation,
                $result,
            );
        }

        return $errorCount === 0 && $reconciliation !== 'inconsistente' ? self::SUCCESS : self::FAILURE;
    }

    protected function resolveTenant(string $publicId): ?Tenant
    {
        return Tenant::query()->where('public_id', $publicId)->first();
    }

    /** @return iterable<LoyaltyPointLot> */
    protected function candidateLots(Tenant $tenant, string $businessDate): iterable
    {
        $timezone = (string) ($tenant->timezone ?: config('app.timezone'));
        $cutoff = CarbonImmutable::createFromFormat('!Y-m-d', $businessDate, $timezone)
            ->endOfDay()
            ->utc();

        return LoyaltyPointLot::query()
            ->where('tenant_id', $tenant->id)
            ->whereIn('status', [
                LoyaltyPointLot::STATUS_AVAILABLE,
                LoyaltyPointLot::STATUS_PARTIALLY_CONSUMED,
            ])
            ->where('remaining_points', '>', 0)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', $cutoff)
            ->orderBy('expires_at')
            ->orderBy('id')
            ->get();
    }

    protected function hasExistingExpiry(LoyaltyPointLot $lot, string $businessDate): bool
    {
        return LoyaltyLedgerEntry::query()
            ->where('tenant_id', $lot->tenant_id)
            ->where('idempotency_key', LoyaltyLotExpiration::idempotencyKey($lot, $businessDate))
            ->exists();
    }

    protected function recordAudit(
        Tenant $tenant,
        string $businessDate,
        string $executedAt,
        int $reviewed,
        int $expired,
        int $skipped,
        int $errorCount,
        string $reconciliation,
        string $result,
    ): void {
        AuditLogger::log(
            'loyalty_lots.expire',
            'loyalty',
            $errorCount === 0 ? 'success' : 'partial_error',
            tenantId: (int) $tenant->id,
            context: [
                'origen' => 'consola',
                'tenant_public_id' => (string) $tenant->public_id,
                'fecha_comercial' => $businessDate,
                'ejecutado_en' => $executedAt,
                'revisados' => $reviewed,
                'vencidos' => $expired,
                'omitidos' => $skipped,
                'errores' => $errorCount,
                'reconciliacion' => $reconciliation,
                'resultado' => $result,
            ],
        );
    }

    private function errorSummary(Throwable $exception): string
    {
        $message = preg_replace(
            [
                '/\b(password|token|secret|credential|authorization|cookie|session|hash|hint|qr)\s*[=:]\s*[^\s,;]+/i',
                '/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/',
                '/\b[a-fA-F0-9]{32,}\b/',
                '/\b\d{10,}\b/',
            ],
            ['$1=[redactado]', '[correo]', '[hash]', '[numero]'],
            $exception->getMessage(),
        ) ?? $exception->getMessage();

        return $exception::class.': '.Str::limit(preg_replace('/\s+/', ' ', $message) ?? $message, 180);
    }
}
