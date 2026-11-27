<?php

namespace Tests\Feature\Agenda;

use App\Models\Barber;
use App\Models\BarberSchedule;
use App\Models\Branch;
use App\Models\Service;
use App\Services\Agenda\AppointmentAvailabilityService;
use App\Services\Agenda\BookingSettingsResolver;
use App\Support\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class AgendaStage32BlockHPerformanceTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    /** @var list<array{sql:string,time_ms:float,bindings_count:int,binding_types:list<string>}> */
    private array $queryLog = [];

    private bool $listenerRegistered = false;

    private function startListening(): void
    {
        $this->queryLog = [];
        DB::flushQueryLog();
        if (! $this->listenerRegistered) {
            DB::listen(function ($query): void {
                $this->queryLog[] = [
                    'sql' => $query->sql,
                    'time_ms' => (float) $query->time,
                    'bindings_count' => count($query->bindings),
                    'binding_types' => array_values(array_map(static fn ($b): string => get_debug_type($b), $query->bindings)),
                ];
            });
            $this->listenerRegistered = true;
        }
    }

    /** @return array{count:int,total_sql_ms:float,duplicates:list<array{sql:string,count:int}>,queries:list<array{sql:string,time_ms:float,bindings_count:int,binding_types:list<string>}>} */
    private function queryMetrics(): array
    {
        $counts = [];
        foreach ($this->queryLog as $q) {
            $counts[$q['sql']] = ($counts[$q['sql']] ?? 0) + 1;
        }
        $duplicates = [];
        foreach ($counts as $sql => $count) {
            if ($count > 1) {
                $duplicates[] = ['sql' => $sql, 'count' => $count];
            }
        }
        usort($duplicates, fn ($a, $b) => $b['count'] <=> $a['count']);

        return [
            'count' => count($this->queryLog),
            'total_sql_ms' => round(array_sum(array_column($this->queryLog, 'time_ms')), 3),
            'duplicates' => $duplicates,
            'queries' => $this->queryLog,
        ];
    }

    private function resetTenantContext(): void
    {
        app(TenantContext::class)->clear();
    }

    /** @return array<string,mixed> */
    private function runScenario(int $n): array
    {
        $this->resetTenantContext();
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-11-23 08:00:00', 'UTC')); // Monday

        $tenant = $this->createTenant('Perf '.$n, 'perf-'.$n.'-'.substr(bin2hex(random_bytes(3)), 0, 6));
        app(TenantContext::class)->setTenant($tenant);

        $branch = Branch::factory()->for($tenant)->create(['timezone' => 'America/Santo_Domingo', 'is_active' => true]);
        $service = Service::query()->create([
            'tenant_id' => $tenant->id, 'name' => 'Corte '.$n, 'duration_minutes' => 30,
            'buffer_before_minutes' => 5, 'buffer_after_minutes' => 5, 'price_minor' => 5000,
            'currency' => 'DOP', 'is_active' => true,
        ]);

        for ($i = 1; $i <= $n; $i++) {
            $barber = Barber::factory()->create(['tenant_id' => $tenant->id, 'is_active' => true, 'first_name' => 'B'.$n, 'last_name' => 'N'.$i]);
            BarberSchedule::query()->create([
                'tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'barber_id' => $barber->id,
                'day_of_week' => 1, 'start_time_local' => '09:00:00', 'end_time_local' => '17:00:00',
                'crosses_midnight' => false, 'is_active' => true,
            ]);
        }

        /** @var AppointmentAvailabilityService $svc */
        $svc = app(AppointmentAvailabilityService::class);
        $this->startListening();
        $t0 = hrtime(true);
        $result = $svc->availabilityForBranch($branch, '2026-11-23', [$service->id], null);
        $phpMs = (hrtime(true) - $t0) / 1_000_000;
        $metrics = $this->queryMetrics();
        $slotsTotal = array_sum(array_map(static fn ($b) => count($b['slots']), $result['barbers']));

        CarbonImmutable::setTestNow();

        return [
            'scenario' => "N={$n}",
            'barber_count' => $n,
            'result_barbers' => count($result['barbers']),
            'slots_total' => $slotsTotal,
            'php_total_ms' => round($phpMs, 3),
            'sql_total_ms' => $metrics['total_sql_ms'],
            'query_count' => $metrics['count'],
            'duplicate_query_count' => count($metrics['duplicates']),
            'duplicates' => $metrics['duplicates'],
            'queries' => $metrics['queries'],
        ];
    }

    private function writeReport(string $name, array $data): string
    {
        $dir = storage_path('framework/testing');
        if (! is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        $path = $dir.'/'.$name;
        file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return $path;
    }

    public function test_measure_availability_n1_n5_n20(): void
    {
        $r1 = $this->runScenario(1);
        $r5 = $this->runScenario(5);
        $r20 = $this->runScenario(20);

        $report = [
            'generated_at' => now()->toIso8601String(),
            'db' => [
                'database' => DB::connection()->getDatabaseName(),
                'host' => config('database.connections.mysql.host'),
                'port' => config('database.connections.mysql.port'),
            ],
            'static_estimate_formula' => '3 + 3N',
            'static_estimates' => ['N=1' => 6, 'N=5' => 18, 'N=20' => 63],
            'scenarios' => [$r1, $r5, $r20],
        ];
        $path = $this->writeReport('block-h-metrics.json', $report);

        $this->assertSame(1, $r1['result_barbers']);
        $this->assertSame(5, $r5['result_barbers']);
        $this->assertSame(20, $r20['result_barbers']);
        $this->assertGreaterThan(0, $r1['slots_total']);
        $this->assertFileExists($path);
    }

    public function test_measure_settings_cold_hot_same_scoped_instance(): void
    {
        $this->resetTenantContext();
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-11-23 08:00:00', 'UTC'));
        $tenant = $this->createTenant('Perf Cache', 'perf-cache-'.substr(bin2hex(random_bytes(3)), 0, 6));
        app(TenantContext::class)->setTenant($tenant);
        $branch = Branch::factory()->for($tenant)->create(['timezone' => 'America/Santo_Domingo', 'is_active' => true]);

        /** @var BookingSettingsResolver $resolver */
        $resolver = app(BookingSettingsResolver::class);
        $resolver->forget($tenant->id);

        $this->startListening();
        $t0 = hrtime(true);
        $resolver->resolve($tenant, $branch);
        $coldPhp = (hrtime(true) - $t0) / 1_000_000;
        $cold = $this->queryMetrics();

        $this->startListening();
        $t0 = hrtime(true);
        $resolver->resolve($tenant, $branch);
        $hotPhp = (hrtime(true) - $t0) / 1_000_000;
        $hot = $this->queryMetrics();

        $path = $this->writeReport('block-h-cache-metrics.json', [
            'generated_at' => now()->toIso8601String(),
            'db' => ['database' => DB::connection()->getDatabaseName(), 'host' => config('database.connections.mysql.host'), 'port' => config('database.connections.mysql.port')],
            'cold' => ['php_ms' => round($coldPhp, 3), 'sql_ms' => $cold['total_sql_ms'], 'query_count' => $cold['count'], 'queries' => $cold['queries']],
            'hot_same_scoped_instance' => ['php_ms' => round($hotPhp, 3), 'sql_ms' => $hot['total_sql_ms'], 'query_count' => $hot['count'], 'queries' => $hot['queries']],
        ]);

        $this->assertSame(0, $hot['count'], 'Hot resolve on same scoped instance should not query DB.');
        $this->assertGreaterThanOrEqual(1, $cold['count']);
        $this->assertFileExists($path);
        CarbonImmutable::setTestNow();
    }
}
