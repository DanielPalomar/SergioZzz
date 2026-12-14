<?php

namespace App\Enums;

enum UserRole: string
{
    case ADMIN = 'admin';
    case USER = 'user';

    public function label(): string
    {
        return match ($this) {
            self::ADMIN => 'Administrador',
            self::USER => 'Usuario',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::ADMIN => 'Gestiona usuarios, copias de seguridad, auditoría RGPD, configuración y su propio calendario.',
            self::USER => 'Acceso exclusivo a su propio calendario de turnos, cambios, cómputo de horas e informes.',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
