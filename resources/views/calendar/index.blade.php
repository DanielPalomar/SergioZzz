@php
    $cleanUserName = trim(str_ireplace('Turnoges', '', Auth::user()->name)) ?: trim(Auth::user()->name);
    $firstName = explode(' ', $cleanUserName)[0] ?: Auth::user()->name;
    $hourNow = now()->hour;
    $greeting = $hourNow < 13 ? 'Buenos días' : ($hourNow < 20 ? 'Buenas tardes' : 'Buenas noches');

    $fmtHours = static fn (float|int|string $h): string => rtrim(rtrim(number_format((float) $h, 1, ',', '.'), '0'), ',');

    $calendarDaysJson = $days->map(function (array $day): array {
        /** @var \App\Models\Shift|null $shift */
        $shift = $day['shift'];
        $swap = $shift ? ($shift->is_swap ? $shift : $shift->swapParent) : null;
        $changedShift = $swap?->swapOriginalShift;
        $returnShift = $swap?->swapReturnShift;
        $partnerName = $swap?->swap_partner_name ?: 'Sin indicar';
        $swapPending = $swap !== null
            && ! $swap->swap_settled
            && $swap->swap_return_date === null
            && $swap->swap_direction !== 'settled';
        $swapRole = null;
        if ($swap !== null && $shift !== null) {
            if ($shift->is_swap) {
                $swapRole = 'libre';
            } elseif ($swap->swap_return_date?->toDateString() === $shift->date->toDateString()) {
                $swapRole = 'devolucion';
            } else {
                $swapRole = 'cambiado';
            }
        }

        return [
            'date' => $day['dateString'],
            'dayNumber' => $day['date']->day,
            'dateLabel' => ucfirst($day['date']->locale('es')->translatedFormat('l j \d\e F Y')),
            'inMonth' => $day['inMonth'],
            'isToday' => $day['date']->isToday(),
            'isSaturday' => $day['isSaturday'],
            'isSunday' => $day['isSunday'],
            'isHoliday' => (bool) ($day['isHoliday'] ?? false),
            'isNationalHoliday' => (bool) ($day['isNationalHoliday'] ?? false),
            'holidayName' => (string) ($day['holidayName'] ?? ''),
            'shift' => $shift ? [
                'id' => $shift->id,
                'shift_type' => $shift->shift_type->value,
                'label' => $shift->shift_type->label(),
                'shortCode' => $shift->shift_type->shortCode(),
                'color' => $shift->shift_type->color(),
                'textColor' => $shift->shift_type->textColor(),
                'hours' => $shift->hours,
                'is_swap' => $swap !== null,
                'swap_is_primary' => (bool) $shift->is_swap,
                'swap_role' => $swapRole,
                'swap_primary_date' => $swap?->date?->toDateString() ?? '',
                'swap_partner_name' => $swap?->swap_partner_name ?? '',
                'swap_original_date' => $swap?->swap_original_date?->toDateString() ?? '',
                'swap_original_shift_type' => $changedShift?->shift_type->value ?? '',
                'swap_return_date' => $swap?->swap_return_date?->toDateString() ?? '',
                'swap_return_shift_type' => $returnShift?->shift_type->value ?? '',
                'swap_direction' => $swap?->swap_direction ?? 'owed_to_me',
                'swap_settled' => (bool) ($swap?->swap_settled ?? false),
                'swap_info' => $swap ? [
                    'partner' => $partnerName,
                    'primary_date' => $swap->date->toDateString(),
                    'primary_date_label' => $swap->date->format('d/m/Y'),
                    'changed_date' => $swap->swap_original_date?->format('d/m/Y') ?? 'Sin fecha',
                    'changed_shift' => $changedShift?->shift_type->label() ?? 'Sin turno asignado',
                    'return_date' => $swap->swap_return_date?->format('d/m/Y') ?? 'Pendiente',
                    'return_shift' => $returnShift?->shift_type->label() ?? ($swapPending ? 'Sin asignar' : 'Saldado'),
                    'is_pending' => $swapPending,
                    'debt' => $swapPending
                        ? ($swap->swap_direction === 'i_owe' ? 'Debes un turno a '.$partnerName : $partnerName.' te debe un turno')
                        : 'Cambio devuelto',
                ] : null,
                'notes' => $shift->notes ?? '',
            ] : null,
        ];
    })->values();
    $shiftTypesMetaJson = collect($shiftTypes)->mapWithKeys(static fn (\App\Enums\ShiftType $t): array => [
        $t->value => [
            'shift_type' => $t->value,
            'label' => $t->label(),
            'shortCode' => $t->shortCode(),
            'color' => $t->color(),
            'textColor' => $t->textColor(),
            'hours' => $t->defaultHours(),
        ],
    ]);
@endphp

<x-app-layout>
    <div class="container">
        {{-- Cabecera compacta + estado de hoy --}}
        <section class="md-header-bar">
            <div class="d-flex flex-wrap align-items-center gap-2 gap-md-3">
                <h1 class="h4 fw-bold mb-0">Calendario</h1>

                <div class="md-today-chip">
                    @if ($todayShift)
                        <span class="md-today-dot" style="background: {{ $todayShift->shift_type->color() }}; color: {{ $todayShift->shift_type->textColor() }};">
                            {{ $todayShift->shift_type->shortCode() }}
                        </span>
                        <span>
                            Hoy: <strong>{{ $todayShift->shift_type->label() }}</strong>
                            @if ($todayShift->hours > 0)
                                <span class="text-secondary">({{ $fmtHours($todayShift->hours) }}h)</span>
                            @endif
                        </span>
                    @else
                        <span class="md-today-dot" style="background: #2E9E5B; color: #FFFFFF;">✓</span>
                        <span>
                            Hoy libre
                            @if ($nextShift)
                                <span class="text-secondary">· Próximo: <strong>{{ $nextShift->shift_type->label() }}</strong> ({{ $nextShift->date->format('d/m') }})</span>
                            @endif
                        </span>
                    @endif
                </div>
            </div>

            <a href="{{ route('reports.index', ['tab' => 'mensual', 'month' => $month->format('Y-m')]) }}" class="btn btn-sm btn-soft px-3">
                Ver informes
            </a>
        </section>

        {{-- Tablero mensual continuo + panel lateral --}}
        <div class="row g-4 align-items-start mb-4">
            <div class="col-12 col-lg-8">
                <section class="md-calendar-card">
                    {{-- Barra de mes --}}
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <div class="d-flex align-items-center gap-2">
                            <a class="md-month-nav-btn" href="{{ route('calendar.index', ['month' => $previousMonth]) }}" aria-label="Mes anterior">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
                            </a>
                            <h2 class="h5 fw-bold mb-0 px-1" style="letter-spacing: -0.02em;">
                                {{ ucfirst($month->translatedFormat('F Y')) }}
                            </h2>
                            <a class="md-month-nav-btn" href="{{ route('calendar.index', ['month' => $nextMonth]) }}" aria-label="Mes siguiente">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
                            </a>
                            @if ($month->format('Y-m') !== $currentMonthString)
                                <a href="{{ route('calendar.index', ['month' => $currentMonthString]) }}" class="tg-pill tg-pill-primary text-decoration-none">Hoy</a>
                            @endif
                        </div>

                        <form method="GET" action="{{ route('calendar.index') }}" class="d-inline-flex">
                            <label for="month" class="visually-hidden">Cambiar mes</label>
                            <input id="month" name="month" type="month" value="{{ $month->format('Y-m') }}" class="form-control form-control-sm" onchange="this.form.submit()">
                        </form>
                    </div>

                    {{-- Resumen en píldoras limpias --}}
                    <div class="md-inline-stats">
                        <span class="md-stat-pill">
                            <span class="tg-shift-swatch" style="background: #F5A623;"></span>
                            Horas: <strong><span id="statTotalHours">{{ $fmtHours($totalHours) }}</span> h</strong>
                        </span>
                        <span class="md-stat-pill">
                            <span class="tg-shift-swatch" style="background: #2F80ED;"></span>
                            Días con turno: <strong id="statWorkingDays">{{ $workingDaysCount }}</strong>
                        </span>
                        <span class="md-stat-pill">
                            <span class="tg-shift-swatch" style="background: #F06292;"></span>
                            Vacaciones {{ $month->year }}: <strong><span id="statVacacionesYear">{{ $vacacionesYearCount }}</span> d</strong>
                        </span>
                        @if ($pendingSwaps->count() > 0)
                            <span class="md-stat-pill">
                                <span class="tg-shift-swatch" style="background: #2E9E5B;"></span>
                                Cambios pendientes: <strong>{{ $pendingSwaps->count() }}</strong>
                            </span>
                        @endif
                    </div>

                    {{-- Tablero continuo con líneas de 1px --}}
                    <div class="md-board-wrap">
                        <div class="md-weekdays">
                            @foreach (['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'] as $idx => $weekday)
                                <div class="md-weekday {{ $idx === 5 ? 'is-sat' : ($idx === 6 ? 'is-sun' : '') }}">{{ $weekday }}</div>
                            @endforeach
                        </div>

                        <div class="md-grid" id="mdCalendarGrid">
                            @foreach ($days as $day)
                                @php
                                    /** @var \App\Models\Shift|null $shift */
                                    $shift = $day['shift'];
                                    $tileSwap = $shift ? ($shift->is_swap ? $shift : $shift->swapParent) : null;
                                    $tileSwapRole = null;
                                    if ($tileSwap && $shift) {
                                        $tileSwapRole = $shift->is_swap
                                            ? 'libre'
                                            : ($tileSwap->swap_return_date?->toDateString() === $shift->date->toDateString() ? 'devolucion' : 'cambiado');
                                    }
                                    $tilePartnerFirst = $tileSwap && $tileSwap->swap_partner_name
                                        ? explode(' ', trim($tileSwap->swap_partner_name))[0]
                                        : '';
                                    $tileStyle = $shift
                                        ? "--day-bg: {$shift->shift_type->color()}; --day-fg: {$shift->shift_type->textColor()};"
                                        : '';
                                @endphp
                                <button
                                    type="button"
                                    class="md-day {{ $shift ? 'has-shift' : '' }} {{ $day['inMonth'] ? '' : 'is-other-month' }} {{ $day['date']->isToday() ? 'is-today' : '' }} {{ $day['isSaturday'] ? 'is-sat' : '' }} {{ $day['isSunday'] ? 'is-sun' : '' }} {{ ($day['isHoliday'] ?? false) ? 'is-holiday' : '' }}"
                                    style="{{ $tileStyle }}"
                                    data-date="{{ $day['dateString'] }}"
                                    data-shift-type="{{ $shift?->shift_type?->value ?? '' }}"
                                    onclick="window.mdSelectDay('{{ $day['dateString'] }}')"
                                >
                                    <div class="w-100">
                                        <div class="md-day-top">
                                            <span class="md-day-num">{{ $day['date']->day }}</span>
                                            <span class="md-day-flags" data-slot-top-badge>
                                                @if ($day['isHoliday'] ?? false)
                                                    <span class="md-holiday-dot d-md-none" title="{{ $day['holidayName'] ?: 'Festivo' }}"></span>
                                                @endif
                                                @if ($tileSwap)
                                                    <span class="d-none d-md-inline" title="Vinculado a cambio de turno">⇄</span>
                                                @endif
                                                @if ($shift?->notes)
                                                    <span class="d-none d-md-inline" title="Tiene nota">•</span>
                                                @endif
                                            </span>
                                        </div>
                                        <div class="md-holiday-label d-none d-md-block {{ ($day['isHoliday'] ?? false) ? '' : 'd-none' }}" data-slot-holiday title="{{ $day['holidayName'] ?? '' }}">
                                            {{ ($day['isHoliday'] ?? false) ? ($day['holidayName'] ?: 'Festivo') : '' }}
                                        </div>
                                    </div>

                                    <div class="w-100 mt-auto" data-slot-body>
                                        @if ($shift)
                                            <div class="md-shift-sticker">
                                                <span class="md-sticker-title">
                                                    <span class="d-md-none">{{ $shift->shift_type->shortCode() }}</span>
                                                    <span class="d-none d-md-inline">{{ $shift->shift_type->label() }}</span>
                                                </span>
                                                @if ($shift->hours > 0)
                                                    <span class="md-sticker-hrs d-none d-md-inline">{{ $fmtHours($shift->hours) }}h</span>
                                                @endif
                                            </div>
                                            @if ($tileSwap)
                                                <div class="md-day-swap-note d-none d-md-block">
                                                    @if ($tileSwapRole === 'devolucion')
                                                        ⇄ Dev. {{ $tilePartnerFirst ?: 'cambio' }}
                                                    @elseif ($tileSwapRole === 'cambiado')
                                                        ⇄ Cambio {{ $tilePartnerFirst }}
                                                    @elseif ($tilePartnerFirst)
                                                        ⇄ {{ $tilePartnerFirst }}
                                                    @else
                                                        ⇄ Cambio
                                                    @endif
                                                </div>
                                            @endif
                                        @endif
                                    </div>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    {{-- Desglose por tipo de turno en el mes --}}
                    <div class="md-summary-strip" id="mdSummaryStrip">
                        @foreach ($shiftTypes as $type)
                            <span
                                class="md-summary-chip {{ ($countsByType[$type->value] ?? 0) === 0 ? 'd-none' : '' }}"
                                data-summary-type="{{ $type->value }}"
                            >
                                <span class="tg-shift-swatch" style="background-color: {{ $type->color() }};"></span>
                                <span>{{ $type->label() }}</span>
                                <strong data-summary-count>{{ $countsByType[$type->value] ?? 0 }}</strong>
                            </span>
                        @endforeach
                        <span class="small text-secondary ms-auto d-none d-sm-inline">
                            M/T 7h · Noche 10h · Dobles sumados
                        </span>
                    </div>
                </section>
            </div>

            {{-- Columna derecha: Panel de sellos de turno --}}
            <div class="col-12 col-lg-4">
                <aside class="md-dock-card p-3 p-md-4">
                    <div class="md-dock-date-box mb-3">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                            <span class="small text-secondary fw-medium">Día seleccionado</span>
                            <div class="d-inline-flex align-items-center gap-1">
                                <button type="button" class="md-day-step-btn" onclick="window.mdAdvanceDay(-1)" title="Día anterior" aria-label="Día anterior">‹</button>
                                <button type="button" class="md-day-step-btn" onclick="window.mdAdvanceDay(1)" title="Día siguiente" aria-label="Día siguiente">›</button>
                            </div>
                        </div>
                        <div class="d-flex align-items-center justify-content-between gap-2">
                            <div class="fw-bold small" id="dockSelectedDateLabel">—</div>
                            <span id="dockSelectedShiftPill" class="tg-pill">Libre</span>
                        </div>
                        <div class="d-flex align-items-center justify-content-between gap-2 mt-2 pt-2 border-top">
                            <button type="button" id="dockHolidayToggleBtn" class="md-holiday-toggle-btn" onclick="window.mdToggleHoliday()">
                                <span class="md-holiday-dot"></span>
                                <span id="dockHolidayToggleText">Marcar festivo</span>
                            </button>
                            <div id="dockHolidayNameWrap" class="d-none flex-grow-1">
                                <input
                                    type="text"
                                    id="dockHolidayNameInput"
                                    class="form-control form-control-sm py-0 px-2"
                                    style="font-size: 0.74rem; height: 26px;"
                                    maxlength="120"
                                    placeholder="Nombre del festivo"
                                    onchange="window.mdSaveHolidayName()"
                                >
                            </div>
                        </div>
                    </div>

                    <div class="md-dock-tabs mb-3" role="tablist">
                        <button type="button" class="md-dock-tab is-active" data-dock-tab="keypad">Asignación rápida</button>
                        <button type="button" class="md-dock-tab" data-dock-tab="detail">Cambio / Nota</button>
                    </div>

                    {{-- TAB 1: ASIGNACIÓN RÁPIDA --}}
                    <div id="dockPaneKeypad">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="small text-secondary">Selecciona un turno:</span>
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" role="switch" id="autoAdvanceSwitch" checked>
                                <label class="form-check-label small fw-medium" for="autoAdvanceSwitch">Avance auto</label>
                            </div>
                        </div>

                        <div class="md-stamp-grid mb-3">
                            @foreach ($shiftTypes as $type)
                                <button
                                    type="button"
                                    class="md-stamp-btn"
                                    data-type="{{ $type->value }}"
                                    style="--stamp-color: {{ $type->color() }};"
                                    onclick="window.mdQuickAssign('{{ $type->value }}')"
                                >
                                    <span class="md-stamp-badge" style="background-color: {{ $type->color() }}; color: {{ $type->textColor() }};">
                                        {{ $type->shortCode() }}
                                    </span>
                                    <span class="md-stamp-info">
                                        <span class="md-stamp-name">{{ $type->label() }}</span>
                                        <span class="md-stamp-hrs">
                                            @if ($type->defaultHours() > 0)
                                                {{ $fmtHours($type->defaultHours()) }} horas
                                            @elseif ($type === \App\Enums\ShiftType::LIBRE_CAMBIO)
                                                Cambio
                                            @elseif ($type === \App\Enums\ShiftType::LIBRE_DISPOSICION)
                                                Libre disposición
                                            @else
                                                Día libre
                                            @endif
                                        </span>
                                    </span>
                                </button>
                            @endforeach
                        </div>

                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-sm btn-soft flex-fill" onclick="window.mdQuickClear()">
                                Limpiar día
                            </button>
                            <button type="button" class="btn btn-sm btn-soft flex-fill" onclick="window.mdAdvanceDay(1)">
                                Siguiente →
                            </button>
                        </div>

                        <div id="dockQuickFeedback" class="small text-success fw-medium mt-2 d-none"></div>
                    </div>

                    {{-- TAB 2: DETALLE, NOTAS Y CAMBIO DE TURNO --}}
                    <div id="dockPaneDetail" class="d-none">
                        <div id="detailSwapInfo" class="tg-subbox p-3 mb-3 small d-none" role="status">
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                <span class="fw-bold">Detalle del cambio</span>
                                <span id="detailSwapInfoDebt" class="tg-pill"></span>
                            </div>
                            <div class="mb-1"><span class="text-secondary">Con quién:</span> <strong id="detailSwapInfoPartner"></strong></div>
                            <div class="mb-1"><span class="text-secondary">Día cambiado:</span> <span id="detailSwapInfoChanged" class="fw-medium"></span></div>
                            <div><span class="text-secondary">Devolución:</span> <span id="detailSwapInfoReturn" class="fw-medium"></span></div>
                            <button type="button" id="detailSwapJumpPrimaryBtn" class="btn btn-sm btn-soft w-100 mt-2 d-none">
                                Editar desde el día libre
                            </button>
                        </div>

                        <form method="POST" action="{{ route('calendar.shifts.upsert') }}" id="detailShiftForm">
                            @csrf
                            <input type="hidden" name="date" id="detail_date">

                            <div class="mb-3">
                                <label for="detail_shift_type" class="form-label small fw-semibold">Turno</label>
                                <select id="detail_shift_type" name="shift_type" class="form-select form-select-sm">
                                    @foreach ($shiftTypes as $type)
                                        <option value="{{ $type->value }}">
                                            {{ $type->label() }} ({{ $type->defaultHours() }}h)
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" role="switch" id="detail_is_swap" name="is_swap" value="1">
                                <label class="form-check-label small fw-medium" for="detail_is_swap">
                                    Es un cambio con compañero/a
                                </label>
                            </div>

                            <div id="detailSwapBox" class="tg-subbox p-3 mb-3 d-none">
                                <div class="mb-2">
                                    <label for="detail_swap_partner" class="form-label small fw-semibold">Compañero/a</label>
                                    <input type="text" class="form-control form-control-sm" id="detail_swap_partner" name="swap_partner_name" placeholder="Nombre del compañero/a">
                                </div>
                                <div class="row g-2 mb-2">
                                    <div class="col-6">
                                        <label for="detail_swap_orig" class="form-label small fw-semibold">Día cambiado</label>
                                        <input type="date" class="form-control form-control-sm" id="detail_swap_orig" name="swap_original_date">
                                    </div>
                                    <div class="col-6">
                                        <label for="detail_swap_orig_type" class="form-label small fw-semibold">Turno del día cambiado</label>
                                        <select class="form-select form-select-sm" id="detail_swap_orig_type" name="swap_original_shift_type">
                                            <option value="">Sin asignar</option>
                                            @foreach ($shiftTypes as $type)
                                                @if ($type->defaultHours() > 0)
                                                    <option value="{{ $type->value }}">{{ $type->label() }}</option>
                                                @endif
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="row g-2 mb-2">
                                    <div class="col-6">
                                        <label for="detail_swap_ret" class="form-label small fw-semibold">Fecha de devolución</label>
                                        <input type="date" class="form-control form-control-sm" id="detail_swap_ret" name="swap_return_date">
                                    </div>
                                    <div class="col-6">
                                        <label for="detail_swap_ret_type" class="form-label small fw-semibold">Turno de devolución</label>
                                        <select class="form-select form-select-sm" id="detail_swap_ret_type" name="swap_return_shift_type">
                                            <option value="">Sin asignar</option>
                                            @foreach ($shiftTypes as $type)
                                                @if ($type->defaultHours() > 0)
                                                    <option value="{{ $type->value }}">{{ $type->label() }}</option>
                                                @endif
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <p class="small text-secondary mb-2">Al guardar, los turnos indicados quedarán asignados en sus fechas del calendario.</p>
                                <div>
                                    <label for="detail_swap_dir" class="form-label small fw-semibold">Si aún no tiene fecha</label>
                                    <select class="form-select form-select-sm" id="detail_swap_dir" name="swap_direction">
                                        <option value="owed_to_me">Me deben este turno</option>
                                        <option value="i_owe">Debo devolver este turno</option>
                                        <option value="settled">Ya está saldado</option>
                                    </select>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="detail_notes" class="form-label small fw-semibold">Nota personal</label>
                                <textarea id="detail_notes" name="notes" rows="2" class="form-control form-control-sm" placeholder="Añade un recordatorio..."></textarea>
                            </div>

                            <div class="d-flex justify-content-between gap-2">
                                <button type="button" id="detailDeleteBtn" class="btn btn-sm btn-outline-danger d-none" onclick="window.mdQuickClear()">
                                    Quitar
                                </button>
                                <button type="submit" class="btn btn-sm btn-dark ms-auto px-4">
                                    Guardar
                                </button>
                            </div>
                        </form>
                    </div>
                </aside>
            </div>
        </div>

        {{-- Cambios pendientes sin fecha de devolución --}}
        @if ($pendingSwaps->isNotEmpty())
            <section class="card mb-4 overflow-hidden">
                <div class="card-header py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div>
                        <h2 class="h6 fw-bold mb-0">Cambios pendientes de devolver</h2>
                        <p class="small text-secondary mb-0">Control rápido de turnos que te deben o que tienes pendientes de devolver.</p>
                    </div>
                    <span class="tg-pill tg-pill-warning">{{ $pendingSwaps->count() }} pendiente(s)</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead>
                            <tr>
                                <th class="ps-4">Día</th>
                                <th>Turno</th>
                                <th>Con quién</th>
                                <th>Día cambiado / turno</th>
                                <th>Estado</th>
                                <th class="text-end pe-4">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pendingSwaps as $swap)
                                <tr>
                                    <td class="ps-4 fw-semibold">{{ $swap->date->format('d/m/Y') }}</td>
                                    <td>
                                        <span class="badge px-2 py-1" style="background-color: {{ $swap->shift_type->color() }}; color: {{ $swap->shift_type->textColor() }};">
                                            {{ $swap->shift_type->label() }}
                                        </span>
                                    </td>
                                    <td class="fw-medium">{{ $swap->swap_partner_name ?: 'Sin indicar' }}</td>
                                    <td>
                                        {{ $swap->swap_original_date?->format('d/m/Y') ?? 'Sin fecha' }}
                                        · {{ $swap->swapOriginalShift?->shift_type->label() ?? 'Sin turno' }}
                                    </td>
                                    <td>
                                        @if ($swap->swap_direction === 'i_owe')
                                            <span class="tg-pill tg-pill-danger">Debo devolverlo</span>
                                        @else
                                            <span class="tg-pill tg-pill-success">Me lo deben</span>
                                        @endif
                                    </td>
                                    <td class="text-end pe-4">
                                        <div class="d-inline-flex gap-1">
                                            <form method="POST" action="{{ route('calendar.shifts.settle', $swap) }}">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-soft text-success">
                                                    ✓ Devuelto hoy
                                                </button>
                                            </form>
                                            <button
                                                type="button"
                                                class="btn btn-sm btn-soft"
                                                onclick="window.mdSelectDay('{{ $swap->date->toDateString() }}', 'detail')"
                                            >
                                                Editar
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const viewMonth = "{{ $month->format('Y-m') }}";
            const daysList = @json($calendarDaysJson);

            const daysMap = new Map();
            daysList.forEach((d) => daysMap.set(d.date, d));

            let selectedDate = "{{ $selectedDefaultDate }}";
            if (!daysMap.has(selectedDate) && daysList.length > 0) {
                selectedDate = daysList[0].date;
            }

            const tabs = {
                keypad: document.getElementById('dockPaneKeypad'),
                detail: document.getElementById('dockPaneDetail'),
            };

            const switchDockTab = (name) => {
                document.querySelectorAll('.md-dock-tab').forEach((btn) => {
                    btn.classList.toggle('is-active', btn.dataset.dockTab === name);
                });
                Object.entries(tabs).forEach(([k, el]) => {
                    el?.classList.toggle('d-none', k !== name);
                });
            };

            document.querySelectorAll('.md-dock-tab').forEach((btn) => {
                btn.addEventListener('click', () => switchDockTab(btn.dataset.dockTab));
            });

            const detailSwapCheck = document.getElementById('detail_is_swap');
            const detailSwapBox = document.getElementById('detailSwapBox');
            const detailTypeSelect = document.getElementById('detail_shift_type');
            const detailSwapOriginalDate = document.getElementById('detail_swap_orig');
            const detailSwapOriginalType = document.getElementById('detail_swap_orig_type');
            const detailSwapReturnDate = document.getElementById('detail_swap_ret');
            const detailSwapReturnType = document.getElementById('detail_swap_ret_type');
            const detailSwapInfo = document.getElementById('detailSwapInfo');

            const syncDetailSwap = () => {
                if (detailTypeSelect.value === 'libre_cambio') {
                    detailSwapCheck.checked = true;
                }
                detailSwapBox.classList.toggle('d-none', !detailSwapCheck.checked);
                detailSwapOriginalDate.required = detailSwapCheck.checked && Boolean(detailSwapOriginalType.value);
                detailSwapOriginalType.required = detailSwapCheck.checked && Boolean(detailSwapOriginalDate.value);
                detailSwapReturnDate.required = detailSwapCheck.checked && Boolean(detailSwapReturnType.value);
                detailSwapReturnType.required = detailSwapCheck.checked && Boolean(detailSwapReturnDate.value);
            };
            detailSwapCheck.addEventListener('change', syncDetailSwap);
            detailTypeSelect.addEventListener('change', syncDetailSwap);
            [detailSwapOriginalDate, detailSwapOriginalType, detailSwapReturnDate, detailSwapReturnType].forEach((input) => {
                input.addEventListener('change', syncDetailSwap);
            });

            const formatHours = (val) => {
                const n = Number(val || 0);
                return Number.isInteger(n) ? String(n) : n.toFixed(1).replace('.', ',');
            };

            const renderDayCell = (dateStr) => {
                const day = daysMap.get(dateStr);
                const btn = document.querySelector(`.md-day[data-date="${dateStr}"]`);
                if (!day || !btn) return;

                const topBadge = btn.querySelector('[data-slot-top-badge]');
                const bodySlot = btn.querySelector('[data-slot-body]');
                const holidaySlot = btn.querySelector('[data-slot-holiday]');
                topBadge.replaceChildren();
                bodySlot.replaceChildren();

                btn.classList.toggle('is-holiday', Boolean(day.isHoliday));
                if (day.isHoliday) {
                    const mobileDot = document.createElement('span');
                    mobileDot.className = 'md-holiday-dot d-md-none';
                    mobileDot.title = day.holidayName || 'Festivo';
                    topBadge.appendChild(mobileDot);

                    if (holidaySlot) {
                        holidaySlot.textContent = day.holidayName || 'Festivo';
                        holidaySlot.title = day.holidayName || 'Festivo';
                        holidaySlot.className = 'md-holiday-label d-none d-md-block';
                    }
                } else if (holidaySlot) {
                    holidaySlot.textContent = '';
                    holidaySlot.title = '';
                    holidaySlot.className = 'md-holiday-label d-none';
                }

                if (day.shift) {
                    const s = day.shift;
                    btn.classList.add('has-shift');
                    btn.dataset.shiftType = s.shift_type;
                    btn.style.setProperty('--day-bg', s.color);
                    btn.style.setProperty('--day-fg', s.textColor);

                    if (s.is_swap) {
                        const swapFlag = document.createElement('span');
                        swapFlag.className = 'd-none d-md-inline';
                        swapFlag.title = 'Cambio de turno';
                        swapFlag.textContent = '⇄';
                        topBadge.appendChild(swapFlag);
                    }
                    if (s.notes) {
                        const noteFlag = document.createElement('span');
                        noteFlag.className = 'd-none d-md-inline';
                        noteFlag.title = 'Tiene nota';
                        noteFlag.textContent = '•';
                        topBadge.appendChild(noteFlag);
                    }

                    const sticker = document.createElement('div');
                    sticker.className = 'md-shift-sticker';

                    const titleSpan = document.createElement('span');
                    titleSpan.className = 'md-sticker-title';

                    const shortSpan = document.createElement('span');
                    shortSpan.className = 'd-md-none';
                    shortSpan.textContent = s.shortCode;

                    const fullSpan = document.createElement('span');
                    fullSpan.className = 'd-none d-md-inline';
                    fullSpan.textContent = s.label;

                    titleSpan.appendChild(shortSpan);
                    titleSpan.appendChild(fullSpan);
                    sticker.appendChild(titleSpan);

                    if (s.hours > 0) {
                        const hrsSpan = document.createElement('span');
                        hrsSpan.className = 'md-sticker-hrs d-none d-md-inline';
                        hrsSpan.textContent = `${formatHours(s.hours)}h`;
                        sticker.appendChild(hrsSpan);
                    }

                    bodySlot.appendChild(sticker);

                    if (s.is_swap) {
                        const partnerDiv = document.createElement('div');
                        partnerDiv.className = 'md-day-swap-note d-none d-md-block';
                        const firstPartner = (s.swap_partner_name || '').trim().split(' ')[0] || '';
                        if (s.swap_role === 'devolucion') {
                            partnerDiv.textContent = `⇄ Dev. ${firstPartner || 'cambio'}`;
                        } else if (s.swap_role === 'cambiado') {
                            partnerDiv.textContent = `⇄ Cambio ${firstPartner}`.trim();
                        } else {
                            partnerDiv.textContent = `⇄ ${firstPartner || 'Cambio'}`;
                        }
                        bodySlot.appendChild(partnerDiv);
                    }
                } else {
                    btn.classList.remove('has-shift');
                    btn.dataset.shiftType = '';
                    btn.style.removeProperty('--day-bg');
                    btn.style.removeProperty('--day-fg');
                }

                btn.classList.remove('is-pulse');
                void btn.offsetWidth;
                btn.classList.add('is-pulse');
            };

            const updateStatsUi = (stats) => {
                if (!stats) return;
                const hoursEl = document.getElementById('statTotalHours');
                if (hoursEl) hoursEl.textContent = formatHours(stats.totalHours);

                const workEl = document.getElementById('statWorkingDays');
                if (workEl && stats.workingDaysCount !== undefined) {
                    workEl.textContent = String(stats.workingDaysCount);
                }

                const vacEl = document.getElementById('statVacacionesYear');
                if (vacEl && stats.vacacionesYearCount !== undefined) {
                    vacEl.textContent = String(stats.vacacionesYearCount);
                }

                Object.entries(stats.countsByType || {}).forEach(([typeKey, count]) => {
                    const chip = document.querySelector(`[data-summary-type="${typeKey}"]`);
                    if (!chip) return;
                    chip.classList.toggle('d-none', Number(count) === 0);
                    const cntEl = chip.querySelector('[data-summary-count]');
                    if (cntEl) cntEl.textContent = String(count);
                });
            };

            const syncDockForSelected = () => {
                const day = daysMap.get(selectedDate);
                if (!day) return;

                document.querySelectorAll('.md-day.is-selected').forEach((el) => el.classList.remove('is-selected'));
                document.querySelector(`.md-day[data-date="${selectedDate}"]`)?.classList.add('is-selected');

                document.querySelectorAll('.md-stamp-btn').forEach((btn) => {
                    btn.classList.toggle('is-current', Boolean(day.shift && btn.dataset.type === day.shift.shift_type));
                });

                document.getElementById('dockSelectedDateLabel').textContent = day.dateLabel;
                const holidayBtn = document.getElementById('dockHolidayToggleBtn');
                const holidayText = document.getElementById('dockHolidayToggleText');
                const holidayWrap = document.getElementById('dockHolidayNameWrap');
                const holidayInput = document.getElementById('dockHolidayNameInput');
                if (holidayBtn && holidayText && holidayWrap && holidayInput) {
                    holidayBtn.classList.toggle('is-active', Boolean(day.isHoliday));
                    holidayText.textContent = day.isHoliday ? 'Festivo' : 'Marcar festivo';
                    holidayWrap.classList.toggle('d-none', !day.isHoliday);
                    holidayInput.value = day.isHoliday ? (day.holidayName || 'Festivo') : '';
                }

                const pill = document.getElementById('dockSelectedShiftPill');
                if (day.shift) {
                    pill.textContent = day.shift.label + (day.shift.hours > 0 ? ` · ${formatHours(day.shift.hours)}h` : '');
                    pill.style.backgroundColor = day.shift.color;
                    pill.style.color = day.shift.textColor;
                    pill.style.borderColor = 'transparent';
                } else {
                    pill.textContent = 'Libre';
                    pill.style.backgroundColor = '';
                    pill.style.color = '';
                    pill.style.borderColor = '';
                }

                document.getElementById('detail_date').value = day.date;
                detailTypeSelect.value = day.shift?.shift_type || 'manana';
                detailSwapCheck.checked = Boolean(day.shift?.swap_is_primary);
                document.getElementById('detail_swap_partner').value = day.shift?.swap_partner_name || '';
                document.getElementById('detail_swap_orig').value = day.shift?.swap_original_date || '';
                detailSwapOriginalType.value = day.shift?.swap_original_shift_type || '';
                document.getElementById('detail_swap_ret').value = day.shift?.swap_return_date || '';
                detailSwapReturnType.value = day.shift?.swap_return_shift_type || '';
                document.getElementById('detail_swap_dir').value = day.shift?.swap_direction || 'owed_to_me';
                document.getElementById('detail_notes').value = day.shift?.notes || '';
                document.getElementById('detailDeleteBtn').classList.toggle('d-none', !day.shift);
                syncDetailSwap();

                const swapInfo = day.shift?.swap_info;
                detailSwapInfo.classList.toggle('d-none', !swapInfo);
                if (swapInfo) {
                    switchDockTab('detail');
                    document.getElementById('detailSwapInfoPartner').textContent = swapInfo.partner;
                    document.getElementById('detailSwapInfoChanged').textContent = `${swapInfo.changed_date} · ${swapInfo.changed_shift}`;
                    document.getElementById('detailSwapInfoReturn').textContent = `${swapInfo.return_date} · ${swapInfo.return_shift}`;
                    const debtPill = document.getElementById('detailSwapInfoDebt');
                    debtPill.textContent = swapInfo.debt;
                    debtPill.className = 'tg-pill ' + (swapInfo.is_pending
                        ? (day.shift?.swap_direction === 'i_owe' ? 'tg-pill-danger' : 'tg-pill-warning')
                        : 'tg-pill-success');

                    const jumpBtn = document.getElementById('detailSwapJumpPrimaryBtn');
                    if (jumpBtn) {
                        const isChildSwapDay = !day.shift?.swap_is_primary && Boolean(swapInfo.primary_date);
                        jumpBtn.classList.toggle('d-none', !isChildSwapDay);
                        if (isChildSwapDay) {
                            jumpBtn.textContent = `Editar cambio desde el día libre (${swapInfo.primary_date_label})`;
                            jumpBtn.onclick = () => {
                                if (daysMap.has(swapInfo.primary_date)) {
                                    window.mdSelectDay(swapInfo.primary_date, 'detail');
                                } else {
                                    navigateToMonthDay(swapInfo.primary_date);
                                }
                            };
                        }
                    }
                }
            };

            window.mdSelectDay = (dateStr, openTab = null) => {
                if (!daysMap.has(dateStr)) return;
                selectedDate = dateStr;
                syncDockForSelected();
                if (openTab) {
                    switchDockTab(openTab);
                    document.querySelector('.md-dock-card')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
            };

            const autoAdvanceSwitch = document.getElementById('autoAdvanceSwitch');
            if (autoAdvanceSwitch) {
                try {
                    const savedAuto = localStorage.getItem('tg_auto_advance');
                    if (savedAuto !== null) {
                        autoAdvanceSwitch.checked = savedAuto === '1';
                    }
                    autoAdvanceSwitch.addEventListener('change', () => {
                        try {
                            localStorage.setItem('tg_auto_advance', autoAdvanceSwitch.checked ? '1' : '0');
                        } catch (e) {}
                    });
                } catch (e) {}
            }

            const addDaysToIso = (isoDate, delta) => {
                const [y, m, d] = isoDate.split('-').map(Number);
                const dt = new Date(Date.UTC(y, m - 1, d + delta));
                const yy = dt.getUTCFullYear();
                const mm = String(dt.getUTCMonth() + 1).padStart(2, '0');
                const dd = String(dt.getUTCDate()).padStart(2, '0');
                return `${yy}-${mm}-${dd}`;
            };

            let shiftRequestQueue = Promise.resolve();
            let navigatingMonth = false;
            const navigateToMonthDay = (isoDate) => {
                if (navigatingMonth) return;
                navigatingMonth = true;
                const targetMonth = isoDate.slice(0, 7);
                showQuickFeedback('Cambiando de mes...');
                shiftRequestQueue.finally(() => {
                    window.location.href = `{{ route('calendar.index') }}?month=${encodeURIComponent(targetMonth)}&day=${encodeURIComponent(isoDate)}`;
                });
            };

            window.mdAdvanceDay = (step = 1) => {
                const idx = daysList.findIndex((d) => d.date === selectedDate);
                const currentDay = idx >= 0 ? daysList[idx] : null;
                const nextIdx = idx + step;
                const nextDay = nextIdx >= 0 && nextIdx < daysList.length ? daysList[nextIdx] : null;

                // Si cruzamos del mes actual a otro mes o llegamos al límite del tablero, pasamos de mes automáticamente
                if (!nextDay) {
                    navigateToMonthDay(addDaysToIso(selectedDate, step));
                    return;
                }

                if (currentDay?.inMonth && !nextDay.inMonth) {
                    navigateToMonthDay(nextDay.date);
                    return;
                }

                selectedDate = nextDay.date;
                syncDockForSelected();
            };

            const showQuickFeedback = (msg) => {
                const fb = document.getElementById('dockQuickFeedback');
                if (!fb) return;
                fb.textContent = msg;
                fb.classList.remove('d-none');
                clearTimeout(window._mdFbTimer);
                window._mdFbTimer = setTimeout(() => fb.classList.add('d-none'), 1600);
            };

            window.mdToggleHoliday = async () => {
                const current = selectedDate;
                const day = daysMap.get(current);
                if (!day) return;

                const nextState = !Boolean(day.isHoliday);
                const inputVal = document.getElementById('dockHolidayNameInput')?.value?.trim() || '';

                try {
                    const res = await fetch("{{ route('calendar.holidays.toggle') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify({
                            date: current,
                            is_holiday: nextState,
                            name: nextState ? (inputVal || day.holidayName || 'Festivo') : null,
                        }),
                    });

                    if (!res.ok) return;
                    const data = await res.json();
                    day.isHoliday = Boolean(data.is_holiday);
                    day.holidayName = data.holiday_name || '';
                    renderDayCell(current);
                    syncDockForSelected();
                    showQuickFeedback(day.isHoliday ? 'Marcado como festivo' : 'Festivo quitado');
                } catch (e) {
                    console.error(e);
                }
            };

            window.mdSaveHolidayName = async () => {
                const current = selectedDate;
                const day = daysMap.get(current);
                if (!day || !day.isHoliday) return;

                const inputVal = document.getElementById('dockHolidayNameInput')?.value?.trim() || 'Festivo';

                try {
                    const res = await fetch("{{ route('calendar.holidays.toggle') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify({
                            date: current,
                            is_holiday: true,
                            name: inputVal,
                        }),
                    });

                    if (!res.ok) return;
                    const data = await res.json();
                    day.holidayName = data.holiday_name || 'Festivo';
                    renderDayCell(current);
                    showQuickFeedback('Nombre del festivo guardado');
                } catch (e) {
                    console.error(e);
                }
            };

            const shiftTypesMeta = @json($shiftTypesMetaJson);
            const dayVersions = new Map();

            window.mdQuickAssign = (shiftTypeKey) => {
                const current = selectedDate;
                const day = daysMap.get(current);
                const meta = shiftTypesMeta[shiftTypeKey];
                if (!day || !meta || navigatingMonth) return;

                if (shiftTypeKey === 'libre_cambio') {
                    detailTypeSelect.value = shiftTypeKey;
                    detailSwapCheck.checked = true;
                    syncDetailSwap();
                    switchDockTab('detail');
                    detailSwapOriginalDate.focus();
                    return;
                }

                const prevShift = day.shift ? { ...day.shift } : null;
                const opVersion = (dayVersions.get(current) || 0) + 1;
                dayVersions.set(current, opVersion);

                // Actualización optimista inmediata
                day.shift = {
                    id: prevShift?.id ?? null,
                    shift_type: meta.shift_type,
                    label: meta.label,
                    shortCode: meta.shortCode,
                    color: meta.color,
                    textColor: meta.textColor,
                    hours: meta.hours,
                    is_swap: false,
                    swap_is_primary: false,
                    swap_partner_name: '',
                    swap_original_date: '',
                    swap_original_shift_type: '',
                    swap_return_date: '',
                    swap_return_shift_type: '',
                    swap_direction: 'owed_to_me',
                    swap_settled: false,
                    swap_info: null,
                    notes: prevShift?.notes || '',
                };

                renderDayCell(current);
                showQuickFeedback(`Asignado: ${meta.label}`);

                // Encolamos primero la petición para que un cambio de mes espere a guardarla
                shiftRequestQueue = shiftRequestQueue.then(async () => {
                    try {
                        const res = await fetch("{{ route('calendar.shifts.upsert') }}", {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            body: JSON.stringify({
                                date: current,
                                shift_type: shiftTypeKey,
                                is_swap: false,
                                view_month: viewMonth,
                            }),
                        });

                        if (!res.ok) {
                            if (dayVersions.get(current) === opVersion) {
                                day.shift = prevShift;
                                renderDayCell(current);
                                if (selectedDate === current) syncDockForSelected();
                                showQuickFeedback('No se pudo guardar el turno');
                            }
                            return;
                        }

                        const data = await res.json();
                        if (dayVersions.get(current) === opVersion) {
                            day.shift = data.shift;
                            renderDayCell(current);
                            if (selectedDate === current) syncDockForSelected();
                        } else if (day.shift && !day.shift.id && data.shift?.id) {
                            day.shift.id = data.shift.id;
                        }
                        updateStatsUi(data.stats);
                    } catch (e) {
                        console.error(e);
                        if (dayVersions.get(current) === opVersion) {
                            day.shift = prevShift;
                            renderDayCell(current);
                            if (selectedDate === current) syncDockForSelected();
                        }
                    }
                });

                if (document.getElementById('autoAdvanceSwitch')?.checked) {
                    window.mdAdvanceDay(1);
                } else {
                    syncDockForSelected();
                }
            };

            window.mdQuickClear = () => {
                const current = selectedDate;
                const day = daysMap.get(current);
                if (navigatingMonth) return;
                if (!day || !day.shift) {
                    if (document.getElementById('autoAdvanceSwitch')?.checked) {
                        window.mdAdvanceDay(1);
                    }
                    return;
                }

                const prevShift = { ...day.shift };
                const opVersion = (dayVersions.get(current) || 0) + 1;
                dayVersions.set(current, opVersion);

                day.shift = null;
                renderDayCell(current);
                showQuickFeedback('Día limpiado');

                shiftRequestQueue = shiftRequestQueue.then(async () => {
                    const shiftId = prevShift.id || day.shift?.id;
                    if (!shiftId) return;

                    try {
                        const res = await fetch(`{{ url('/calendario/turnos') }}/${shiftId}?view_month=${encodeURIComponent(viewMonth)}`, {
                            method: 'DELETE',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                        });

                        if (!res.ok) {
                            if (dayVersions.get(current) === opVersion) {
                                day.shift = prevShift;
                                renderDayCell(current);
                                if (selectedDate === current) syncDockForSelected();
                            }
                            return;
                        }

                        const data = await res.json();
                        updateStatsUi(data.stats);
                    } catch (e) {
                        console.error(e);
                        if (dayVersions.get(current) === opVersion) {
                            day.shift = prevShift;
                            renderDayCell(current);
                            if (selectedDate === current) syncDockForSelected();
                        }
                    }
                });

                if (document.getElementById('autoAdvanceSwitch')?.checked) {
                    window.mdAdvanceDay(1);
                } else {
                    syncDockForSelected();
                }
            };

            syncDockForSelected();
        });
    </script>
</x-app-layout>
