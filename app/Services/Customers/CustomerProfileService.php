<?php

namespace App\Services\Customers;

use App\Models\Appointment;
use App\Models\Customer;
use App\Models\LoyaltyAccount;
use App\Models\LoyaltyCard;
use App\Models\LoyaltyLedgerEntry;
use App\Models\Tenant;
use App\Services\Agenda\TenantTimezoneResolver;
use App\Services\Loyalty\CustomerLoyaltyReadService;
use App\Support\Executive\ExecutiveReportDefinitions;
use App\Support\Loyalty\CustomerLoyaltyHistoryPresenter;
use App\Support\Money;
use App\Support\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final readonly class CustomerProfileService
{
    private const PER_PAGE = 10;

    private const MAX_PAGE = 100;

    public function __construct(
        private CustomerLoyaltyReadService $loyaltyRead,
        private TenantTimezoneResolver $timezone,
    ) {}

    /** @param array<string, mixed> $filters */
    public function profile(
        Customer $customer,
        Tenant $tenant,
        array $filters,
        TenantContext $context,
        string $path,
    ): array {
        $customer = $this->canonicalCustomer($customer, (int) $tenant->id);
        $customerIds = $this->customerIds($customer, (int) $tenant->id);
        $branchId = $this->branchId((int) $tenant->id, $filters['branch'] ?? null);
        $page = $this->page($filters['page'] ?? 1);
        $servicesPage = $this->page($filters['services_page'] ?? 1);
        $eventsPage = $this->page($filters['events_page'] ?? 1);
        $loyaltyPage = $this->page($filters['loyalty_page'] ?? 1);
        $canViewLoyalty = $context->hasPermission('audit.view');

        $general = $this->general($customer, $tenant, $canViewLoyalty);
        $visits = $this->visits($tenant, $customerIds, $branchId);
        $loyalty = $this->loyalty($customer, $tenant, $loyaltyPage, $canViewLoyalty);

        return [
            'customer' => $general,
            'access' => [
                'base_permission' => 'customers.view',
                'loyalty_permission' => 'audit.view',
                'loyalty_visible' => $canViewLoyalty,
                'branch_restrictions' => 'none_configured',
                'data_scope' => 'tenant',
                'timezone' => $this->timezone->resolve($tenant),
            ],
            'visits' => $visits,
            'services' => $this->serviceHistory($tenant, $customerIds, $branchId, $servicesPage, $path),
            'commercial' => $this->commercial($tenant),
            'loyalty' => $loyalty,
            'timeline' => $this->timeline(
                $tenant,
                $customerIds,
                $branchId,
                $canViewLoyalty,
                $eventsPage,
                $path,
            ),
            'filters' => [
                'branch' => $filters['branch'] ?? null,
                'page' => $page,
                'services_page' => $servicesPage,
                'events_page' => $eventsPage,
                'loyalty_page' => $loyaltyPage,
            ],
            'operations' => $this->operations(
                $tenant,
                $customer,
                $visits,
                $loyalty,
                $context,
                $filters,
            ),
        ];
    }

    private function canonicalCustomer(Customer $customer, int $tenantId): Customer
    {
        if (! Schema::hasColumn('customers', 'merged_into_customer_id')) {
            return $customer;
        }

        $visited = [];

        while ($customer->merged_into_customer_id !== null) {
            $nextId = (int) $customer->merged_into_customer_id;

            if (isset($visited[$nextId])) {
                return $customer;
            }

            $visited[$nextId] = true;
            $next = Customer::query()->whereKey($nextId)->first();

            if ($next === null || (int) $next->tenant_id !== $tenantId) {
                return $customer;
            }

            $customer = $next;
        }

        return $customer;
    }

    /** @return list<int> */
    private function customerIds(Customer $customer, int $tenantId): array
    {
        $ids = [(int) $customer->id];

        if (! Schema::hasColumn('customers', 'merged_into_customer_id')) {
            return $ids;
        }

        for ($depth = 0; $depth < 20; $depth++) {
            $next = Customer::query()
                ->where('tenant_id', $tenantId)
                ->whereIn('merged_into_customer_id', $ids)
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            $fresh = array_values(array_diff($next, $ids));

            if ($fresh === []) {
                break;
            }

            $ids = array_merge($ids, $fresh);
        }

        return $ids;
    }

    private function branchId(int $tenantId, mixed $publicId): ?int
    {
        if (! is_string($publicId) || $publicId === '') {
            return null;
        }

        $id = DB::table('branches')
            ->where('tenant_id', $tenantId)
            ->where('public_id', $publicId)
            ->value('id');

        return $id === null ? null : (int) $id;
    }

    private function page(mixed $value): int
    {
        $page = (int) $value;

        if ($page < 1) {
            return 1;
        }

        return min($page, self::MAX_PAGE);
    }

    private function general(Customer $customer, Tenant $tenant, bool $canViewLoyalty): array
    {
        $mergedCount = 0;

        if (Schema::hasColumn('customers', 'merged_into_customer_id')) {
            $mergedCount = Customer::query()
                ->where('tenant_id', $tenant->id)
                ->where('merged_into_customer_id', $customer->id)
                ->count();
        }

        $card = Schema::hasTable('loyalty_cards')
            && $canViewLoyalty
            && $customer->loyaltyCard()->exists();

        return [
            'public_id' => $customer->public_id,
            'full_name' => $customer->full_name,
            'email' => $customer->email,
            'phone' => $customer->phone,
            'notes' => $customer->notes,
            'is_active' => $customer->is_active,
            'created_at' => $customer->created_at?->toDateString(),
            'user' => $customer->user === null ? null : [
                'name' => $customer->user->name,
                'email' => $customer->user->email,
            ],
            'merged_profile_count' => $mergedCount,
            'has_loyalty_card' => $card ? true : null,
        ];
    }

    /** @param list<int> $customerIds */
    private function visits(Tenant $tenant, array $customerIds, ?int $branchId): array
    {
        $base = $this->appointmentBase($tenant, $customerIds, $branchId);

        $counts = (clone $base)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total): int => (int) $total)
            ->all();

        $completed = (int) ($counts[Appointment::STATUS_COMPLETED] ?? 0);
        $blockingStatuses = [
            Appointment::STATUS_PENDING,
            Appointment::STATUS_CONFIRMED,
            Appointment::STATUS_CHECKED_IN,
            Appointment::STATUS_IN_SERVICE,
        ];

        $last = (clone $base)
            ->where('appointments.status', Appointment::STATUS_COMPLETED)
            ->select(
                'appointments.start_at_utc',
                'appointments.completed_at_utc',
                'appointments.local_timezone',
                'branches.name as branch_name',
            )
            ->orderByDesc(DB::raw('COALESCE(appointments.completed_at_utc, appointments.start_at_utc)'))
            ->first();

        $next = (clone $base)
            ->whereIn('appointments.status', $blockingStatuses)
            ->where('appointments.start_at_utc', '>=', now()->utc()->toDateTimeString())
            ->select(
                'appointments.start_at_utc',
                'appointments.local_timezone',
                'branches.name as branch_name',
            )
            ->orderBy('appointments.start_at_utc')
            ->first();

        $spread = (clone $base)
            ->where('appointments.status', Appointment::STATUS_COMPLETED)
            ->selectRaw(
                'COUNT(*) as visits, MIN(appointments.start_at_utc) as first_at, MAX(COALESCE(appointments.completed_at_utc, appointments.start_at_utc)) as last_at',
            )
            ->first();

        $visitsCount = (int) ($spread->visits ?? 0);
        $averageDays = null;
        $recencyDays = null;

        if ($visitsCount > 0 && $spread->last_at !== null) {
            $lastAt = CarbonImmutable::parse((string) $spread->last_at, 'UTC');
            $recencyDays = (int) $lastAt->diffInDays(CarbonImmutable::now('UTC'));
        }

        if ($visitsCount >= 2 && $spread->first_at !== null && $spread->last_at !== null) {
            $firstAt = CarbonImmutable::parse((string) $spread->first_at, 'UTC');
            $lastAt = CarbonImmutable::parse((string) $spread->last_at, 'UTC');
            $averageDays = round($firstAt->diffInDays($lastAt) / ($visitsCount - 1), 1);
        }

        return [
            'total_appointments' => array_sum($counts),
            'completed' => $completed,
            'pending' => (int) ($counts[Appointment::STATUS_PENDING] ?? 0),
            'confirmed' => (int) ($counts[Appointment::STATUS_CONFIRMED] ?? 0),
            'checked_in' => (int) ($counts[Appointment::STATUS_CHECKED_IN] ?? 0),
            'in_service' => (int) ($counts[Appointment::STATUS_IN_SERVICE] ?? 0),
            'cancelled' => (int) ($counts[Appointment::STATUS_CANCELLED] ?? 0),
            'no_show' => (int) ($counts[Appointment::STATUS_NO_SHOW] ?? 0),
            'last_visit' => $this->appointmentMoment($last, 'Visita completada'),
            'next_appointment' => $this->appointmentMoment($next, 'Próxima cita'),
            'average_days_between_visits' => $averageDays,
            'frequency' => $this->frequency($visitsCount, $averageDays),
            'recency_days' => $recencyDays,
            'favorite_barber' => $this->favoriteBarber($tenant, $customerIds, $branchId),
            'most_visited_branch' => $this->favoriteBranch($tenant, $customerIds, $branchId),
            'most_requested_services' => $this->mostRequestedServices($tenant, $customerIds, $branchId),
        ];
    }

    private function appointmentMoment(mixed $row, string $label): ?array
    {
        if ($row === null || $row->start_at_utc === null) {
            return null;
        }

        $timezone = $this->timezone->assertValidIanaTimezone(
            is_string($row->local_timezone) && $row->local_timezone !== ''
                ? $row->local_timezone
                : 'UTC',
        );
        $local = $this->timezone->toLocal((string) $row->start_at_utc, $timezone);

        return [
            'label' => $label,
            'date' => $local->toDateString(),
            'time' => $local->format('H:i'),
            'branch' => $row->branch_name ?? null,
            'timezone' => $timezone,
        ];
    }

    private function frequency(int $visitsCount, ?float $averageDays): string
    {
        if ($visitsCount < 2 || $averageDays === null) {
            return 'Datos insuficientes';
        }

        return match (true) {
            $averageDays < 14 => 'Muy frecuente',
            $averageDays < 35 => 'Mensual',
            $averageDays < 90 => 'Trimestral',
            default => 'Esporádica',
        };
    }

    private function favoriteBarber(Tenant $tenant, array $customerIds, ?int $branchId): ?array
    {
        $rows = (clone $this->appointmentBase($tenant, $customerIds, $branchId))
            ->where('appointments.status', Appointment::STATUS_COMPLETED)
            ->leftJoin('barbers', 'barbers.id', '=', 'appointments.barber_id')
            ->selectRaw('COALESCE(CONCAT(barbers.first_name, " ", barbers.last_name), "Sin barbero") as name, barbers.public_id as public_id, COUNT(*) as total')
            ->groupBy('barbers.id', 'barbers.public_id', 'barbers.first_name', 'barbers.last_name')
            ->orderByDesc('total')
            ->limit(2)
            ->get();

        if ($rows->isEmpty()) {
            return null;
        }

        $first = $rows->first();
        $ambiguous = $rows->count() > 1 && (int) $rows[1]->total === (int) $first->total;

        return [
            'name' => $ambiguous ? null : (string) $first->name,
            'public_id' => $ambiguous || $first->public_id === null ? null : (string) $first->public_id,
            'count' => (int) $first->total,
            'ambiguous' => $ambiguous,
        ];
    }

    private function favoriteBranch(Tenant $tenant, array $customerIds, ?int $branchId): ?array
    {
        $rows = (clone $this->appointmentBase($tenant, $customerIds, $branchId))
            ->where('appointments.status', Appointment::STATUS_COMPLETED)
            ->selectRaw('COALESCE(branches.name, "Sin sucursal") as name, branches.public_id as public_id, COUNT(*) as total')
            ->groupBy('branches.id', 'branches.public_id', 'branches.name')
            ->orderByDesc('total')
            ->limit(2)
            ->get();

        if ($rows->isEmpty()) {
            return null;
        }

        $first = $rows->first();
        $ambiguous = $rows->count() > 1 && (int) $rows[1]->total === (int) $first->total;

        return [
            'name' => $ambiguous ? null : (string) $first->name,
            'public_id' => $ambiguous || $first->public_id === null ? null : (string) $first->public_id,
            'count' => (int) $first->total,
            'ambiguous' => $ambiguous,
        ];
    }

    /** @return list<array<string, mixed>> */
    private function mostRequestedServices(Tenant $tenant, array $customerIds, ?int $branchId): array
    {
        $rows = $this->serviceBase($tenant, $customerIds, $branchId)
            ->where('appointments.status', Appointment::STATUS_COMPLETED)
            ->selectRaw('COALESCE(services.name, appointment_services.service_name_snapshot) as name, COUNT(DISTINCT appointments.id) as total')
            ->groupBy('services.name', 'appointment_services.service_name_snapshot')
            ->orderByDesc('total')
            ->orderByRaw('COALESCE(services.name, appointment_services.service_name_snapshot)')
            ->limit(5)
            ->get();

        if ($rows->isEmpty()) {
            return [];
        }

        $maximum = (int) $rows->first()->total;

        return $rows
            ->filter(fn ($row): bool => (int) $row->total === $maximum)
            ->map(fn ($row): array => [
                'name' => (string) $row->name,
                'count' => (int) $row->total,
            ])
            ->values()
            ->all();
    }

    /** @param list<int> $customerIds */
    private function serviceHistory(
        Tenant $tenant,
        array $customerIds,
        ?int $branchId,
        int $page,
        string $path,
    ): array {
        $services = $this->serviceBase($tenant, $customerIds, $branchId)
            ->where('appointments.status', Appointment::STATUS_COMPLETED)
            ->select(
                'appointments.public_id as appointment_public_id',
                'appointments.start_at_utc',
                'appointments.local_timezone',
                'appointments.currency_code',
                'appointment_services.sort_order',
                'appointment_services.service_name_snapshot',
                'appointment_services.price_minor_snapshot',
                'services.name as service_name',
                'branches.name as branch_name',
                'barbers.first_name as barber_first_name',
                'barbers.last_name as barber_last_name',
            )
            ->orderByDesc('appointments.start_at_utc')
            ->orderByDesc('appointment_services.sort_order')
            ->paginate(self::PER_PAGE, ['*'], 'services_page', $page)
            ->withPath($path)
            ->through(function ($row) use ($tenant): array {
                $timezone = $this->safeTimezone($row->local_timezone);
                $local = $this->timezone->toLocal((string) $row->start_at_utc, $timezone);
                $serviceName = (string) ($row->service_name ?? $row->service_name_snapshot ?? 'Servicio');
                $barber = trim((string) ($row->barber_first_name ?? '').' '.(string) ($row->barber_last_name ?? ''));
                $price = (int) ($row->price_minor_snapshot ?? 0);

                return [
                    'key' => 'servicio-'.$row->appointment_public_id.'-'.$row->sort_order,
                    'date' => $local->toDateString(),
                    'time' => $local->format('H:i'),
                    'service' => $serviceName,
                    'branch' => $row->branch_name ?? null,
                    'barber' => $barber === '' ? null : $barber,
                    'catalog_price' => Money::format(
                        $price,
                        (string) ($row->currency_code ?? $tenant->currency_code),
                        (int) $tenant->currency_scale,
                    ),
                    'price_notice' => 'Precio de catálogo registrado en la cita; no es un comprobante de cobro.',
                ];
            })
            ->toArray();

        return $services;
    }

    private function commercial(Tenant $tenant): array
    {
        $reason = 'El sistema no registra ventas, pagos, descuentos ni reembolsos; las citas y sus importes son estimaciones de catálogo.';

        return [
            'available' => false,
            'currency' => [
                'code' => $tenant->currency_code,
                'scale' => (int) $tenant->currency_scale,
            ],
            'notice' => 'El historial comercial no está disponible con la información registrada actualmente.',
            'metrics' => [
                'completed_sales' => null,
                'sales_total' => null,
                'average_ticket' => null,
                'last_purchases' => [],
                'discounts' => null,
                'refunds' => null,
            ],
            'unavailable_metrics' => [
                ['key' => 'completed_sales', 'label' => 'Ventas completadas', 'reason' => $reason],
                ['key' => 'sales_total', 'label' => 'Importe histórico', 'reason' => $reason],
                ['key' => 'average_ticket', 'label' => 'Ticket promedio', 'reason' => $reason],
                ['key' => 'last_purchases', 'label' => 'Últimas compras', 'reason' => $reason],
                ['key' => 'discounts', 'label' => 'Descuentos', 'reason' => $reason],
                ['key' => 'refunds', 'label' => 'Reembolsos', 'reason' => $reason],
            ],
        ];
    }

    private function loyalty(Customer $customer, Tenant $tenant, int $page, bool $canViewLoyalty): array
    {
        if (! $canViewLoyalty) {
            return [
                'available' => false,
                'status' => 'restricted',
                'program' => null,
                'summary' => null,
                'history' => [
                    'current_page' => 1,
                    'data' => [],
                    'from' => null,
                    'last_page' => 1,
                    'per_page' => 8,
                    'to' => null,
                    'total' => 0,
                ],
                'notice' => 'La consulta de puntos requiere el permiso de auditoría ya existente.',
            ];
        }

        $snapshot = $this->loyaltyRead->read($customer, $tenant, $page)->toArray();

        return array_merge(['available' => true], $snapshot);
    }

    /**
     * @param  array<string, mixed>  $visits
     * @param  array<string, mixed>  $loyalty
     * @param  array<string, mixed>  $filters
     */
    private function operations(
        Tenant $tenant,
        Customer $customer,
        array $visits,
        array $loyalty,
        TenantContext $context,
        array $filters,
    ): array {
        $customerRoute = [
            'tenantSlug' => $tenant->slug,
            'customer' => $customer->public_id,
        ];

        $barber = $visits['favorite_barber'];
        $branch = $visits['most_visited_branch'];
        $barberPublicId = is_array($barber) ? $barber['public_id'] : null;
        $branchPublicId = is_array($branch) ? $branch['public_id'] : null;

        $barberAction = $barberPublicId !== null && $context->hasPermission('barbers.view')
            ? $this->linkAction(
                'barber',
                'Relaciones',
                'Abrir barbero frecuente',
                'Continuar en la ficha operativa del barbero.',
                route('app.barbers.show', [
                    'tenantSlug' => $tenant->slug,
                    'barber' => $barberPublicId,
                ], false),
            )
            : $this->unavailableAction(
                'barber',
                'Relaciones',
                'Abrir barbero frecuente',
                'Continuar en la ficha operativa del barbero.',
                $barberPublicId === null
                    ? 'No hay un barbero preferido determinado.'
                    : 'Se requiere el permiso barbers.view.',
            );

        $branchAction = $branchPublicId !== null && $context->hasPermission('branches.update')
            ? $this->linkAction(
                'branch',
                'Relaciones',
                'Abrir sucursal frecuente',
                'Continuar en la ficha operativa de la sucursal.',
                route('app.branches.edit', [
                    'tenantSlug' => $tenant->slug,
                    'branch' => $branchPublicId,
                ], false),
            )
            : $this->unavailableAction(
                'branch',
                'Relaciones',
                'Abrir sucursal frecuente',
                'Continuar en la ficha operativa de la sucursal.',
                $branchPublicId === null
                    ? 'No hay una sucursal preferida determinada.'
                    : 'Se requiere el permiso branches.update; el listado no permite enfocar una sucursal.',
            );

        return [
            'customer_public_id' => $customer->public_id,
            'branch_filter' => $filters['branch'] ?? null,
            'data_scope' => 'tenant',
            'actions' => [
                $context->hasPermission('customers.update')
                    ? $this->linkAction(
                        'edit_customer',
                        'Cliente',
                        'Editar datos del cliente',
                        'Actualizar datos de contacto y estado.',
                        route('app.customers.edit', $customerRoute, false),
                    )
                    : $this->unavailableAction(
                        'edit_customer',
                        'Cliente',
                        'Editar datos del cliente',
                        'Actualizar datos de contacto y estado.',
                        'Se requiere el permiso customers.update.',
                    ),
                $this->linkAction(
                    'loyalty_card',
                    'Cliente',
                    'Consultar tarjeta de lealtad',
                    'Abrir la tarjeta existente sin emitir ni rotar códigos.',
                    route('app.customers.loyalty-card', $customerRoute, false),
                ),
                $this->linkAction(
                    'duplicates',
                    'Cliente',
                    'Revisar duplicados',
                    'Consultar coincidencias detectadas sin iniciar una fusión.',
                    route('app.customers.duplicates', $customerRoute, false),
                ),
                $this->tabAction(
                    'services_history',
                    'Historial',
                    'Abrir historial de servicios',
                    'Mostrar las intervenciones ya registradas en este perfil.',
                    'visitas',
                ),
                $loyalty['available'] === true
                    ? $this->tabAction(
                        'loyalty_details',
                        'Historial',
                        'Consultar puntos y movimientos',
                        'Mostrar la información de lealtad disponible en este perfil.',
                        'lealtad',
                    )
                    : $this->unavailableAction(
                        'loyalty_details',
                        'Historial',
                        'Consultar puntos y movimientos',
                        'Mostrar la información de lealtad disponible en este perfil.',
                        $loyalty['notice'],
                    ),
                $barberAction,
                $branchAction,
                $this->unavailableAction(
                    'appointments',
                    'Pendiente',
                    'Gestionar citas',
                    'Consultar y operar las citas del cliente.',
                    'El sistema no expone rutas operativas de citas para este perfil.',
                ),
                $this->unavailableAction(
                    'create_appointment',
                    'Pendiente',
                    'Crear cita',
                    'Iniciar una reservación con el cliente ya seleccionado.',
                    'El sistema no expone un flujo de creación de citas.',
                ),
                $this->unavailableAction(
                    'sales',
                    'Pendiente',
                    'Consultar ventas',
                    'Revisar operaciones comerciales del cliente.',
                    'No existen ventas, pagos, descuentos ni reembolsos registrados.',
                ),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function linkAction(
        string $key,
        string $group,
        string $label,
        string $description,
        string $href,
    ): array {
        return [
            'key' => $key,
            'group' => $group,
            'label' => $label,
            'description' => $description,
            'kind' => 'link',
            'href' => $href,
            'tab' => null,
            'method' => 'GET',
            'enabled' => true,
            'reason' => null,
        ];
    }

    /** @return array<string, mixed> */
    private function tabAction(
        string $key,
        string $group,
        string $label,
        string $description,
        string $tab,
    ): array {
        return [
            'key' => $key,
            'group' => $group,
            'label' => $label,
            'description' => $description,
            'kind' => 'tab',
            'href' => null,
            'tab' => $tab,
            'method' => 'GET',
            'enabled' => true,
            'reason' => null,
        ];
    }

    /** @return array<string, mixed> */
    private function unavailableAction(
        string $key,
        string $group,
        string $label,
        string $description,
        string $reason,
    ): array {
        return [
            'key' => $key,
            'group' => $group,
            'label' => $label,
            'description' => $description,
            'kind' => 'unavailable',
            'href' => null,
            'tab' => null,
            'method' => null,
            'enabled' => false,
            'reason' => $reason,
        ];
    }

    /** @param list<int> $customerIds */
    private function timeline(
        Tenant $tenant,
        array $customerIds,
        ?int $branchId,
        bool $canViewLoyalty,
        int $page,
        string $path,
    ): array {
        $limit = min($page * self::PER_PAGE, self::MAX_PAGE * self::PER_PAGE);
        $events = [];

        $appointments = (clone $this->appointmentBase($tenant, $customerIds, $branchId))
            ->select('appointments.public_id', 'appointments.start_at_utc', 'appointments.local_timezone', 'appointments.status', 'branches.name as branch_name')
            ->orderByDesc('appointments.start_at_utc')
            ->limit($limit)
            ->get();

        foreach ($appointments as $appointment) {
            $timezone = $this->safeTimezone($appointment->local_timezone);
            $local = $this->timezone->toLocal((string) $appointment->start_at_utc, $timezone);
            $events[] = [
                'sort_at' => (string) $appointment->start_at_utc,
                'sort_order' => 3,
                'key' => 'cita-'.$appointment->public_id,
                'type' => 'cita',
                'date' => $local->toDateString(),
                'time' => $local->format('H:i'),
                'description' => 'Cita registrada'.($appointment->branch_name ? ' en '.$appointment->branch_name : ''),
                'status' => ExecutiveReportDefinitions::statusLabel((string) $appointment->status),
                'points' => null,
            ];
        }

        $services = (clone $this->serviceBase($tenant, $customerIds, $branchId))
            ->where('appointments.status', Appointment::STATUS_COMPLETED)
            ->select(
                'appointments.public_id as appointment_public_id',
                'appointments.start_at_utc',
                'appointments.local_timezone',
                'appointment_services.sort_order',
                'appointment_services.service_name_snapshot',
                'services.name as service_name',
                'branches.name as branch_name',
            )
            ->orderByDesc('appointments.start_at_utc')
            ->orderByDesc('appointment_services.sort_order')
            ->limit($limit)
            ->get();

        foreach ($services as $service) {
            $timezone = $this->safeTimezone($service->local_timezone);
            $local = $this->timezone->toLocal((string) $service->start_at_utc, $timezone);
            $name = (string) ($service->service_name ?? $service->service_name_snapshot ?? 'Servicio');
            $events[] = [
                'sort_at' => (string) $service->start_at_utc,
                'sort_order' => 4,
                'key' => 'servicio-'.$service->appointment_public_id.'-'.$service->sort_order,
                'type' => 'servicio',
                'date' => $local->toDateString(),
                'time' => $local->format('H:i'),
                'description' => 'Servicio realizado: '.$name.($service->branch_name ? ' en '.$service->branch_name : ''),
                'status' => 'Completada',
                'points' => null,
            ];
        }

        if ($canViewLoyalty) {
            foreach ($this->loyaltyEvents($tenant, $customerIds, $limit) as $event) {
                $events[] = $event;
            }
        }

        usort($events, function (array $left, array $right): int {
            return [$right['sort_at'], $right['sort_order']] <=> [$left['sort_at'], $left['sort_order']];
        });

        $total = $this->timelineTotal($tenant, $customerIds, $branchId, $canViewLoyalty);
        $slice = array_slice($events, ($page - 1) * self::PER_PAGE, self::PER_PAGE);

        $data = array_map(static function (array $event): array {
            unset($event['sort_at'], $event['sort_order']);

            return $event;
        }, $slice);

        return (new LengthAwarePaginator($data, $total, self::PER_PAGE, $page))
            ->withPath($path)
            ->toArray();
    }

    /** @param list<int> $customerIds */
    private function timelineTotal(Tenant $tenant, array $customerIds, ?int $branchId, bool $canViewLoyalty): int
    {
        $appointments = (clone $this->appointmentBase($tenant, $customerIds, $branchId))->count();

        $services = $this->serviceBase($tenant, $customerIds, $branchId)
            ->where('appointments.status', Appointment::STATUS_COMPLETED)
            ->count();

        $loyalty = $canViewLoyalty ? $this->loyaltyEventsCount($tenant, $customerIds) : 0;

        return $appointments + $services + $loyalty;
    }

    /** @return list<array<string, mixed>> */
    private function loyaltyEvents(Tenant $tenant, array $customerIds, int $limit): array
    {
        $accountIds = $this->loyaltyAccountIds($tenant, $customerIds);

        if ($accountIds === []) {
            return [];
        }

        $entries = LoyaltyLedgerEntry::query()
            ->where('tenant_id', $tenant->id)
            ->whereIn('account_id', $accountIds)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        $events = [];

        foreach ($entries as $entry) {
            $presented = CustomerLoyaltyHistoryPresenter::present($entry);
            $occurredAt = $entry->created_at?->utc()->toDateTimeString() ?? '';
            $events[] = [
                'sort_at' => $occurredAt,
                'sort_order' => 1,
                'key' => 'lealtad-'.$entry->public_id,
                'type' => 'lealtad',
                'date' => $presented['date'],
                'time' => $entry->created_at?->utc()->format('H:i') ?? '',
                'description' => $presented['description'],
                'status' => $presented['status'],
                'points' => [
                    'credited' => $presented['credited_points'],
                    'debited' => $presented['debited_points'],
                ],
            ];
        }

        return $events;
    }

    private function loyaltyEventsCount(Tenant $tenant, array $customerIds): int
    {
        $accountIds = $this->loyaltyAccountIds($tenant, $customerIds);

        if ($accountIds === []) {
            return 0;
        }

        return LoyaltyLedgerEntry::query()
            ->where('tenant_id', $tenant->id)
            ->whereIn('account_id', $accountIds)
            ->count();
    }

    /** @return list<int> */
    private function loyaltyAccountIds(Tenant $tenant, array $customerIds): array
    {
        if (! Schema::hasTable('loyalty_cards') || ! Schema::hasTable('loyalty_accounts')) {
            return [];
        }

        $cardIds = LoyaltyCard::query()
            ->where('tenant_id', $tenant->id)
            ->whereIn('customer_id', $customerIds)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        if ($cardIds === []) {
            return [];
        }

        return LoyaltyAccount::query()
            ->where('tenant_id', $tenant->id)
            ->whereIn('card_id', $cardIds)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    /** @param list<int> $customerIds */
    private function appointmentBase(Tenant $tenant, array $customerIds, ?int $branchId)
    {
        $query = DB::table('appointments')
            ->leftJoin('branches', 'branches.id', '=', 'appointments.branch_id')
            ->where('appointments.tenant_id', $tenant->id)
            ->whereIn('appointments.customer_id', $customerIds);

        if ($branchId !== null) {
            $query->where('appointments.branch_id', $branchId);
        }

        return $query;
    }

    /** @param list<int> $customerIds */
    private function serviceBase(Tenant $tenant, array $customerIds, ?int $branchId)
    {
        $query = DB::table('appointment_services')
            ->join('appointments', 'appointments.id', '=', 'appointment_services.appointment_id')
            ->leftJoin('services', 'services.id', '=', 'appointment_services.service_id')
            ->leftJoin('branches', 'branches.id', '=', 'appointments.branch_id')
            ->leftJoin('barbers', 'barbers.id', '=', 'appointments.barber_id')
            ->where('appointment_services.tenant_id', $tenant->id)
            ->where('appointments.tenant_id', $tenant->id)
            ->whereIn('appointments.customer_id', $customerIds);

        if ($branchId !== null) {
            $query->where('appointments.branch_id', $branchId);
        }

        return $query;
    }

    private function safeTimezone(mixed $timezone): string
    {
        if (is_string($timezone) && $timezone !== '') {
            try {
                return $this->timezone->assertValidIanaTimezone($timezone);
            } catch (\Throwable) {
                return 'UTC';
            }
        }

        return 'UTC';
    }
}
