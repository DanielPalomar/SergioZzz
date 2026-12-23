<?php

namespace App\Http\Controllers;

use App\Enums\ShiftType;
use App\Models\Shift;
use App\Models\User;
use App\Models\UserHoliday;
use App\Services\SpainHolidayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function __construct(
        private readonly SpainHolidayService $spainHolidays,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Shift::class);

        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m', 'after_or_equal:2020-01', 'before_or_equal:2100-12'],
            'day' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:2020-01-01', 'before_or_equal:2100-12-31'],
        ]);

        $month = Carbon::createFromFormat('!Y-m', $validated['month'] ?? now()->format('Y-m'))->locale('es');
        $monthStart = $month->copy()->startOfMonth();
        $monthEnd = $month->copy()->endOfMonth();
        $calendarStart = $monthStart->copy()->startOfWeek(Carbon::MONDAY);
        $calendarEnd = $monthEnd->copy()->endOfWeek(Carbon::SUNDAY);

        $shifts = Shift::query()
            ->with(['swapParent.swapChildren', 'swapChildren'])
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
            ->with('swapChildren')
            ->where('user_id', $user->id)
            ->where('is_swap', true)
            ->where('swap_settled', false)
            ->whereNull('swap_return_date')
            ->where(function ($query): void {
                $query->whereNull('swap_direction')->orWhere('swap_direction', '!=', 'settled');
            })
            ->orderBy('date')
            ->get();

        $nationalHolidays = $this->spainHolidays->forRange($calendarStart, $calendarEnd);
        $customHolidays = Schema::hasTable('user_holidays')
            ? UserHoliday::query()
                ->where('user_id', $user->id)
                ->whereBetween('date', [$calendarStart->toDateString(), $calendarEnd->toDateString()])
                ->get()
                ->keyBy(fn (UserHoliday $h): string => $h->date->toDateString())
            : collect();

        $days = collect($calendarStart->daysUntil($calendarEnd))
            ->map(function (Carbon $day) use ($month, $shiftsByDate, $nationalHolidays, $customHolidays): array {
                $dateStr = $day->toDateString();
                $nationalName = $nationalHolidays[$dateStr] ?? null;
                /** @var UserHoliday|null $custom */
                $custom = $customHolidays->get($dateStr);

                $isHoliday = $custom !== null ? (bool) $custom->is_holiday : ($nationalName !== null);
                $holidayName = $isHoliday
                    ? (filled($custom?->name) ? $custom->name : ($nationalName ?? 'Festivo'))
                    : '';

                return [
                    'date' => $day,
                    'dateString' => $dateStr,
                    'inMonth' => $day->month === $month->month,
                    'isWeekend' => $day->isWeekend(),
                    'isSunday' => $day->isSunday(),
                    'isSaturday' => $day->isSaturday(),
                    'isHoliday' => $isHoliday,
                    'isNationalHoliday' => $nationalName !== null,
                    'holidayName' => $holidayName,
                    'shift' => $shiftsByDate->get($dateStr),
                ];
            });

        $requestedDay = $validated['day'] ?? null;
        if ($requestedDay !== null && $requestedDay >= $calendarStart->toDateString() && $requestedDay <= $calendarEnd->toDateString()) {
            $selectedDefaultDate = $requestedDay;
        } else {
            $selectedDefaultDate = $month->format('Y-m') === now()->format('Y-m')
                ? now()->toDateString()
                : $monthStart->toDateString();
        }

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

        $requiresSwap = $request->boolean('is_swap')
            || $request->input('shift_type') === ShiftType::LIBRE_CAMBIO->value;

        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:2020-01-01', 'before_or_equal:2100-12-31'],
            'shift_type' => ['required', Rule::in(ShiftType::values())],
            'is_swap' => ['nullable', 'boolean'],
            'swap_partner_name' => ['nullable', 'string', 'max:120'],
            'swap_original_date' => [
                'nullable',
                'date_format:Y-m-d',
                'after_or_equal:2020-01-01',
                'before_or_equal:2100-12-31',
                Rule::requiredIf(fn (): bool => $requiresSwap && filled($request->input('swap_original_shift_type'))),
            ],
            'swap_return_date' => [
                'nullable',
                'date_format:Y-m-d',
                'after_or_equal:2020-01-01',
                'before_or_equal:2100-12-31',
                Rule::requiredIf(fn (): bool => $requiresSwap && filled($request->input('swap_return_shift_type'))),
            ],
            'swap_original_shift_type' => [
                'nullable',
                Rule::in(ShiftType::workingValues()),
            ],
            'swap_return_shift_type' => [
                'nullable',
                Rule::in(ShiftType::workingValues()),
            ],
            'swap_direction' => ['nullable', Rule::in(['owed_to_me', 'i_owe', 'settled'])],
            'swap_settled' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $shiftType = ShiftType::from($validated['shift_type']);
        $isSwap = (bool) ($validated['is_swap'] ?? false) || $shiftType === ShiftType::LIBRE_CAMBIO;
        $swapReturnDate = $isSwap ? ($validated['swap_return_date'] ?? null) : null;
        $swapOriginalDate = $isSwap ? ($validated['swap_original_date'] ?? null) : null;
        $swapOriginalShiftType = $isSwap ? ($validated['swap_original_shift_type'] ?? null) : null;
        $swapReturnShiftType = $isSwap ? ($validated['swap_return_shift_type'] ?? null) : null;
        $swapDirection = $isSwap ? ($validated['swap_direction'] ?? null) : null;
        $swapSettled = $isSwap
            ? ((bool) ($validated['swap_settled'] ?? false) || filled($swapReturnDate) || $swapDirection === 'settled')
            : false;

        /** @var User $user */
        $user = $request->user();

        if ($swapOriginalDate === $validated['date'] && $swapOriginalShiftType !== null) {
            throw ValidationException::withMessages([
                'swap_original_date' => 'El turno del día cambiado debe asignarse en una fecha distinta al día libre por cambio.',
            ]);
        }

        if ($swapReturnDate !== null && in_array($swapReturnDate, [$validated['date'], $swapOriginalDate], true)) {
            throw ValidationException::withMessages([
                'swap_return_date' => 'La devolución debe tener una fecha distinta al día libre y al día cambiado.',
            ]);
        }

        $shift = DB::transaction(function () use (
            $user,
            $validated,
            $shiftType,
            $isSwap,
            $swapOriginalDate,
            $swapOriginalShiftType,
            $swapReturnDate,
            $swapReturnShiftType,
            $swapDirection,
            $swapSettled
        ): Shift {
            $current = Shift::query()
                ->where('user_id', $user->id)
                ->whereDate('date', $validated['date'])
                ->first();

            if ($current?->swap_parent_id !== null && $isSwap) {
                throw ValidationException::withMessages([
                    'shift_type' => 'Este turno pertenece a otro cambio. Edita el día libre asociado para modificarlo.',
                ]);
            }

            $targetShifts = array_filter([
                $swapOriginalDate => $swapOriginalShiftType,
                $swapReturnDate => $swapReturnShiftType,
            ], static fn (?string $type): bool => $type !== null);

            if ($isSwap) {
                foreach ($targetShifts as $targetDate => $targetType) {
                    $existingTarget = Shift::query()
                        ->where('user_id', $user->id)
                        ->whereDate('date', $targetDate)
                        ->first();

                    if ($existingTarget !== null
                        && $existingTarget->id !== $current?->id
                        && ($existingTarget->is_swap
                            || ($existingTarget->swap_parent_id !== null && $existingTarget->swap_parent_id !== $current?->id))) {
                        throw ValidationException::withMessages([
                            'swap_original_date' => 'Una de las fechas seleccionadas ya pertenece a otro cambio.',
                        ]);
                    }
                }
            }

            if ($isSwap) {
                $shift = Shift::updateOrCreate(
                    ['user_id' => $user->id, 'date' => $validated['date']],
                    [
                        'shift_type' => $shiftType,
                        'hours' => $shiftType->defaultHours(),
                        'is_swap' => true,
                        'swap_partner_name' => $validated['swap_partner_name'] ?? null,
                        'swap_original_date' => $swapOriginalDate,
                        'swap_return_date' => $swapReturnDate,
                        'swap_direction' => $swapDirection ?? ($swapSettled ? 'settled' : 'owed_to_me'),
                        'swap_settled' => $swapSettled,
                        'swap_parent_id' => null,
                        'notes' => $validated['notes'] ?? null,
                    ]
                );

                $targetDates = array_keys($targetShifts);
                $childrenToRemove = Shift::query()->where('swap_parent_id', $shift->id);
                if ($targetDates !== []) {
                    $childrenToRemove->whereNotIn('date', $targetDates);
                }
                $childrenToRemove->delete();

                foreach ($targetShifts as $targetDate => $targetTypeValue) {
                    $targetType = ShiftType::from($targetTypeValue);
                    $existingTarget = Shift::query()
                        ->where('user_id', $user->id)
                        ->whereDate('date', $targetDate)
                        ->first();

                    Shift::updateOrCreate(
                        ['user_id' => $user->id, 'date' => $targetDate],
                        [
                            'shift_type' => $targetType,
                            'hours' => $targetType->defaultHours(),
                            'is_swap' => false,
                            'swap_partner_name' => null,
                            'swap_original_date' => null,
                            'swap_return_date' => null,
                            'swap_direction' => null,
                            'swap_settled' => false,
                            'swap_parent_id' => $shift->id,
                            'notes' => $existingTarget?->notes,
                        ]
                    );
                }

                return $shift;
            }

            if ($current?->is_swap) {
                Shift::query()->where('swap_parent_id', $current->id)->delete();
            }

            return Shift::updateOrCreate(
                ['user_id' => $user->id, 'date' => $validated['date']],
                [
                    'shift_type' => $shiftType,
                    'hours' => $shiftType->defaultHours(),
                    'is_swap' => false,
                    'swap_partner_name' => null,
                    'swap_original_date' => null,
                    'swap_return_date' => null,
                    'swap_direction' => null,
                    'swap_settled' => false,
                    'swap_parent_id' => $current?->swap_parent_id,
                    'notes' => $validated['notes'] ?? null,
                ]
            );
        });

        $shift->load(['swapParent.swapChildren', 'swapChildren']);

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
        abort_unless($shift->is_swap, 422, 'Este turno no corresponde a un cambio.');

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

        if ($shift->swap_parent_id !== null && $shift->swapParent !== null) {
            $parent = $shift->swapParent;
            $changes = [];

            if ($parent->swap_original_date?->toDateString() === $shift->date->toDateString()) {
                $changes['swap_original_date'] = null;
            }
            if ($parent->swap_return_date?->toDateString() === $shift->date->toDateString()) {
                $changes['swap_return_date'] = null;
                $changes['swap_settled'] = false;
            }
            if ($changes !== []) {
                $parent->update($changes);
            }
        }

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

    public function toggleHoliday(Request $request): RedirectResponse|JsonResponse
    {
        Gate::authorize('create', Shift::class);

        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:2020-01-01', 'before_or_equal:2100-12-31'],
            'is_holiday' => ['required', 'boolean'],
            'name' => ['nullable', 'string', 'max:120', 'regex:/^[^\r\n\0]*$/'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $dateStr = $validated['date'];
        $dateCarbon = Carbon::createFromFormat('Y-m-d', $dateStr);
        $nationalName = $this->spainHolidays->forYear($dateCarbon->year)[$dateStr] ?? null;
        $wantHoliday = (bool) $validated['is_holiday'];
        $cleanName = trim((string) ($validated['name'] ?? ''));

        if ($wantHoliday && $nationalName !== null && ($cleanName === '' || $cleanName === $nationalName)) {
            UserHoliday::query()
                ->where('user_id', $user->id)
                ->whereDate('date', $dateStr)
                ->delete();
        } elseif (! $wantHoliday && $nationalName === null) {
            UserHoliday::query()
                ->where('user_id', $user->id)
                ->whereDate('date', $dateStr)
                ->delete();
        } else {
            UserHoliday::updateOrCreate(
                ['user_id' => $user->id, 'date' => $dateStr],
                [
                    'is_holiday' => $wantHoliday,
                    'name' => $wantHoliday ? ($cleanName !== '' ? $cleanName : ($nationalName ?? 'Festivo')) : null,
                ]
            );
        }

        $finalName = $wantHoliday ? ($cleanName !== '' ? $cleanName : ($nationalName ?? 'Festivo')) : '';

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'date' => $dateStr,
                'is_holiday' => $wantHoliday,
                'holiday_name' => $finalName,
            ]);
        }

        return redirect()
            ->route('calendar.index', ['month' => $dateCarbon->format('Y-m')])
            ->with('status', $wantHoliday ? 'Día marcado como festivo.' : 'Marca de festivo quitada.');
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
        $shift->loadMissing(['swapParent.swapChildren', 'swapChildren']);
        $swap = $shift->is_swap ? $shift : $shift->swapParent;
        $changedShift = $swap?->swapOriginalShift;
        $returnShift = $swap?->swapReturnShift;
        $partnerName = $swap?->swap_partner_name ?? '';
        $isPending = $swap !== null
            && ! $swap->swap_settled
            && $swap->swap_return_date === null
            && $swap->swap_direction !== 'settled';

        $swapRole = null;
        if ($swap !== null) {
            if ($shift->is_swap) {
                $swapRole = 'libre';
            } elseif ($swap->swap_return_date?->toDateString() === $shift->date->toDateString()) {
                $swapRole = 'devolucion';
            } else {
                $swapRole = 'cambiado';
            }
        }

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
            'is_swap' => $swap !== null,
            'swap_is_primary' => (bool) $shift->is_swap,
            'swap_role' => $swapRole,
            'swap_primary_date' => $swap?->date?->toDateString() ?? '',
            'swap_partner_name' => $partnerName,
            'swap_original_date' => $swap?->swap_original_date?->toDateString() ?? '',
            'swap_original_shift_type' => $changedShift?->shift_type->value ?? '',
            'swap_return_date' => $swap?->swap_return_date?->toDateString() ?? '',
            'swap_return_shift_type' => $returnShift?->shift_type->value ?? '',
            'swap_direction' => $swap?->swap_direction ?? 'owed_to_me',
            'swap_settled' => (bool) ($swap?->swap_settled ?? false),
            'swap_info' => $swap ? [
                'partner' => $partnerName ?: 'Sin indicar',
                'primary_date' => $swap->date->toDateString(),
                'primary_date_label' => $swap->date->format('d/m/Y'),
                'changed_date' => $swap->swap_original_date?->format('d/m/Y') ?? 'Sin fecha',
                'changed_shift' => $changedShift?->shift_type->label() ?? 'Sin turno asignado',
                'return_date' => $swap->swap_return_date?->format('d/m/Y') ?? 'Pendiente',
                'return_shift' => $returnShift?->shift_type->label() ?? ($isPending ? 'Sin asignar' : 'Saldado'),
                'is_pending' => $isPending,
                'debt' => $isPending
                    ? ($swap->swap_direction === 'i_owe'
                        ? 'Debes un turno a '.($partnerName ?: 'tu compañero/a')
                        : ($partnerName ?: 'Tu compañero/a').' te debe un turno')
                    : 'Cambio devuelto',
            ] : null,
            'notes' => $shift->notes ?? '',
        ];
    }
}
