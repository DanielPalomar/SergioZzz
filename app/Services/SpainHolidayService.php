<?php

namespace App\Services;

use Illuminate\Support\Carbon;

class SpainHolidayService
{
    /**
     * Devuelve los festivos nacionales de España para un año concreto.
     *
     * @return array<string, string>
     */
    public function forYear(int $year): array
    {
        $easter = $this->easterSunday($year);
        $goodFriday = $easter->copy()->subDays(2)->toDateString();

        return [
            sprintf('%04d-01-01', $year) => 'Año Nuevo',
            sprintf('%04d-01-06', $year) => 'Reyes',
            $goodFriday => 'Viernes Santo',
            sprintf('%04d-05-01', $year) => 'Día del Trabajador',
            sprintf('%04d-08-15', $year) => 'Asunción de la Virgen',
            sprintf('%04d-10-12', $year) => 'Fiesta Nacional',
            sprintf('%04d-11-01', $year) => 'Todos los Santos',
            sprintf('%04d-12-06', $year) => 'Día de la Constitución',
            sprintf('%04d-12-08', $year) => 'Inmaculada Concepción',
            sprintf('%04d-12-25', $year) => 'Navidad',
        ];
    }

    /**
     * Devuelve los festivos nacionales dentro de un rango de fechas.
     *
     * @return array<string, string>
     */
    public function forRange(Carbon $start, Carbon $end): array
    {
        $result = [];
        for ($year = $start->year; $year <= $end->year; $year++) {
            foreach ($this->forYear($year) as $date => $label) {
                if ($date >= $start->toDateString() && $date <= $end->toDateString()) {
                    $result[$date] = $label;
                }
            }
        }

        return $result;
    }

    /**
     * Calcula el Domingo de Pascua (algoritmo gregoriano anónimo / Butcher).
     */
    private function easterSunday(int $year): Carbon
    {
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $month = intdiv($h + $l - 7 * $m + 114, 31);
        $day = (($h + $l - 7 * $m + 114) % 31) + 1;

        return Carbon::create($year, $month, $day);
    }
}
