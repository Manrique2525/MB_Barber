<?php

namespace App\Support\Platform;

final class PlatformPermissionCatalog
{
    public const DASHBOARD_VIEW = 'platform.dashboard.view';

    public const ADMINS_VIEW = 'platform.admins.view';

    public const ADMINS_MANAGE = 'platform.admins.manage';

    public const ORGANIZATIONS_VIEW = 'platform.organizations.view';

    public const ORGANIZATIONS_MANAGE = 'platform.organizations.manage';

    public const AUDIT_VIEW = 'platform.audit.view';

    public const PLANS_VIEW = 'platform.plans.view';

    public const PLANS_MANAGE = 'platform.plans.manage';

    public const PLAN_VERSIONS_PUBLISH = 'platform.plan_versions.publish';

    /**
     * @return array<string, array{name: string, description: string}>
     */
    public static function definitions(): array
    {
        return [
            self::DASHBOARD_VIEW => [
                'name' => 'Ver panel de plataforma',
                'description' => 'Permite consultar el panel mínimo de administración de la plataforma.',
            ],
            self::ADMINS_VIEW => [
                'name' => 'Ver administradores de plataforma',
                'description' => 'Permite consultar las cuentas administrativas de la plataforma.',
            ],
            self::ADMINS_MANAGE => [
                'name' => 'Gestionar administradores de plataforma',
                'description' => 'Permite crear, suspender, reactivar, revocar y cambiar permisos administrativos.',
            ],
            self::ORGANIZATIONS_VIEW => [
                'name' => 'Consultar organizaciones',
                'description' => 'Permite consultar el directorio central de organizaciones sin acceder a datos operativos.',
            ],
            self::ORGANIZATIONS_MANAGE => [
                'name' => 'Gestionar organizaciones',
                'description' => 'Permite registrar organizaciones y vincular al propietario inicial de la organización.',
            ],
            self::AUDIT_VIEW => [
                'name' => 'Consultar auditoría de plataforma',
                'description' => 'Permite consultar eventos administrativos de plataforma sin exponer contextos sensibles.',
            ],
            self::PLANS_VIEW => [
                'name' => 'Consultar catálogo de planes',
                'description' => 'Permite consultar el catálogo y el historial de versiones sin aplicar cambios comerciales.',
            ],
            self::PLANS_MANAGE => [
                'name' => 'Gestionar catálogo de planes',
                'description' => 'Permite crear planes y versiones de planes sin aplicar precios, límites ni beneficios no aprobados.',
            ],
            self::PLAN_VERSIONS_PUBLISH => [
                'name' => 'Publicar versiones de plan',
                'description' => 'Permite registrar la publicación de una versión y el alcance elegido sin afectar suscripciones.',
            ],
        ];
    }

    /** @return list<string> */
    public static function all(): array
    {
        return array_keys(self::definitions());
    }

    public static function isValid(string $permission): bool
    {
        return array_key_exists($permission, self::definitions());
    }
}
