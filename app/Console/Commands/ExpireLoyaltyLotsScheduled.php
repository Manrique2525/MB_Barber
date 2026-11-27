<?php

namespace App\Console\Commands;

use App\Support\Loyalty\LoyaltyBusinessDate;
use App\Support\Loyalty\LoyaltyExpiryCommandInvoker;
use App\Support\Loyalty\LoyaltyExpiryTenantSource;
use App\Support\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class ExpireLoyaltyLotsScheduled extends Command
{
    protected $signature = 'loyalty:expire-lots:scheduled
        {--date= : Fecha comercial Y-m-d opcional; por defecto cada tenant resuelve la suya}
        {--dry-run : Simula el vencimiento sin escribir datos ni generar movimientos}
        {--run-id= : Identificador de ejecución para correlacionar logs}
        {--limit= : Número máximo de tenants a procesar en esta ejecución}';

    protected $description = 'Orquesta el vencimiento programado de puntos por lote, tenant por tenant.';

    public function __construct(
        private readonly LoyaltyExpiryTenantSource $source,
        private readonly LoyaltyExpiryCommandInvoker $invoker,
        private readonly TenantContext $context,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $rawRunId = preg_replace('/\s+/', ' ', trim((string) ($this->option('run-id') ?? ''))) ?? '';
        $runId = Str::limit($rawRunId !== '' ? $rawRunId : (string) Str::ulid(), 80, '');
        $startedAt = CarbonImmutable::now()->toIso8601String();
        $startedAtMicro = microtime(true);

        try {
            $date = $this->resolveDate();
        } catch (Throwable $exception) {
            $this->error($this->errorSummary($exception));

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $chunkSize = max(1, (int) config('loyalty.expiry.scheduler.chunk_size', 100));
        $configuredLimit = max(0, (int) config('loyalty.expiry.scheduler.tenant_limit', 0));
        $optionLimit = (int) $this->option('limit');
        $limit = $optionLimit > 0 ? $optionLimit : $configuredLimit;

        try {
            $tenants = $this->source->tenants($chunkSize);
        } catch (Throwable $exception) {
            $payload = $this->summaryPayload(
                $runId,
                $startedAt,
                $startedAtMicro,
                [],
                [['tenant_public_id' => null, 'motivo' => $this->errorSummary($exception)]],
                $dryRun,
                $date,
            );
            $this->writeSummary($payload);
            $this->error('No fue posible enumerar los tenants elegibles.');

            return self::FAILURE;
        }

        if ($limit > 0) {
            $tenants = array_slice($tenants, 0, $limit);
        }

        $previousTenant = $this->context->tenant();
        $results = [];
        $failures = [];
        $seen = [];

        foreach ($tenants as $tenant) {
            if ($tenant->is_active !== true) {
                continue;
            }

            $publicId = trim((string) $tenant->public_id);

            if ($publicId === '' || isset($seen[$publicId])) {
                continue;
            }

            $seen[$publicId] = true;

            try {
                $this->context->setTenant($tenant);
                $result = $this->invoker->invoke($publicId, $date, $dryRun);
                $exitCode = (int) ($result['exit_code'] ?? self::FAILURE);
                $summary = $this->parseSummary((string) ($result['output'] ?? ''));

                $results[] = [
                    'tenant_public_id' => $publicId,
                    'exit_code' => $exitCode,
                    'resultado' => $summary['resultado'],
                    'revisados' => $summary['revisados'],
                    'vencidos' => $summary['vencidos'],
                    'omitidos' => $summary['omitidos'],
                    'errores' => $summary['errores'],
                    'reconciliacion' => $summary['reconciliacion'],
                ];

                if ($exitCode !== self::SUCCESS) {
                    $failures[] = [
                        'tenant_public_id' => $publicId,
                        'motivo' => 'exit_code='.$exitCode.' resultado='.($summary['resultado'] ?? 'desconocido'),
                    ];
                }
            } catch (Throwable $exception) {
                $failures[] = [
                    'tenant_public_id' => $publicId,
                    'motivo' => $this->errorSummary($exception),
                ];
            } finally {
                $this->context->clear();
            }
        }

        if ($previousTenant !== null) {
            $this->context->setTenant($previousTenant);
        } else {
            $this->context->clear();
        }

        $payload = $this->summaryPayload($runId, $startedAt, $startedAtMicro, $results, $failures, $dryRun, $date);
        $payload['tenants_evaluados'] = count($seen);
        $this->writeSummary($payload);

        $this->line(sprintf(
            'Resumen: %s | run_id=%s | inicio=%s | fin=%s | duración_ms=%d | evaluados=%d | procesados=%d | fallidos=%d | vencidos=%d | omitidos=%d',
            $payload['estado'],
            $payload['run_id'],
            $payload['inicio'],
            $payload['fin'],
            $payload['duracion_ms'],
            $payload['tenants_evaluados'],
            $payload['tenants_procesados'],
            $payload['tenants_fallidos'],
            $payload['lotes_vencidos'],
            $payload['lotes_omitidos'],
        ));

        foreach ($failures as $index => $failure) {
            $this->error('Fallo '.($index + 1).': tenant='.($failure['tenant_public_id'] ?? 'n/a').' | '.$failure['motivo']);
        }

        return $failures === [] ? self::SUCCESS : self::FAILURE;
    }

    private function resolveDate(): ?string
    {
        $value = trim((string) ($this->option('date') ?? ''));

        if ($value === '') {
            return null;
        }

        LoyaltyBusinessDate::assertValid($value);

        return $value;
    }

    private function parseSummary(string $output): array
    {
        return [
            'resultado' => $this->matchText($output, 'Resultado'),
            'revisados' => $this->matchCount($output, 'Revisados'),
            'vencidos' => $this->matchCount($output, 'Vencidos(?: simulados)?'),
            'omitidos' => $this->matchCount($output, 'Omitidos'),
            'errores' => $this->matchCount($output, 'Errores'),
            'reconciliacion' => $this->matchText($output, 'Reconciliación'),
        ];
    }

    private function matchCount(string $output, string $label): ?int
    {
        if (preg_match('/(?:^|\s)'.$label.': (\d+)/', $output, $matches) !== 1) {
            return null;
        }

        return (int) $matches[1];
    }

    private function matchText(string $output, string $label): ?string
    {
        if (preg_match('/(?:^|\s)'.$label.': (\S+)/u', $output, $matches) !== 1) {
            return null;
        }

        return (string) $matches[1];
    }

    private function summaryPayload(
        string $runId,
        string $startedAt,
        float $startedAtMicro,
        array $results,
        array $failures,
        bool $dryRun,
        ?string $date,
    ): array {
        $vencidos = 0;
        $omitidos = 0;
        $errores = count($failures);

        foreach ($results as $result) {
            $vencidos += is_int($result['vencidos'] ?? null) ? $result['vencidos'] : 0;
            $omitidos += is_int($result['omitidos'] ?? null) ? $result['omitidos'] : 0;
            $errores += is_int($result['errores'] ?? null) ? $result['errores'] : 0;
        }

        return [
            'run_id' => $runId,
            'origen' => 'scheduler',
            'estado' => $failures === [] ? 'completado' : 'incompleto',
            'inicio' => $startedAt,
            'fin' => CarbonImmutable::now()->toIso8601String(),
            'duracion_ms' => (int) round((microtime(true) - $startedAtMicro) * 1000),
            'simulacion' => $dryRun,
            'fecha_comercial' => $date,
            'tenants_evaluados' => 0,
            'tenants_procesados' => count($results),
            'tenants_fallidos' => count($failures),
            'lotes_vencidos' => $vencidos,
            'lotes_omitidos' => $omitidos,
            'errores' => $errores,
            'resultados' => $results,
            'fallos' => $failures,
        ];
    }

    private function writeSummary(array $payload): void
    {
        $channel = trim((string) config('loyalty.expiry.scheduler.log_channel', ''));
        $logger = $channel === '' ? Log::getFacadeRoot() : Log::channel($channel);
        $logger->info('loyalty_lots.scheduled_expiry', $payload);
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
