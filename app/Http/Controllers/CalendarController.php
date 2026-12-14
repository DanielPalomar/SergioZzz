<?php

namespace App\Http\Controllers;

use App\Enums\ShiftType;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Shift::class);

        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        $month = Carbon::createFromFormat('!Y-m', $validated['month'] ?? now()->format('Y-m'))->locale('es');
        $monthStart = $month->copy()->startOfMonth();
        $monthEnd = $month->copy()->endOfMonth();
        $calendarStart = $monthStart->copy()->startOfWeek(Carbon::MONDAY);
        $calendarEnd = $monthEnd->copy()->endOfWeek(Carbon::SUNDAY);

        $shifts = Shift::query()
            ->where('user_id', $user->id)
            ->whereBetween('date', [$calendarStart->toDateString(), $calendarEnd->toDateString()])
            ->orderBy('date')
            ->get();

        $shiftsByDate = $shifts->keyBy(fn (Shift $shift): string => $shift->date->toDateString());

        $monthShifts = $shifts->filter(fn (Shift $shift): bool => $shift->date->betweenIncluded($monthStart, $monthEnd));

        $totalHours = round((float) $monthShifts->sum('hours'), 1);

        $countsByType = [];
        $hoursByType = [];
        foreach (ShiftType::cases() as $type) {
            $filtered = $monthShifts->where('shift_type', $type);
            $countsByType[$type->value] = $filtered->count();
            $hoursByType[$type->value] = round((float) $filtered->sum('hours'), 1);
        }

        $pendingSwaps = Shift::query()
            ->where('user_id', $user->id)
            ->where('is_swap', true)
            ->where('swap_settled', false)
            ->whereNull('swap_return_date')
            ->orderBy('date')
            ->get();

        $days = collect($calendarStart->daysUntil($calendarEnd))
            ->map(fn (Carbon $day): array => [
                'date' => $day,
                'dateString' => $day->toDateString(),
                'inMonth' => $day->month === $month->month,
                'isWeekend' => $day->isWeekend(),
                'shift' => $shiftsByDate->get($day->toDateString()),
            ]);

        return view('calendar.index', [
            'month' => $month,
            'currentMonthString' => now()->format('Y-m'),
            'days' => $days,
            'previousMonth' => $month->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $month->copy()->addMonth()->format('Y-m'),
            'totalHours' => $totalHours,
            'totalShifts' => $monthShifts->count(),
            'workingDaysCount' => $monthShifts->where('hours', '>', 0)->count(),
            'countsByType' => $countsByType,
            'hoursByType' => $hoursByType,
            'shiftTypes' => ShiftType::cases(),
            'pendingSwaps' => $pendingSwaps,
        ]);
    }

    public function upsert(Request $request): RedirectResponse|JsonResponse
    {
        Gate::authorize('create', Shift::class);

        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'shift_type' => ['required', Rule::in(ShiftType::values())],
            'is_swap' => ['nullable', 'boolean'],
            'swap_partner_name' => ['nullable', 'string', 'max:120'],
            'swap_original_date' => ['nullable', 'date_format:Y-m-d'],
            'swap_return_date' => ['nullable', 'date_format:Y-m-d'],
            'swap_direction' => ['nullable', Rule::in(['owed_to_me', 'i_owe', 'settled'])],
            'swap_settled' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $shiftType = ShiftType::from($validated['shift_type']);
        $isSwap = (bool) ($validated['is_swap'] ?? false) || $shiftType === ShiftType::LIBRE_CAMBIO;
        $swapReturnDate = $isSwap ? ($validated['swap_return_date'] ?? null) : null;
        $swapSettled = $isSwap ? ((bool) ($validated['swap_settled'] ?? false) || filled($swapReturnDate)) : false;

        $shift = Shift::updateOrCreate(
            [
                'user_id' => $request->user()->id,
                'date' => $validated['date'],
            ],
            [
                'shift_type' => $shiftType,
                'hours' => $shiftType->defaultHours(),
                'is_swap' => $isSwap,
                'swap_partner_name' => $isSwap ? ($validated['swap_partner_name'] ?? null) : null,
                'swap_original_date' => $isSwap ? ($validated['swap_original_date'] ?? null) : null,
                'swap_return_date' => $swapReturnDate,
                'swap_direction' => $isSwap ? ($validated['swap_direction'] ?? ($swapSettled ? 'settled' : 'owed_to_me')) : null,
                'swap_settled' => $swapSettled,
                'notes' => $validated['notes'] ?? null,
            ]
        );

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'shift_id' => $shift->id,
            ]);
        }

        $month = Carbon::createFromFormat('Y-m-d', $validated['date'])->format('Y-m');

        return redirect()
            ->route('calendar.index', ['month' => $month])
            ->with('status', 'shift-saved');
    }

    public function destroy(Request $request, Shift $shift): RedirectResponse|JsonResponse
    {
        Gate::authorize('delete', $shift);

        $month = $shift->date->format('Y-m');
        $shift->delete();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return redirect()
            ->route('calendar.index', ['month' => $month])
            ->with('status', 'shift-deleted');
    }
}
