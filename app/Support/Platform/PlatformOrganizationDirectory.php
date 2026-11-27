<?php

namespace App\Support\Platform;

use App\Models\Tenant;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class PlatformOrganizationDirectory
{
    public const STATUS_OPTIONS = [
        ['value' => 'all', 'label' => 'Todos'],
        ['value' => 'active', 'label' => 'Activo'],
        ['value' => 'inactive', 'label' => 'Inactivo'],
    ];

    public const SORT_OPTIONS = [
        ['value' => 'created_at', 'label' => 'Fecha de alta'],
        ['value' => 'name', 'label' => 'Nombre'],
        ['value' => 'status', 'label' => 'Estado'],
        ['value' => 'branches_count', 'label' => 'Sucursales'],
    ];

    public const PER_PAGE_OPTIONS = [10, 15, 25, 50];

    private const DEFAULT_PER_PAGE = 15;

    private const SORT_COLUMNS = [
        'created_at' => 'tenants.created_at',
        'name' => 'tenants.name',
        'status' => 'tenants.is_active',
        'branches_count' => 'branches_count',
    ];

    public function __construct(private readonly PlatformContext $context) {}

    public function filters(Request $request): array
    {
        $search = trim($this->stringQuery($request, 'q', ''));
        if (mb_strlen($search) > 120) {
            $search = mb_substr($search, 0, 120);
        }

        $status = $this->stringQuery($request, 'status', 'all');
        if (! in_array($status, ['all', 'active', 'inactive'], true)) {
            $status = 'all';
        }

        $sort = $this->stringQuery($request, 'sort', 'created_at');
        if (! array_key_exists($sort, self::SORT_COLUMNS)) {
            $sort = 'created_at';
        }

        $defaultDirection = $sort === 'created_at' ? 'desc' : 'asc';
        $direction = strtolower($this->stringQuery($request, 'direction', $defaultDirection));
        if (! in_array($direction, ['asc', 'desc'], true)) {
            $direction = $defaultDirection;
        }

        $perPage = $request->query('per_page', self::DEFAULT_PER_PAGE);
        $perPage = is_numeric($perPage) ? (int) $perPage : self::DEFAULT_PER_PAGE;
        if (! in_array($perPage, self::PER_PAGE_OPTIONS, true)) {
            $perPage = self::DEFAULT_PER_PAGE;
        }

        return [
            'q' => $search,
            'status' => $status,
            'sort' => $sort,
            'direction' => $direction,
            'per_page' => $perPage,
        ];
    }

    public function options(): array
    {
        return [
            'statuses' => self::STATUS_OPTIONS,
            'sorts' => self::SORT_OPTIONS,
            'per_page' => self::PER_PAGE_OPTIONS,
        ];
    }

    public function paginate(Request $request, ?array $filters = null): LengthAwarePaginator
    {
        abort_unless($this->context->hasPermission(PlatformPermissionCatalog::ORGANIZATIONS_VIEW), 403);

        $filters ??= $this->filters($request);

        $branchCounts = DB::table('branches')
            ->select('tenant_id')
            ->selectRaw('COUNT(*) as branches_count')
            ->groupBy('tenant_id');

        $query = Tenant::query()
            ->select([
                'tenants.public_id',
                'tenants.name',
                'tenants.slug',
                'tenants.is_active',
                'tenants.created_at',
            ])
            ->leftJoinSub($branchCounts, 'branch_counts', function ($join): void {
                $join->on('branch_counts.tenant_id', '=', 'tenants.id');
            })
            ->selectRaw('COALESCE(branch_counts.branches_count, 0) as branches_count');

        if ($filters['q'] !== '') {
            $term = '%'.addcslashes($filters['q'], '\\%_').'%';

            $query->where(function (Builder $query) use ($term): void {
                $query->where('tenants.name', 'like', $term)
                    ->orWhere('tenants.slug', 'like', $term)
                    ->orWhere('tenants.public_id', 'like', $term);
            });
        }

        if ($filters['status'] !== 'all') {
            $query->where('tenants.is_active', $filters['status'] === 'active');
        }

        return $query
            ->orderBy(self::SORT_COLUMNS[$filters['sort']], $filters['direction'])
            ->orderBy('tenants.public_id')
            ->paginate($filters['per_page'])
            ->withQueryString();
    }

    private function stringQuery(Request $request, string $key, string $default): string
    {
        $value = $request->query($key, $default);

        return is_string($value) ? $value : $default;
    }
}
