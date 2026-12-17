<?php

namespace App\Enums;

enum ShiftType: string
{
    case MANANA = 'manana';
    case TARDE = 'tarde';
    case NOCHE = 'noche';
    case MANANA_TARDE = 'manana_tarde';
    case TARDE_NOCHE = 'tarde_noche';
    case NOCHE_MANANA = 'noche_manana';
    case LIBRE_CAMBIO = 'libre_cambio';
    case VACACIONES = 'vacaciones';
    case LIBRE_DISPOSICION = 'libre_disposicion';

    public function label(): string
    {
        return match ($this) {
            self::MANANA => 'Mañana',
            self::TARDE => 'Tarde',
            self::NOCHE => 'Noche',
            self::MANANA_TARDE => 'Mañana tarde',
            self::TARDE_NOCHE => 'Tarde noche',
            self::NOCHE_MANANA => 'Noche mañana',
            self::LIBRE_CAMBIO => 'Libre por cambio',
            self::VACACIONES => 'Vacaciones',
            self::LIBRE_DISPOSICION => 'Libre disposición',
        };
    }

    public function shortCode(): string
    {
        return match ($this) {
            self::MANANA => 'M',
            self::TARDE => 'T',
            self::NOCHE => 'N',
            self::MANANA_TARDE => 'MT',
            self::TARDE_NOCHE => 'TN',
            self::NOCHE_MANANA => 'NM',
            self::LIBRE_CAMBIO => 'LC',
            self::VACACIONES => 'V',
            self::LIBRE_DISPOSICION => 'LD',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::MANANA => '#F5A623',
            self::TARDE => '#2F80ED',
            self::NOCHE => '#E07A5F',
            self::MANANA_TARDE => '#8E44AD',
            self::TARDE_NOCHE => '#111111',
            self::NOCHE_MANANA => '#7B1E3A',
            self::LIBRE_CAMBIO => '#2E9E5B',
            self::VACACIONES => '#F06292',
            self::LIBRE_DISPOSICION => '#64748B',
        };
    }

    public function textColor(): string
    {
        return match ($this) {
            self::MANANA => '#1F2A44',
            default => '#FFFFFF',
        };
    }

    public function softBackground(): string
    {
        return match ($this) {
            self::MANANA => 'rgba(245, 166, 35, 0.14)',
            self::TARDE => 'rgba(47, 128, 237, 0.12)',
            self::NOCHE => 'rgba(224, 122, 95, 0.14)',
            self::MANANA_TARDE => 'rgba(142, 68, 173, 0.12)',
            self::TARDE_NOCHE => 'rgba(17, 17, 17, 0.09)',
            self::NOCHE_MANANA => 'rgba(123, 30, 58, 0.12)',
            self::LIBRE_CAMBIO => 'rgba(46, 158, 91, 0.13)',
            self::VACACIONES => 'rgba(240, 98, 146, 0.13)',
            self::LIBRE_DISPOSICION => 'rgba(100, 116, 139, 0.13)',
        };
    }

    public function softBorder(): string
    {
        return match ($this) {
            self::MANANA => 'rgba(245, 166, 35, 0.45)',
            self::TARDE => 'rgba(47, 128, 237, 0.38)',
            self::NOCHE => 'rgba(224, 122, 95, 0.45)',
            self::MANANA_TARDE => 'rgba(142, 68, 173, 0.40)',
            self::TARDE_NOCHE => 'rgba(17, 17, 17, 0.35)',
            self::NOCHE_MANANA => 'rgba(123, 30, 58, 0.40)',
            self::LIBRE_CAMBIO => 'rgba(46, 158, 91, 0.42)',
            self::VACACIONES => 'rgba(240, 98, 146, 0.42)',
            self::LIBRE_DISPOSICION => 'rgba(100, 116, 139, 0.42)',
        };
    }

    public function defaultHours(): float
    {
        return match ($this) {
            self::MANANA => 7.0,
            self::TARDE => 7.0,
            self::NOCHE => 10.0,
            self::MANANA_TARDE => 14.0,
            self::TARDE_NOCHE => 17.0,
            self::NOCHE_MANANA => 17.0,
            self::LIBRE_CAMBIO => 0.0,
            self::VACACIONES => 0.0,
            self::LIBRE_DISPOSICION => 0.0,
        };
    }

    public function isDoubleShift(): bool
    {
        return in_array($this, [
            self::MANANA_TARDE,
            self::TARDE_NOCHE,
            self::NOCHE_MANANA,
        ], true);
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * @return array<int, string>
     */
    public static function workingValues(): array
    {
        return array_values(array_map(
            static fn (self $type): string => $type->value,
            array_filter(self::cases(), static fn (self $type): bool => $type->defaultHours() > 0),
        ));
    }
}
