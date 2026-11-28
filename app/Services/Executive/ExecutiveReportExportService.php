<?php

namespace App\Services\Executive;

use App\Exceptions\ExecutiveReportExportException;
use App\Models\Tenant;
use App\Support\Executive\ExecutiveReportDefinitions;
use App\Support\Exports\SafeCsvWriter;
use App\Support\Exports\XlsxWriter;
use Generator;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ExecutiveReportExportService
{
    private const SHEETS = [
        'summary' => 'Resumen',
        'daily' => 'Evolucion',
        'services' => 'Servicios',
        'barbers' => 'Barberos',
        'branches' => 'Sucursales',
        'customers' => 'Clientes',
        'appointments' => 'Citas',
    ];

    public function __construct(
        private readonly ExecutiveReportService $reportService,
        private readonly SafeCsvWriter $csvWriter,
        private readonly XlsxWriter $xlsxWriter,
    ) {}

    public function csv(Tenant $tenant, array $filters): StreamedResponse
    {
        $this->prepare($tenant, $filters);

        return $this->csvWriter->stream(
            $this->flatten($tenant, $filters),
            $this->filename($filters, 'csv'),
        );
    }

    public function xlsx(Tenant $tenant, array $filters): BinaryFileResponse
    {
        $this->prepare($tenant, $filters);
        $path = $this->xlsxWriter->write($this->sheets($tenant, $filters));

        return response()->download($path, $this->filename($filters, 'xlsx'), [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ])->deleteFileAfterSend(true);
    }

    private function prepare(Tenant $tenant, array $filters): void
    {
        $report = (string) $filters['report'];
        $rows = $report === 'all'
            ? array_sum(array_map(
                fn (string $key): int => $key === 'all' ? 0 : $this->count($tenant, $filters, $key),
                array_keys(self::SHEETS),
            ))
            : $this->count($tenant, $filters, $report);

        if ($rows > ExecutiveReportDefinitions::MAX_EXPORT_ROWS) {
            $limit = number_format(ExecutiveReportDefinitions::MAX_EXPORT_ROWS, 0, ',', '.');

            throw new ExecutiveReportExportException('La exportación supera el límite de '.$limit.' registros. Reduce el rango o aplica filtros.');
        }
    }

    private function count(Tenant $tenant, array $filters, string $report): int
    {
        if ($report === (string) ($filters['report'] ?? '')) {
            return $this->reportService->count($tenant, $filters);
        }

        return $this->reportService->count($tenant, array_merge($filters, ['report' => $report]));
    }

    private function sheets(Tenant $tenant, array $filters): array
    {
        $reports = (string) $filters['report'] === 'all'
            ? array_keys(self::SHEETS)
            : [(string) $filters['report']];

        return collect($reports)
            ->map(fn (string $report): array => $this->sheet($tenant, $filters, $report))
            ->all();
    }

    private function sheet(Tenant $tenant, array $filters, string $report): array
    {
        $headers = $this->reportService->headers($report);

        return [
            'name' => self::SHEETS[$report] ?? 'Datos',
            'widths' => $this->widths($headers),
            'rows' => $this->tableRows($filters, $report, $headers, $this->rows($tenant, $filters, $report)),
        ];
    }

    private function flatten(Tenant $tenant, array $filters): Generator
    {
        foreach ($this->sheets($tenant, $filters) as $sheet) {
            foreach ($sheet['rows'] as $row) {
                yield $row['values'];
            }
        }
    }

    private function rows(Tenant $tenant, array $filters, string $report): Generator
    {
        $reportFilters = $report === (string) $filters['report']
            ? $filters
            : array_merge($filters, ['report' => $report]);

        foreach ($this->reportService->forExport($tenant, $reportFilters) as $row) {
            yield $row;
        }
    }

    private function tableRows(array $filters, string $report, array $headers, iterable $rows): Generator
    {
        $title = ExecutiveReportDefinitions::exportLabel($report);

        yield ['values' => [$title], 'style' => 'title'];
        yield ['values' => ['Reporte', $title], 'style' => 'label'];
        yield ['values' => ['Desde', (string) $filters['date_from']], 'style' => 'label'];
        yield ['values' => ['Hasta', (string) $filters['date_to']], 'style' => 'label'];
        yield ['values' => ['Sucursal', (string) $filters['branch']], 'style' => 'label'];
        yield ['values' => ['Barbero', (string) $filters['barber']], 'style' => 'label'];
        yield ['values' => ['Servicio', (string) $filters['service']], 'style' => 'label'];
        yield ['values' => ['Estado', ExecutiveReportDefinitions::statusLabel((string) $filters['status'])], 'style' => 'label'];
        yield ['values' => []];
        yield ['values' => $headers, 'style' => 'header'];

        foreach ($rows as $row) {
            yield ['values' => array_values($row), 'style' => 'default'];
        }
    }

    private function widths(array $headers): array
    {
        return collect($headers)
            ->map(fn (string $header): int => max(14, min(38, mb_strlen($header) + 10)))
            ->all();
    }

    private function filename(array $filters, string $format): string
    {
        $part = ExecutiveReportDefinitions::exportFilenamePart((string) $filters['report']);

        return $part.'-'.$filters['date_from'].'-'.$filters['date_to'].'.'.$format;
    }
}
