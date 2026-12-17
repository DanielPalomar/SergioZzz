<?php

namespace App\Services;

use App\Enums\ShiftType;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class ShiftReportService
{
    /**
     * @return array<string, mixed>
     */
    public function monthly(User $user, Carbon $month): array
    {
        $start = $month->copy()->startOfMonth();
        $end = $month->copy()->endOfMonth();

        $shifts = Shift::query()
            ->with('swapParent')
            ->where('user_id', $user->id)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('date')
            ->get();

        $byType = collect(ShiftType::cases())->map(function (ShiftType $type) use ($shifts): array {
            $subset = $shifts->where('shift_type', $type);

            return [
                'type' => $type,
                'count' => $subset->count(),
                'hours' => round((float) $subset->sum('hours'), 1),
            ];
        });

        return [
            'month' => $month->copy()->locale('es'),
            'shifts' => $shifts,
            'byType' => $byType,
            'totalHours' => round((float) $shifts->sum('hours'), 1),
            'totalShifts' => $shifts->count(),
            'workingDays' => $shifts->where('hours', '>', 0)->count(),
            'doubleShiftsCount' => $shifts->filter(fn (Shift $s): bool => $s->shift_type->isDoubleShift())->count(),
            'swapsCount' => $shifts->where('is_swap', true)->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function annual(User $user, int $year): array
    {
        $start = Carbon::create($year, 1, 1)->startOfDay();
        $end = Carbon::create($year, 12, 31)->endOfDay();

        $shifts = Shift::query()
            ->with('swapParent')
            ->where('user_id', $user->id)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('date')
            ->get();

        $grouped = $shifts->groupBy(fn (Shift $shift): int => (int) $shift->date->month);

        $months = collect(range(1, 12))->map(function (int $monthNumber) use ($year, $grouped): array {
            /** @var Collection<int, Shift> $monthShifts */
            $monthShifts = $grouped->get($monthNumber, collect());
            $date = Carbon::create($year, $monthNumber, 1)->locale('es');

            return [
                'monthNumber' => $monthNumber,
                'monthKey' => $date->format('Y-m'),
                'label' => ucfirst($date->translatedFormat('F')),
                'shortLabel' => ucfirst($date->translatedFormat('M')),
                'totalShifts' => $monthShifts->count(),
                'totalHours' => round((float) $monthShifts->sum('hours'), 1),
                'manana' => $monthShifts->where('shift_type', ShiftType::MANANA)->count(),
                'tarde' => $monthShifts->where('shift_type', ShiftType::TARDE)->count(),
                'noche' => $monthShifts->where('shift_type', ShiftType::NOCHE)->count(),
                'dobles' => $monthShifts->filter(fn (Shift $s): bool => $s->shift_type->isDoubleShift())->count(),
                'libreCambio' => $monthShifts->where('shift_type', ShiftType::LIBRE_CAMBIO)->count(),
                'libreDisposicion' => $monthShifts->where('shift_type', ShiftType::LIBRE_DISPOSICION)->count(),
                'vacaciones' => $monthShifts->where('shift_type', ShiftType::VACACIONES)->count(),
            ];
        });

        $maxMonthHours = max(1.0, (float) $months->max('totalHours'));

        $byType = collect(ShiftType::cases())->map(function (ShiftType $type) use ($shifts): array {
            $subset = $shifts->where('shift_type', $type);

            return [
                'type' => $type,
                'count' => $subset->count(),
                'hours' => round((float) $subset->sum('hours'), 1),
            ];
        });

        return [
            'year' => $year,
            'months' => $months,
            'maxMonthHours' => $maxMonthHours,
            'byType' => $byType,
            'totalHours' => round((float) $shifts->sum('hours'), 1),
            'totalShifts' => $shifts->count(),
            'workingDays' => $shifts->where('hours', '>', 0)->count(),
            'vacacionesCount' => $shifts->where('shift_type', ShiftType::VACACIONES)->count(),
            'libreDisposicionCount' => $shifts->where('shift_type', ShiftType::LIBRE_DISPOSICION)->count(),
            'swapsCount' => $shifts->where('is_swap', true)->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function swaps(User $user, ?int $year = null, string $status = 'all'): array
    {
        $query = Shift::query()
            ->with('swapChildren')
            ->where('user_id', $user->id)
            ->where('is_swap', true)
            ->orderByDesc('date');

        if ($year !== null) {
            $query->whereBetween('date', [
                Carbon::create($year, 1, 1)->toDateString(),
                Carbon::create($year, 12, 31)->toDateString(),
            ]);
        }

        $allSwaps = $query->get();

        $pending = $allSwaps->filter(fn (Shift $s): bool => ! $s->swap_settled && $s->swap_return_date === null && $s->swap_direction !== 'settled');
        $settled = $allSwaps->filter(fn (Shift $s): bool => $s->swap_settled || $s->swap_return_date !== null || $s->swap_direction === 'settled');

        $owedToMe = $pending->filter(fn (Shift $s): bool => ($s->swap_direction ?? 'owed_to_me') !== 'i_owe');
        $iOwe = $pending->filter(fn (Shift $s): bool => $s->swap_direction === 'i_owe');

        $partnerSummary = $pending
            ->groupBy(fn (Shift $s): string => trim((string) ($s->swap_partner_name ?: 'Sin indicar')))
            ->map(function (Collection $items, string $partner): array {
                $owedToMeCount = $items->filter(fn (Shift $s): bool => ($s->swap_direction ?? 'owed_to_me') !== 'i_owe')->count();
                $iOweCount = $items->filter(fn (Shift $s): bool => $s->swap_direction === 'i_owe')->count();

                return [
                    'partner' => $partner,
                    'owed_to_me' => $owedToMeCount,
                    'i_owe' => $iOweCount,
                    'net' => $owedToMeCount - $iOweCount,
                ];
            })
            ->sortByDesc(fn (array $row): int => $row['owed_to_me'] + $row['i_owe'])
            ->values();

        $filtered = match ($status) {
            'pending' => $pending->values(),
            'settled' => $settled->values(),
            'owed_to_me' => $owedToMe->values(),
            'i_owe' => $iOwe->values(),
            default => $allSwaps->values(),
        };

        return [
            'year' => $year,
            'status' => $status,
            'swaps' => $filtered,
            'totalCount' => $allSwaps->count(),
            'pendingCount' => $pending->count(),
            'settledCount' => $settled->count(),
            'owedToMeCount' => $owedToMe->count(),
            'iOweCount' => $iOwe->count(),
            'owedToMe' => $owedToMe->values(),
            'iOwe' => $iOwe->values(),
            'partnerSummary' => $partnerSummary,
        ];
    }

    public function swapStatusLabel(Shift $shift): string
    {
        if ($shift->swap_settled || $shift->swap_return_date !== null || $shift->swap_direction === 'settled') {
            return 'Devuelto / Saldado';
        }

        return $shift->swap_direction === 'i_owe'
            ? 'Debo devolverlo'
            : 'Me lo deben';
    }
}
