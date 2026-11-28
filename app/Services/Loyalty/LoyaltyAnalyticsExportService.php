<?php

namespace App\Services\Loyalty;

use App\Exceptions\LoyaltyAnalyticsExportException;
use App\Models\LoyaltyProgram;
use App\Models\Tenant;
use App\Support\Exports\SafeCsvWriter;
use App\Support\Exports\XlsxWriter;
use App\Support\Loyalty\LoyaltyAnalyticsDefinitions;
use Generator;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class LoyaltyAnalyticsExportService
{
    private const SHEETS = [
        'summary' => 'Resumen',
        'account_balances' => 'Saldos por cliente',
        'movements' => 'Movimientos',
        'expirations' => 'Vencimientos',
        'programs' => 'Programas',
        'series' => 'Evolución',
    ];

    public function __construct(
        private readonly LoyaltyAnalyticsReadService $readService,
        private readonly SafeCsvWriter $csvWriter,
        private readonly XlsxWriter $xlsxWriter,
    ) {}

    public function csv(Tenant $tenant, array $filters): StreamedResponse
    {
        $context = $this->prepare($tenant, $filters);
        $sheets = $this->sheets($tenant, $filters, $context);

        return $this->csvWriter->stream(
            $this->flatten($sheets),
            $this->filename($filters, 'csv'),
        );
    }

    public function xlsx(Tenant $tenant, array $filters): BinaryFileResponse
    {
        $context = $this->prepare($tenant, $filters);
        $sheets = $this->sheets($tenant, $filters, $context);
        $path = $this->xlsxWriter->write($sheets);

        return response()->download($path, $this->filename($filters, 'xlsx'), [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ])->deleteFileAfterSend(true);
    }

    private function prepare(Tenant $tenant, array $filters): array
    {
        $context = $this->readService->exportSummary($tenant, $filters);
        $context['program_label'] = $this->programLabel($tenant, (string) $filters['program']);
        $rows = $this->rowCount((string) $filters['report'], $context);

        if ($rows > LoyaltyAnalyticsDefinitions::MAX_EXPORT_ROWS) {
            $limit = number_format(LoyaltyAnalyticsDefinitions::MAX_EXPORT_ROWS, 0, ',', '.');

            throw new LoyaltyAnalyticsExportException('La exportación supera el límite de '.$limit.' registros. Reduce el rango o aplica filtros.');
        }

        return $context;
    }

    private function sheets(Tenant $tenant, array $filters, array $context): array
    {
        $reports = $filters['report'] === 'all'
            ? array_keys(self::SHEETS)
            : [(string) $filters['report']];

        return collect($reports)
            ->map(fn (string $report): array => $this->sheet($tenant, $filters, $context, $report))
            ->all();
    }

    private function sheet(Tenant $tenant, array $filters, array $context, string $report): array
    {
        $title = LoyaltyAnalyticsDefinitions::exportLabel($report);

        return match ($report) {
            'summary' => $this->table($tenant, $filters, $context, self::SHEETS[$report], $title, [
                'Indicador', 'Valor', 'Detalle',
            ], $this->summaryData($context), [34, 18, 58]),
            'account_balances' => $this->table($tenant, $filters, $context, self::SHEETS[$report], $title, [
                'Cliente', 'Identificador público', 'Programa', 'Estado', 'Saldo disponible',
                'Puntos históricos', 'Puntos vencidos', 'Puntos revertidos', 'Ajustes', 'Visitas', 'Movimientos en periodo',
            ], $this->accountBalanceData($tenant, $filters), [24, 24, 24, 14, 18, 18, 18, 18, 14, 12, 20]),
            'movements' => $this->table($tenant, $filters, $context, self::SHEETS[$report], $title, [
                'Fecha', 'Tipo de movimiento', 'Cliente', 'Identificador público', 'Programa',
                'A favor', 'Cargo', 'Saldo neto',
            ], $this->movementData($tenant, $filters), [14, 28, 24, 24, 24, 14, 14, 14]),
            'expirations' => $this->table($tenant, $filters, $context, self::SHEETS[$report], $title, [
                'Concepto', 'Puntos', 'Cuentas afectadas', 'Detalle',
            ], $this->expirationData($context), [34, 14, 20, 58]),
            'programs' => $this->table($tenant, $filters, $context, self::SHEETS[$report], $title, [
                'Programa', 'Estado', 'Cuentas', 'Cuentas con actividad', 'Saldo disponible',
            ], $this->programData($context), [30, 14, 14, 24, 20]),
            'series' => $this->table($tenant, $filters, $context, self::SHEETS[$report], $title, [
                'Periodo', 'Fecha de inicio', 'Movimientos', 'Clientes activos', 'Puntos devengados', 'Puntos vencidos',
            ], $this->seriesData($context), [18, 18, 16, 18, 20, 18]),
            default => $this->table($tenant, $filters, $context, 'Datos', $title, ['Detalle'], [], [40]),
        };
    }

    private function table(Tenant $tenant, array $filters, array $context, string $name, string $title, array $headers, iterable $data, array $widths): array
    {
        return [
            'name' => $name,
            'widths' => $widths,
            'rows' => $this->tableRows($filters, $context, $title, $headers, $data),
        ];
    }

    private function tableRows(array $filters, array $context, string $title, array $headers, iterable $data): Generator
    {
        yield ['values' => [$title], 'style' => 'title'];
        yield ['values' => ['Reporte', $title], 'style' => 'label'];
        yield ['values' => ['Desde', (string) $filters['date_from']], 'style' => 'label'];
        yield ['values' => ['Hasta', (string) $filters['date_to']], 'style' => 'label'];
        yield ['values' => ['Programa', (string) $context['program_label']], 'style' => 'label'];
        yield ['values' => ['Tipo de movimiento', LoyaltyAnalyticsDefinitions::filterMovementLabel((string) $filters['movement'])], 'style' => 'label'];
        yield ['values' => ['Estado', LoyaltyAnalyticsDefinitions::statusLabel((string) $filters['status'])], 'style' => 'label'];
        yield ['values' => []];
        yield ['values' => $headers, 'style' => 'header'];

        foreach ($data as $row) {
            yield ['values' => array_values($row), 'style' => 'default'];
        }
    }

    private function summaryData(array $context): array
    {
        $kpis = $context['kpis'];

        return [
            ['Cuentas de lealtad', $kpis['accounts'], 'Cuentas del espacio según los filtros aplicados'],
            ['Cuentas con actividad', $kpis['accounts_with_activity'], 'Al menos un movimiento de ledger en el periodo'],
            ['Cuentas sin actividad', $kpis['accounts_without_activity'], 'Sin movimientos de ledger en el periodo'],
            ['Saldo disponible', $kpis['available_points'], 'Suma del ledger hasta la fecha final'],
            ['Puntos devengados', $kpis['earned_points'], 'Acumulaciones sale.earn del periodo'],
            ['Puntos vencidos', $kpis['expired_points'], 'Débitos lot.expire del periodo'],
            ['Puntos revertidos', $kpis['reverted_points'], 'Reversiones por reembolso o cancelación'],
            ['Puntos próximos a vencer', $kpis['expiring_points'], 'Lotes activos en los siguientes '.LoyaltyAnalyticsDefinitions::EXPIRING_WINDOW_DAYS.' días'],
            ['Cuentas con puntos próximos a vencer', $kpis['expiring_accounts'], 'Cuentas con lotes próximos a vencer'],
            ['Puntos pendientes', 'No disponible', 'D-05 continúa pendiente; no se calcula ni se simula'],
        ];
    }

    private function accountBalanceData(Tenant $tenant, array $filters): Generator
    {
        foreach ($this->readService->accountBalancesForExport($tenant, $filters) as $row) {
            yield [
                $row['customer'],
                $row['customer_public_id'],
                $row['program'],
                $row['program_status'],
                $row['available_points'],
                $row['historical_points'],
                $row['expired_points'],
                $row['reverted_points'],
                $row['adjustment_points'],
                $row['visits'],
                $row['period_movements'],
            ];
        }
    }

    private function movementData(Tenant $tenant, array $filters): Generator
    {
        foreach ($this->readService->movementsForExport($tenant, $filters) as $row) {
            yield [
                $row['date'],
                $row['type_label'],
                $row['customer'],
                $row['customer_public_id'],
                $row['program'],
                $row['credited_points'],
                $row['debited_points'],
                $row['net_points'],
            ];
        }
    }

    private function expirationData(array $context): array
    {
        $kpis = $context['kpis'];

        return [
            [
                'Vencidos en el periodo',
                $kpis['expired_points'],
                null,
                'Débitos lot.expire contabilizados en el periodo',
            ],
            [
                'Próximos a vencer ('.LoyaltyAnalyticsDefinitions::EXPIRING_WINDOW_DAYS.' días)',
                $kpis['expiring_points'],
                $kpis['expiring_accounts'],
                'Lotes activos o parcialmente consumidos con saldo disponible',
            ],
        ];
    }

    private function programData(array $context): Generator
    {
        foreach ($context['programs'] as $program) {
            yield [
                (string) $program['name'],
                $program['active'] ? 'Activo' : 'Inactivo',
                (int) $program['accounts'],
                (int) $program['accounts_with_activity'],
                (int) $program['available_points'],
            ];
        }
    }

    private function seriesData(array $context): Generator
    {
        foreach ($context['series']['points'] as $point) {
            yield [
                (string) $point['label'],
                (string) $point['key'],
                (int) $point['movements'],
                (int) $point['active_customers'],
                (int) $point['earned_points'],
                (int) $point['expired_points'],
            ];
        }
    }

    private function rowCount(string $report, array $context): int
    {
        $counts = [
            'summary' => count($this->summaryData($context)),
            'account_balances' => (int) $context['account_count'],
            'movements' => (int) $context['movement_count'],
            'expirations' => count($this->expirationData($context)),
            'programs' => count($context['programs']),
            'series' => count($context['series']['points']),
        ];

        if ($report === 'all') {
            return array_sum($counts);
        }

        return $counts[$report] ?? 0;
    }

    private function programLabel(Tenant $tenant, string $program): string
    {
        if ($program === 'all') {
            return 'Todos los programas';
        }

        $name = LoyaltyProgram::query()
            ->where('tenant_id', $tenant->id)
            ->where('public_id', $program)
            ->value('name');

        return is_string($name) && $name !== '' ? $name : 'Programa no disponible';
    }

    private function flatten(iterable $sheets): Generator
    {
        foreach ($sheets as $sheet) {
            foreach ($sheet['rows'] as $row) {
                yield array_values((array) ($row['values'] ?? $row));
            }
        }
    }

    private function filename(array $filters, string $format): string
    {
        $report = (string) $filters['report'];

        return 'mb-barber-lealtad-'.LoyaltyAnalyticsDefinitions::exportFilenamePart($report)
            .'-'.(string) $filters['date_from']
            .'-'.(string) $filters['date_to']
            .'.'.$format;
    }
}
