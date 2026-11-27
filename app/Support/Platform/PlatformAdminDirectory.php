<?php

namespace App\Support\Platform;

use App\Models\PlatformAdmin;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

final class PlatformAdminDirectory
{
    public const STATUS_LABELS = [
        'active' => 'Activo',
        'suspended' => 'Suspendido',
        'revoked' => 'Revocado',
    ];

    public const SORT_OPTIONS = [
        ['value' => 'created_at', 'label' => 'Fecha de alta'],
        ['value' => 'name', 'label' => 'Nombre'],
        ['value' => 'role', 'label' => 'Rol'],
        ['value' => 'status', 'label' => 'Estado'],
    ];

    public const PER_PAGE_OPTIONS = [10, 15, 25, 50];

    private const REFERENCE_PREFIX = 'adm_';

    private const REFERENCE_LENGTH = 32;

    private const DEFAULT_PER_PAGE = 15;

    private const MAX_PER_PAGE = 50;

    private const SORT_COLUMNS = [
        'created_at' => 'platform_admins.created_at',
        'name' => 'users.name',
        'role' => 'platform_admins.role',
        'status' => 'platform_admins.status',
    ];

    public function __construct(private readonly PlatformContext $context) {}

    public static function reference(int $id): string
    {
        return self::REFERENCE_PREFIX.substr(
            hash_hmac('sha256', (string) $id, (string) config('app.key')),
            0,
            self::REFERENCE_LENGTH,
        );
    }

    public static function resolve(string $reference): ?int
    {
        $reference = trim($reference);
        if (! str_starts_with($reference, self::REFERENCE_PREFIX)) {
            return null;
        }

        $digest = substr($reference, strlen(self::REFERENCE_PREFIX));
        if (preg_match('/^[a-f0-9]{'.self::REFERENCE_LENGTH.'}$/', $digest) !== 1) {
            return null;
        }

        $ids = PlatformAdmin::query()
            ->select('platform_admins.id')
            ->pluck('platform_admins.id');

        foreach ($ids as $id) {
            if (hash_equals(self::reference((int) $id), $reference)) {
                return (int) $id;
            }
        }

        return null;
    }

    public function filters(Request $request): array
    {
        $search = trim($this->stringQuery($request, 'q', ''));
        if (mb_strlen($search) > 120) {
            $search = mb_substr($search, 0, 120);
        }

        $status = $this->stringQuery($request, 'status', 'all');
        if (! array_key_exists($status, self::STATUS_LABELS) && $status !== 'all') {
            $status = 'all';
        }

        $roles = $this->roleValues();
        $role = $this->stringQuery($request, 'role', 'all');
        if ($role !== 'all' && ! in_array($role, $roles, true)) {
            $role = 'all';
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
        if ($perPage < 1 || $perPage > self::MAX_PER_PAGE) {
            $perPage = self::DEFAULT_PER_PAGE;
        }

        return [
            'q' => $search,
            'status' => $status,
            'role' => $role,
            'sort' => $sort,
            'direction' => $direction,
            'per_page' => $perPage,
        ];
    }

    public function options(): array
    {
        $statuses = [['value' => 'all', 'label' => 'Todos']];
        foreach (self::STATUS_LABELS as $value => $label) {
            $statuses[] = ['value' => $value, 'label' => $label];
        }

        $roles = [['value' => 'all', 'label' => 'Todos']];
        foreach ($this->roleValues() as $role) {
            $roles[] = ['value' => $role, 'label' => $role];
        }

        return [
            'statuses' => $statuses,
            'roles' => $roles,
            'sorts' => self::SORT_OPTIONS,
            'per_page' => self::PER_PAGE_OPTIONS,
        ];
    }

    public function paginate(Request $request, ?array $filters = null): LengthAwarePaginator
    {
        abort_unless($this->context->hasPermission(PlatformPermissionCatalog::ADMINS_VIEW), 403);

        $filters ??= $this->filters($request);

        $query = PlatformAdmin::query()
            ->join('users', 'users.id', '=', 'platform_admins.user_id')
            ->select([
                'platform_admins.id as admin_id',
                'users.name',
                'users.email',
                'platform_admins.role',
                'platform_admins.status',
                'platform_admins.created_at',
            ]);

        if ($filters['q'] !== '') {
            $term = '%'.addcslashes($filters['q'], '\\%_').'%';

            $query->where(function (Builder $query) use ($term): void {
                $query->where('users.name', 'like', $term)
                    ->orWhere('users.email', 'like', $term)
                    ->orWhere('platform_admins.role', 'like', $term);
            });
        }

        if ($filters['status'] !== 'all') {
            $query->where('platform_admins.status', $filters['status']);
        }

        if ($filters['role'] !== 'all') {
            $query->where('platform_admins.role', $filters['role']);
        }

        $admins = $query
            ->orderBy(self::SORT_COLUMNS[$filters['sort']], $filters['direction'])
            ->orderBy('platform_admins.id')
            ->paginate($filters['per_page'])
            ->withQueryString();

        $admins->getCollection()->transform(fn (PlatformAdmin $admin): array => [
            'reference' => self::reference((int) $admin->admin_id),
            'name' => (string) $admin->name,
            'email' => (string) $admin->email,
            'role' => (string) $admin->role,
            'status' => (string) $admin->status,
            'status_label' => self::STATUS_LABELS[$admin->status] ?? 'Sin clasificar',
            'created_at' => $admin->created_at?->toIso8601String(),
        ]);

        return $admins;
    }

    private function roleValues(): array
    {
        return PlatformAdmin::query()
            ->select('platform_admins.role')
            ->distinct()
            ->orderBy('platform_admins.role')
            ->pluck('platform_admins.role')
            ->map(fn (mixed $role): string => (string) $role)
            ->values()
            ->all();
    }

    private function stringQuery(Request $request, string $key, string $default): string
    {
        $value = $request->query($key, $default);

        return is_string($value) ? $value : $default;
    }
}
