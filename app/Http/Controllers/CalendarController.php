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
        $stats = $this->computeMonthStats($user, $month);

        $today = now()->toDateString();
        $todayShift = Shift::query()
            ->where('user_id', $user->id)
            ->whereDate('date', $today)
            ->first();

        $nextShift = Shift::query()
            ->where('user_id', $user->id)
            ->whereDate('date', '>', $today)
            ->orderBy('date')
            ->first();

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
                'isSunday' => $day->isSunday(),
                'isSaturday' => $day->isSaturday(),
                'shift' => $shiftsByDate->get($day->toDateString()),
            ]);

        $selectedDefaultDate = $month->format('Y-m') === now()->format('Y-m')
            ? now()->toDateString()
            : $monthStart->toDateString();

        return view('calendar.index', [
            'month' => $month,
            'currentMonthString' => now()->format('Y-m'),
            'selectedDefaultDate' => $selectedDefaultDate,
            'days' => $days,
            'previousMonth' => $month->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $month->copy()->addMonth()->format('Y-m'),
            'totalHours' => $stats['totalHours'],
            'totalShifts' => $stats['totalShifts'],
            'workingDaysCount' => $stats['workingDaysCount'],
            'vacacionesYearCount' => $stats['vacacionesYearCount'],
            'countsByType' => $stats['countsByType'],
            'hoursByType' => $stats['hoursByType'],
            'shiftTypes' => ShiftType::cases(),
            'todayShift' => $todayShift,
            'nextShift' => $nextShift,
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

        /** @var User $user */
        $user = $request->user();

        $shift = Shift::updateOrCreate(
            [
                'user_id' => $user->id,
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

        $targetMonth = Carbon::createFromFormat('Y-m-d', $validated['date'])->startOfMonth();

        if ($request->expectsJson()) {
            $activeMonth = $request->filled('view_month') && preg_match('/^\d{4}-\d{2}$/', (string) $request->input('view_month'))
                ? Carbon::createFromFormat('!Y-m', (string) $request->input('view_month'))
                : $targetMonth;

            return response()->json([
                'ok' => true,
                'shift' => $this->serializeShift($shift),
                'stats' => $this->computeMonthStats($user, $activeMonth),
            ]);
        }

        return redirect()
            ->route('calendar.index', ['month' => $targetMonth->format('Y-m')])
            ->with('status', 'shift-saved');
    }

    public function settleSwap(Request $request, Shift $shift): RedirectResponse
    {
        Gate::authorize('update', $shift);

        $shift->update([
            'swap_return_date' => $shift->swap_return_date ?? now()->toDateString(),
            'swap_direction' => 'settled',
            'swap_settled' => true,
        ]);

        return redirect()
            ->route('calendar.index', ['month' => $shift->date->format('Y-m')])
            ->with('status', 'Cambio marcado como devuelto.');
    }

    public function destroy(Request $request, Shift $shift): RedirectResponse|JsonResponse
    {
        Gate::authorize('delete', $shift);

        /** @var User $user */
        $user = $request->user();
        $month = $shift->date->copy()->startOfMonth();
        $shift->delete();

        if ($request->expectsJson()) {
            $activeMonth = $request->filled('view_month') && preg_match('/^\d{4}-\d{2}$/', (string) $request->input('view_month'))
                ? Carbon::createFromFormat('!Y-m', (string) $request->input('view_month'))
                : $month;

            return response()->json([
                'ok' => true,
                'stats' => $this->computeMonthStats($user, $activeMonth),
            ]);
        }

        return redirect()
            ->route('calendar.index', ['month' => $month->format('Y-m')])
            ->with('status', 'shift-deleted');
    }

    /**
     * @return array<string, mixed>
     */
    private function computeMonthStats(User $user, Carbon $month): array
    {
        $monthStart = $month->copy()->startOfMonth();
        $monthEnd = $month->copy()->endOfMonth();

        $monthShifts = Shift::query()
            ->where('user_id', $user->id)
            ->whereBetween('date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->get();

        $countsByType = [];
        $hoursByType = [];
        foreach (ShiftType::cases() as $type) {
            $filtered = $monthShifts->where('shift_type', $type);
            $countsByType[$type->value] = $filtered->count();
            $hoursByType[$type->value] = round((float) $filtered->sum('hours'), 1);
        }

        $vacacionesYearCount = Shift::query()
            ->where('user_id', $user->id)
            ->where('shift_type', ShiftType::VACACIONES->value)
            ->whereBetween('date', [
                Carbon::create($month->year, 1, 1)->toDateString(),
                Carbon::create($month->year, 12, 31)->toDateString(),
            ])
            ->count();

        return [
            'totalHours' => round((float) $monthShifts->sum('hours'), 1),
            'totalShifts' => $monthShifts->count(),
            'workingDaysCount' => $monthShifts->where('hours', '>', 0)->count(),
            'vacacionesYearCount' => $vacacionesYearCount,
            'countsByType' => $countsByType,
            'hoursByType' => $hoursByType,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeShift(Shift $shift): array
    {
        return [
            'id' => $shift->id,
            'date' => $shift->date->toDateString(),
            'shift_type' => $shift->shift_type->value,
            'label' => $shift->shift_type->label(),
            'shortCode' => $shift->shift_type->shortCode(),
            'color' => $shift->shift_type->color(),
            'textColor' => $shift->shift_type->textColor(),
            'softBg' => $shift->shift_type->softBackground(),
            'softBorder' => $shift->shift_type->softBorder(),
            'hours' => $shift->hours,
            'is_swap' => (bool) $shift->is_swap,
            'swap_partner_name' => $shift->swap_partner_name ?? '',
            'swap_original_date' => $shift->swap_original_date?->toDateString() ?? '',
            'swap_return_date' => $shift->swap_return_date?->toDateString() ?? '',
            'swap_direction' => $shift->swap_direction ?? 'owed_to_me',
            'swap_settled' => (bool) $shift->swap_settled,
            'notes' => $shift->notes ?? '',
        ];
    }
}
