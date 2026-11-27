<?php

namespace App\Support\Platform;

use App\Models\PlatformAdmin;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

final readonly class PlatformContext
{
    /**
     * @param  list<string>  $permissions
     */
    public function __construct(
        public int $userId,
        public int $platformAdminId,
        public string $role,
        public array $permissions,
        public string $requestId,
        public ?string $ipAddress,
        public ?string $userAgent,
        public string $sessionFingerprint,
    ) {}

    public static function fromRequest(Request $request, User $user, PlatformAdmin $admin): self
    {
        $permissions = $admin->permissions->pluck('slug')->map(fn (mixed $slug): string => (string) $slug)->all();
        sort($permissions);

        $requestId = $request->header('X-Request-Id');
        $requestId = is_string($requestId) && $requestId !== ''
            ? substr($requestId, 0, 100)
            : (string) Str::uuid();

        $sessionId = $request->hasSession() ? $request->session()->getId() : '';
        $fingerprint = hash_hmac('sha256', $sessionId, (string) config('app.key'));

        $userAgent = $request->userAgent();
        $userAgent = $userAgent === null ? null : substr($userAgent, 0, 1000);

        return new self(
            userId: (int) $user->getAuthIdentifier(),
            platformAdminId: (int) $admin->getKey(),
            role: (string) $admin->role,
            permissions: array_values($permissions),
            requestId: $requestId,
            ipAddress: $request->ip(),
            userAgent: $userAgent,
            sessionFingerprint: substr($fingerprint, 0, 100),
        );
    }

    public function hasPermission(string $permission): bool
    {
        return in_array($permission, $this->permissions, true);
    }

    /**
     * @return array<string, mixed>
     */
    public function toAuditContext(): array
    {
        return [
            'role' => $this->role,
            'permissions' => $this->permissions,
            'request_id' => $this->requestId,
            'ip_address' => $this->ipAddress,
            'user_agent' => $this->userAgent,
        ];
    }
}
