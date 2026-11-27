<?php

namespace App\Support;

final class PermissionCatalog
{
    public const LOYALTY_CARDS_MANAGE = 'loyalty_cards.manage';

    public const LOYALTY_CARDS_VALIDATE = 'loyalty_cards.validate';

    /** @return array<string, string> */
    public static function all(): array
    {
        return [
            'tenant.view' => 'Ver configuración del espacio',
            'tenant.update' => 'Editar configuración del espacio',
            'team.view' => 'Ver equipo del espacio',
            'audit.view' => 'Ver auditoría del espacio',
            'branches.view' => 'Ver sucursales',
            'branches.create' => 'Crear sucursales',
            'branches.update' => 'Editar sucursales',
            'branches.delete' => 'Eliminar sucursales',
            'customers.view' => 'Ver clientes',
            'customers.create' => 'Crear clientes',
            'customers.update' => 'Editar clientes',
            'customers.delete' => 'Eliminar clientes',
            self::LOYALTY_CARDS_MANAGE => 'Emitir y rotar tarjetas de lealtad',
            self::LOYALTY_CARDS_VALIDATE => 'Validar tarjetas de lealtad',
            'services.view' => 'Ver servicios',
            'services.create' => 'Crear servicios',
            'services.update' => 'Editar servicios',
            'services.delete' => 'Eliminar servicios',
            'barbers.view' => 'Ver barberos',
            'barbers.create' => 'Crear barberos',
            'barbers.update' => 'Editar barberos',
            'barbers.delete' => 'Eliminar barberos',
            'appointments.view' => 'Ver agenda y reservaciones',
            'appointments.view_own' => 'Ver agenda y reservaciones propias',
            'appointments.view_all_barbers' => 'Ver agenda de todos los barberos',
            'appointments.create' => 'Crear reservaciones',
            'appointments.update' => 'Editar reservaciones',
            'appointments.cancel' => 'Cancelar reservaciones',
            'appointments.manage_status' => 'Gestionar estados de reservaciones',
            'appointments.mark_no_show' => 'Marcar reservaciones como no asistió',
            'barber_schedules.view' => 'Ver horarios de barberos',
            'barber_schedules.manage' => 'Gestionar horarios de barberos',
            'barber_time_offs.view' => 'Ver ausencias de barberos',
            'barber_time_offs.manage' => 'Gestionar ausencias de barberos',
            'booking_settings.view' => 'Ver configuración de reservaciones',
            'booking_settings.manage' => 'Gestionar configuración de reservaciones',
        ];
    }

    /** @return list<string> */
    public static function owner(): array
    {
        return array_values(array_diff(array_keys(self::all()), self::unassigned()));
    }

    /** @return list<string> */
    public static function unassigned(): array
    {
        return [self::LOYALTY_CARDS_MANAGE];
    }

    /** @return list<string> */
    public static function admin(): array
    {
        return array_values(array_diff(self::owner(), [
            'tenant.update',
            'booking_settings.manage',
        ]));
    }

    /** @return list<string> */
    public static function staff(): array
    {
        return [
            'tenant.view',
            'branches.view',
            'customers.view',
            'customers.create',
            'customers.update',
            'services.view',
            'appointments.view',
            'appointments.view_own',
            'appointments.create',
            'appointments.update',
            'appointments.cancel',
            'appointments.manage_status',
            'barber_schedules.view',
            'barber_time_offs.view',
        ];
    }

    /** @return list<string> */
    public static function barber(): array
    {
        return [
            'tenant.view',
            'appointments.view_own',
            'appointments.manage_status',
            'barber_schedules.view',
            'barber_time_offs.view',
            'customers.view',
        ];
    }
}
