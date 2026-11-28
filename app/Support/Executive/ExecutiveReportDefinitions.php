<?php

namespace App\Support\Executive;

use App\Models\Appointment;

final class ExecutiveReportDefinitions
{
    public const FILTER_STATUSES = [
        'all',
        Appointment::STATUS_PENDING,
        Appointment::STATUS_CONFIRMED,
        Appointment::STATUS_CHECKED_IN,
        Appointment::STATUS_IN_SERVICE,
        Appointment::STATUS_COMPLETED,
        Appointment::STATUS_CANCELLED,
        Appointment::STATUS_NO_SHOW,
    ];

    public const STATUS_LABELS = [
        'all' => 'Todos los estados',
        Appointment::STATUS_PENDING => 'Pendiente',
        Appointment::STATUS_CONFIRMED => 'Confirmada',
        Appointment::STATUS_CHECKED_IN => 'Check-in',
        Appointment::STATUS_IN_SERVICE => 'En servicio',
        Appointment::STATUS_COMPLETED => 'Completada',
        Appointment::STATUS_CANCELLED => 'Cancelada',
        Appointment::STATUS_NO_SHOW => 'No asistió',
    ];

    public const PER_PAGE = [15, 25, 50];

    public const MAX_RANGE_DAYS = 365;

    public const MAX_EXPORT_ROWS = 5000;

    public const EXPORT_FORMATS = ['csv', 'xlsx'];

    public const REPORTS = [
        'summary' => [
            'label' => 'Resumen operativo',
            'description' => 'Indicadores reales derivados de citas, servicios y clientes del espacio.',
            'filename' => 'resumen-ejecutivo',
            'formats' => ['csv', 'xlsx'],
        ],
        'daily' => [
            'label' => 'Evolución diaria de citas',
            'description' => 'Citas agrupadas por día, semana o mes según el rango consultado.',
            'filename' => 'evolucion-citas',
            'formats' => ['csv', 'xlsx'],
        ],
        'services' => [
            'label' => 'Servicios más reservados',
            'description' => 'Servicios reservados en citas, agrupados desde el snapshot de cada cita.',
            'filename' => 'servicios-reservados',
            'formats' => ['csv', 'xlsx'],
        ],
        'barbers' => [
            'label' => 'Actividad por barbero',
            'description' => 'Citas atribuidas a cada barbero, sin importes ni comisiones.',
            'filename' => 'actividad-barberos',
            'formats' => ['csv', 'xlsx'],
        ],
        'branches' => [
            'label' => 'Actividad por sucursal',
            'description' => 'Citas atribuidas a cada sucursal del espacio.',
            'filename' => 'actividad-sucursales',
            'formats' => ['csv', 'xlsx'],
        ],
        'customers' => [
            'label' => 'Clientes nuevos y recurrentes',
            'description' => 'Altas del periodo y clientes con al menos dos citas completadas en el periodo.',
            'filename' => 'clientes-nuevos-recurrentes',
            'formats' => ['csv', 'xlsx'],
        ],
        'appointments' => [
            'label' => 'Detalle de citas',
            'description' => 'Citas del periodo con estado, sucursal, barbero, cliente y servicios reservados.',
            'filename' => 'detalle-citas',
            'formats' => ['csv', 'xlsx'],
        ],
        'all' => [
            'label' => 'Libro ejecutivo completo',
            'description' => 'Todos los reportes disponibles en un solo archivo de Excel.',
            'filename' => 'libro-ejecutivo',
            'formats' => ['xlsx'],
        ],
    ];

    public const UNAVAILABLE_METRICS = [
        [
            'label' => 'Ventas e ingresos por periodo',
            'reason' => 'No existe un módulo de ventas con comprobantes reales; las citas no se cuentan como ventas.',
        ],
        [
            'label' => 'Ticket promedio y comparación comercial',
            'reason' => 'Requieren ventas reales y no pueden derivarse del precio estimado de las citas.',
        ],
        [
            'label' => 'Pagos y métodos de pago',
            'reason' => 'No hay tablas de pagos, métodos de pago ni reembolsos en el esquema actual.',
        ],
        [
            'label' => 'Comisiones y ledger de comisiones',
            'reason' => 'Solo existen reglas de comisión; D-04 mantiene pendiente el cálculo y registro contable.',
        ],
        [
            'label' => 'Utilidad, margen o ganancias',
            'reason' => 'No hay costos, cargos ni asientos contables que permitan calcularlos sin inventar reglas.',
        ],
    ];

    public static function reportValues(): array
    {
        return array_keys(self::REPORTS);
    }

    public static function exportReport(string $report): ?array
    {
        return self::REPORTS[$report] ?? null;
    }

    public static function exportFormats(string $report): array
    {
        return self::exportReport($report)['formats'] ?? [];
    }

    public static function exportFilenamePart(string $report): string
    {
        return self::exportReport($report)['filename'] ?? 'reporte';
    }

    public static function exportLabel(string $report): string
    {
        return self::exportReport($report)['label'] ?? 'Reporte';
    }

    public static function statusLabel(string $status): string
    {
        return self::STATUS_LABELS[$status] ?? 'Todos los estados';
    }
}
