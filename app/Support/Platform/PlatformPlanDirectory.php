<?php

namespace App\Support\Platform;

use App\Models\Plan;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

final class PlatformPlanDirectory
{
    public const STATUS_OPTIONS = [
        ['value' => 'all', 'label' => 'Todos'],
        ['value' => 'draft', 'label' => 'Borrador'],
        ['value' => 'published', 'label' => 'Con versión publicada'],
        ['value' => 'discontinued', 'label' => 'Descontinuado'],
        ['value' => 'archived', 'label' => 'Archivado'],
    ];

    public const SORT_OPTIONS = [
        ['value' => 'created_at', 'label' => 'Fecha de alta'],
        ['value' => 'name', 'label' => 'Nombre'],
        ['value' => 'key', 'label' => 'Identificador'],
        ['value' => 'status', 'label' => 'Estado'],
        ['value' => 'versions_count', 'label' => 'Versiones'],
    ];

    public const PER_PAGE_OPTIONS = [10, 15, 25, 50];

    private const DEFAULT_PER_PAGE = 15;

    private const SORT_COLUMNS = [
        'created_at' => 'plans.created_at',
        'name' => 'plans.name',
        'key' => 'plans.key',
        'status' => 'plans.status',
        'versions_count' => 'versions_count',
    ];

    public function __construct(private readonly PlatformContext $context) {}

    public function filters(Request $request): array
    {
        $search = trim($this->stringQuery($request, 'q', ''));
        if (mb_strlen($search) > 120) {
            $search = mb_substr($search, 0, 120);
        }

        $status = $this->stringQuery($request, 'status', 'all');
        if (! in_array($status, ['all', 'draft', 'published', 'discontinued', 'archived'], true)) {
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
        abort_unless($this->context->hasPermission(PlatformPermissionCatalog::PLANS_VIEW), 403);

        $filters ??= $this->filters($request);

        $query = Plan::query()
            ->select([
                'plans.public_id',
                'plans.key',
                'plans.name',
                'plans.description',
                'plans.status',
                'plans.created_at',
            ])
            ->withCount([
                'versions as versions_count',
                'versions as published_versions_count' => fn (Builder $query): Builder => $query->where('status', 'published'),
            ]);

        if ($filters['q'] !== '') {
            $term = '%'.addcslashes($filters['q'], '\\%_').'%';

            $query->where(function (Builder $query) use ($term): void {
                $query->where('plans.name', 'like', $term)
                    ->orWhere('plans.key', 'like', $term)
                    ->orWhere('plans.public_id', 'like', $term);
            });
        }

        if ($filters['status'] === 'published') {
            $query->having('published_versions_count', '>', 0);
        } elseif ($filters['status'] !== 'all') {
            $query->where('plans.status', $filters['status']);
        }

        return $query
            ->orderBy(self::SORT_COLUMNS[$filters['sort']], $filters['direction'])
            ->orderBy('plans.public_id')
            ->paginate($filters['per_page'])
            ->withQueryString()
            ->through(fn (Plan $plan): array => [
                'public_id' => $plan->public_id,
                'key' => $plan->key,
                'name' => $plan->name,
                'description' => $plan->description,
                'status' => $plan->status,
                'status_label' => PlatformPlanPresentation::statusLabel(
                    (string) $plan->status,
                    (int) $plan->published_versions_count > 0,
                ),
                'versions_count' => (int) $plan->versions_count,
                'published_versions_count' => (int) $plan->published_versions_count,
                'created_at' => $plan->created_at?->toIso8601String(),
            ]);
    }

    private function stringQuery(Request $request, string $key, string $default): string
    {
        $value = $request->query($key, $default);

        return is_string($value) ? $value : $default;
    }
}
