@php
    $firstName = explode(' ', trim(Auth::user()->name))[0] ?: Auth::user()->name;
@endphp

<x-app-layout>
    <div class="container">
        {{-- Cabecera limpia, luminosa y humana --}}
        <section class="tg-calendar-top mb-3">
            <div class="row align-items-center g-3">
                <div class="col-12 col-lg-7">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <span class="small text-secondary">Hola, <strong class="text-dark">{{ $firstName }}</strong></span>
                        <span class="text-secondary opacity-50">·</span>
                        <span class="small text-secondary">Tu cuadrante personal</span>
                        @if ($month->format('Y-m') !== $currentMonthString)
                            <a href="{{ route('calendar.index', ['month' => $currentMonthString]) }}" class="tg-pill tg-pill-primary text-decoration-none ms-1">
                                Volver a hoy
                            </a>
                        @endif
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <h1 class="h3 fw-bold mb-0 text-capitalize me-1" style="letter-spacing: -0.025em;">
                            {{ $month->translatedFormat('F Y') }}
                        </h1>
                        <div class="d-inline-flex align-items-center gap-1">
                            <a class="btn btn-sm btn-soft px-2" href="{{ route('calendar.index', ['month' => $previousMonth]) }}" aria-label="Mes anterior">‹</a>
                            <a class="btn btn-sm btn-soft px-2" href="{{ route('calendar.index', ['month' => $nextMonth]) }}" aria-label="Mes siguiente">›</a>
                        </div>
                        <form method="GET" action="{{ route('calendar.index') }}" class="d-inline-flex align-items-center">
                            <label for="month" class="visually-hidden">Cambiar mes</label>
                            <input id="month" name="month" type="month" value="{{ $month->format('Y-m') }}" class="form-control form-control-sm" onchange="this.form.submit()">
                        </form>
                    </div>
                </div>

                <div class="col-12 col-lg-5">
                    <div class="row g-2">
                        <div class="col-4">
                            <div class="tg-stat-box h-100">
                                <div class="small text-secondary" style="font-size: 0.72rem;">Horas este mes</div>
                                <div class="h4 fw-bold mb-0 mt-1">
                                    {{ rtrim(rtrim(number_format($totalHours, 1, ',', '.'), '0'), ',') }}<span class="fs-6 fw-normal text-secondary">h</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="tg-stat-box h-100">
                                <div class="small text-secondary" style="font-size: 0.72rem;">Turnos</div>
                                <div class="h4 fw-bold mb-0 mt-1">{{ $totalShifts }}</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="tg-stat-box h-100" style="{{ $pendingSwaps->isNotEmpty() ? 'background: rgba(245, 166, 35, 0.12); border-color: rgba(245, 166, 35, 0.35);' : '' }}">
                                <div class="small text-secondary" style="font-size: 0.72rem;">Por devolver</div>
                                <div class="h4 fw-bold mb-0 mt-1" style="{{ $pendingSwaps->isNotEmpty() ? 'color: #B4690E;' : '' }}">{{ $pendingSwaps->count() }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Paleta rápida de turnos --}}
        <section class="tg-palette-bar mb-3">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                <span id="brushStatusBadge" class="tg-pill">
                    Toca un día para ver o editar su detalle
                </span>
                <span class="small text-secondary d-none d-md-inline">
                    O elige un color para pintar varios días seguidos en un toque.
                </span>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <button
                    type="button"
                    class="tg-brush-btn is-active"
                    data-brush-mode="detail"
                    style="--brush-color: #1F2A44; --brush-text: #FFFFFF;"
                >
                    <span>Detalle</span>
                </button>

                @foreach ($shiftTypes as $type)
                    <button
                        type="button"
                        class="tg-brush-btn"
                        data-brush-mode="paint"
                        data-brush-type="{{ $type->value }}"
                        data-brush-label="{{ $type->label() }}"
                        style="--brush-color: {{ $type->color() }}; --brush-text: {{ $type->textColor() }};"
                        title="{{ $type->label() }} ({{ $type->defaultHours() }}h)"
                    >
                        <span class="tg-shift-swatch" style="background-color: {{ $type->color() }};"></span>
                        <span>{{ $type->label() }}</span>
                        <span class="tg-brush-count">{{ $countsByType[$type->value] ?? 0 }}</span>
                    </button>
                @endforeach

                <button
                    type="button"
                    class="tg-brush-btn"
                    data-brush-mode="erase"
                    style="--brush-color: #DC2626; --brush-text: #FFFFFF;"
                >
                    <span>Quitar</span>
                </button>
            </div>
        </section>

        {{-- Cuadrícula mensual --}}
        <section class="tg-calendar-shell mb-4">
            <div class="tg-calendar-weekdays mb-2">
                @foreach (['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'] as $idx => $weekday)
                    <div class="tg-weekday-cell {{ $idx >= 5 ? 'is-weekend' : '' }}">{{ $weekday }}</div>
                @endforeach
            </div>

            <div class="tg-calendar-grid">
                @foreach ($days as $day)
                    @php
                        /** @var \App\Models\Shift|null $shift */
                        $shift = $day['shift'];
                        $payload = [
                            'date' => $day['dateString'],
                            'dateLabel' => $day['date']->locale('es')->translatedFormat('l j \d\e F Y'),
                            'id' => $shift?->id,
                            'shift_type' => $shift?->shift_type?->value ?? 'manana',
                            'is_swap' => (bool) ($shift?->is_swap ?? false),
                            'swap_partner_name' => $shift?->swap_partner_name ?? '',
                            'swap_original_date' => $shift?->swap_original_date?->toDateString() ?? '',
                            'swap_return_date' => $shift?->swap_return_date?->toDateString() ?? '',
                            'swap_direction' => $shift?->swap_direction ?? 'owed_to_me',
                            'swap_settled' => (bool) ($shift?->swap_settled ?? false),
                            'notes' => $shift?->notes ?? '',
                        ];

                        $cellStyle = $shift && $day['inMonth']
                            ? "--shift-accent: {$shift->shift_type->color()}; --shift-soft-bg: {$shift->shift_type->softBackground()}; --shift-soft-border: {$shift->shift_type->softBorder()};"
                            : '';
                    @endphp

                    <button
                        type="button"
                        class="tg-day-card {{ $day['inMonth'] ? '' : 'is-other-month' }} {{ $day['date']->isToday() ? 'is-today' : '' }} {{ (! $shift && $day['inMonth'] && $day['isWeekend']) ? 'is-weekend-empty' : '' }}"
                        style="{{ $cellStyle }}"
                        data-day-cell="{{ $day['dateString'] }}"
                        data-shift-payload='@json($payload)'
                        onclick="window.handleDayClick(this)"
                    >
                        <div class="d-flex align-items-center justify-content-between w-100 mb-1">
                            <span class="tg-day-number">{{ $day['date']->day }}</span>
                            <div class="d-inline-flex align-items-center gap-1">
                                @if ($shift && $shift->notes)
                                    <span class="d-none d-md-inline-block rounded-circle" style="width: 7px; height: 7px; background: {{ $shift->shift_type->color() }};" title="Tiene nota"></span>
                                @endif
                                @if ($shift && $shift->is_swap)
                                    <span class="badge rounded-pill px-1" style="background: #1F2A44; color: #FFFFFF; font-size: 0.62rem;" title="Turno cambiado">⇄</span>
                                @elseif ($day['date']->isToday())
                                    <span class="d-none d-sm-inline badge rounded-pill" style="background: rgba(47, 128, 237, 0.14); color: #2F80ED; font-size: 0.62rem;">Hoy</span>
                                @endif
                            </div>
                        </div>

                        @if ($shift)
                            <div class="w-100 d-flex flex-column gap-1">
                                <span
                                    class="tg-shift-badge"
                                    style="background-color: {{ $shift->shift_type->color() }}; color: {{ $shift->shift_type->textColor() }};"
                                >
                                    <span class="d-md-none">{{ $shift->shift_type->shortCode() }}</span>
                                    <span class="d-none d-md-inline text-truncate">{{ $shift->shift_type->label() }}</span>
                                    @if ($shift->hours > 0)
                                        <span class="d-none d-md-inline tg-shift-hours-chip {{ $shift->shift_type->textColor() === '#1F2A44' ? 'is-dark-text' : '' }}">
                                            {{ rtrim(rtrim((string) $shift->hours, '0'), '.') }}h
                                        </span>
                                    @endif
                                </span>

                                @if ($shift->is_swap && $shift->swap_partner_name)
                                    <span class="tg-swap-tag d-none d-md-inline-flex text-truncate">
                                        <span>⇄</span>
                                        <span class="text-truncate">{{ $shift->swap_partner_name }}</span>
                                    </span>
                                @endif
                            </div>
                        @else
                            <span class="tg-empty-hint d-none d-md-inline">+ Añadir</span>
                        @endif
                    </button>
                @endforeach
            </div>

            {{-- Resumen discreto del mes --}}
            <div class="border-top mt-3 pt-3 d-flex flex-wrap align-items-center justify-content-between gap-2 small">
                <div class="d-flex flex-wrap gap-2">
                    @foreach ($shiftTypes as $type)
                        @if (($countsByType[$type->value] ?? 0) > 0)
                            <span class="d-inline-flex align-items-center gap-1 px-2 py-1 rounded-pill" style="background: {{ $type->softBackground() }};">
                                <span class="tg-shift-swatch" style="background-color: {{ $type->color() }};"></span>
                                <span class="fw-semibold">{{ $type->label() }}</span>
                                <span class="text-secondary">×{{ $countsByType[$type->value] }}</span>
                                @if (($hoursByType[$type->value] ?? 0) > 0)
                                    <span class="text-secondary">· {{ rtrim(rtrim((string) $hoursByType[$type->value], '0'), '.') }}h</span>
                                @endif
                            </span>
                        @endif
                    @endforeach
                </div>
                <div class="text-secondary">
                    M/T 7h · Noche 10h · Dobles sumados
                </div>
            </div>
        </section>

        {{-- Cambios pendientes sin fecha de devolución --}}
        @if ($pendingSwaps->isNotEmpty())
            <section class="card mb-4 overflow-hidden">
                <div class="card-header py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div>
                        <h2 class="h6 fw-bold mb-0">Cambios pendientes de devolver</h2>
                        <p class="small text-secondary mb-0">Turnos cambiados que todavía no tienen fecha de vuelta.</p>
                    </div>
                    <span class="tg-pill tg-pill-warning">{{ $pendingSwaps->count() }} pendiente(s)</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">Día</th>
                                <th>Turno</th>
                                <th>Con quién</th>
                                <th>Estado</th>
                                <th class="text-end pe-4"></th>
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
                                    <td>{{ $swap->swap_partner_name ?: 'Sin indicar' }}</td>
                                    <td>
                                        @if ($swap->swap_direction === 'i_owe')
                                            <span class="tg-pill tg-pill-danger">Debo devolverlo</span>
                                        @else
                                            <span class="tg-pill tg-pill-success">Me lo deben</span>
                                        @endif
                                    </td>
                                    <td class="text-end pe-4">
                                        @php
                                            $swapPayload = [
                                                'date' => $swap->date->toDateString(),
                                                'dateLabel' => $swap->date->locale('es')->translatedFormat('l j \d\e F Y'),
                                                'id' => $swap->id,
                                                'shift_type' => $swap->shift_type->value,
                                                'is_swap' => true,
                                                'swap_partner_name' => $swap->swap_partner_name ?? '',
                                                'swap_original_date' => $swap->swap_original_date?->toDateString() ?? '',
                                                'swap_return_date' => $swap->swap_return_date?->toDateString() ?? '',
                                                'swap_direction' => $swap->swap_direction ?? 'owed_to_me',
                                                'swap_settled' => (bool) $swap->swap_settled,
                                                'notes' => $swap->notes ?? '',
                                            ];
                                        @endphp
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-soft"
                                            data-shift-payload='@json($swapPayload)'
                                            onclick="window.openShiftModal(this)"
                                        >
                                            Editar o saldar
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>

    {{-- Modal minimalista para editar turno --}}
    <div class="modal fade" id="shiftModal" tabindex="-1" aria-labelledby="shiftModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <form method="POST" action="{{ route('calendar.shifts.upsert') }}" id="shiftForm">
                    @csrf
                    <input type="hidden" name="date" id="shift_date">

                    <div class="modal-header border-bottom px-4 pt-4 pb-3">
                        <div>
                            <h2 class="modal-title h5 fw-bold mb-0" id="shiftModalTitle">¿Qué turno tienes?</h2>
                            <div class="small text-secondary text-capitalize" id="shiftModalDateLabel"></div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>

                    <div class="modal-body px-4 py-3">
                        <div class="mb-3">
                            <div class="row g-2">
                                @foreach ($shiftTypes as $type)
                                    <div class="col-6">
                                        <input
                                            type="radio"
                                            class="btn-check"
                                            name="shift_type"
                                            id="shift_type_{{ $type->value }}"
                                            value="{{ $type->value }}"
                                            autocomplete="off"
                                        >
                                        <label
                                            class="tg-modal-shift-option"
                                            for="shift_type_{{ $type->value }}"
                                            style="--opt-color: {{ $type->color() }}; --opt-text: {{ $type->textColor() }}; --opt-soft-bg: {{ $type->softBackground() }};"
                                        >
                                            <span class="d-inline-flex align-items-center gap-2 text-truncate">
                                                <span class="tg-shift-swatch" style="background-color: {{ $type->color() }};"></span>
                                                <span class="text-truncate">{{ $type->label() }}</span>
                                            </span>
                                            <span class="tg-opt-hours">{{ $type->defaultHours() > 0 ? $type->defaultHours().'h' : '0h' }}</span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="form-check form-switch mb-3 pt-1">
                            <input class="form-check-input" type="checkbox" role="switch" id="is_swap" name="is_swap" value="1">
                            <label class="form-check-label small fw-medium" for="is_swap">
                                Es un cambio de turno con un compañero
                            </label>
                        </div>

                        <div id="swapFieldsBox" class="p-3 rounded-3 mb-3 d-none" style="background: #F7F8FB; border: 1px solid rgba(31, 42, 68, 0.08);">
                            <div class="mb-2">
                                <label for="swap_partner_name" class="form-label small fw-semibold">¿Con quién lo cambiaste?</label>
                                <input type="text" class="form-control form-control-sm" id="swap_partner_name" name="swap_partner_name" placeholder="Nombre del compañero/a">
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-6">
                                    <label for="swap_original_date" class="form-label small fw-semibold">Día cambiado</label>
                                    <input type="date" class="form-control form-control-sm" id="swap_original_date" name="swap_original_date">
                                </div>
                                <div class="col-6">
                                    <label for="swap_return_date" class="form-label small fw-semibold">Día de devolución</label>
                                    <input type="date" class="form-control form-control-sm" id="swap_return_date" name="swap_return_date">
                                </div>
                            </div>
                            <div>
                                <label for="swap_direction" class="form-label small fw-semibold">Si aún no hay fecha de vuelta</label>
                                <select class="form-select form-select-sm" id="swap_direction" name="swap_direction">
                                    <option value="owed_to_me">Me deben este turno</option>
                                    <option value="i_owe">Debo devolver este turno</option>
                                    <option value="settled">Ya está saldado</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-0">
                            <label for="notes" class="form-label small fw-semibold">Nota personal</label>
                            <textarea id="notes" name="notes" rows="2" class="form-control form-control-sm" placeholder="Algo que quieras recordar de este día..."></textarea>
                        </div>
                    </div>

                    <div class="modal-footer border-top justify-content-between px-4 py-3">
                        <div>
                            <button type="button" id="deleteShiftTrigger" class="btn btn-sm btn-outline-danger d-none">
                                Quitar día
                            </button>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-sm btn-soft" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-sm btn-dark px-4">Guardar</button>
                        </div>
                    </div>
                </form>

                <form method="POST" id="deleteShiftForm" class="d-none">
                    @csrf
                    @method('DELETE')
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const modalEl = document.getElementById('shiftModal');
            const isSwapCheckbox = document.getElementById('is_swap');
            const swapFieldsBox = document.getElementById('swapFieldsBox');
            const deleteBtn = document.getElementById('deleteShiftTrigger');
            const deleteForm = document.getElementById('deleteShiftForm');
            const brushStatusBadge = document.getElementById('brushStatusBadge');
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            let activeBrushMode = sessionStorage.getItem('tg_brush_mode') || 'detail';
            let activeBrushType = sessionStorage.getItem('tg_brush_type') || null;

            const applyBrushUi = (btn) => {
                document.querySelectorAll('.tg-brush-btn').forEach((b) => b.classList.remove('is-active'));
                btn.classList.add('is-active');
                activeBrushMode = btn.dataset.brushMode || 'detail';
                activeBrushType = btn.dataset.brushType || null;

                sessionStorage.setItem('tg_brush_mode', activeBrushMode);
                if (activeBrushType) {
                    sessionStorage.setItem('tg_brush_type', activeBrushType);
                } else {
                    sessionStorage.removeItem('tg_brush_type');
                }

                if (activeBrushMode === 'paint') {
                    brushStatusBadge.textContent = `Pintando ${btn.dataset.brushLabel} · pulsa los días que quieras`;
                    brushStatusBadge.className = 'tg-pill tg-pill-primary';
                } else if (activeBrushMode === 'erase') {
                    brushStatusBadge.textContent = 'Modo quitar · pulsa cualquier día con turno';
                    brushStatusBadge.className = 'tg-pill tg-pill-danger';
                } else {
                    brushStatusBadge.textContent = 'Toca un día para ver o editar su detalle';
                    brushStatusBadge.className = 'tg-pill';
                }
            };

            document.querySelectorAll('.tg-brush-btn').forEach((btn) => {
                btn.addEventListener('click', () => applyBrushUi(btn));
            });

            const initialBrushBtn = activeBrushMode === 'paint' && activeBrushType
                ? document.querySelector(`.tg-brush-btn[data-brush-type="${activeBrushType}"]`)
                : document.querySelector(`.tg-brush-btn[data-brush-mode="${activeBrushMode}"]`);
            if (initialBrushBtn) {
                applyBrushUi(initialBrushBtn);
            }

            const syncSwapVisibility = () => {
                const selectedType = document.querySelector('input[name="shift_type"]:checked')?.value;
                if (selectedType === 'libre_cambio') {
                    isSwapCheckbox.checked = true;
                }
                swapFieldsBox.classList.toggle('d-none', !isSwapCheckbox.checked);
            };

            isSwapCheckbox.addEventListener('change', syncSwapVisibility);
            document.querySelectorAll('input[name="shift_type"]').forEach((radio) => {
                radio.addEventListener('change', syncSwapVisibility);
            });

            deleteBtn.addEventListener('click', () => {
                if (deleteForm.action) {
                    deleteForm.submit();
                }
            });

            window.handleDayClick = async function (button) {
                const data = JSON.parse(button.dataset.shiftPayload || '{}');

                if (activeBrushMode === 'paint' && activeBrushType) {
                    button.classList.add('is-saving');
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
                                date: data.date,
                                shift_type: activeBrushType,
                                is_swap: activeBrushType === 'libre_cambio',
                            }),
                        });
                        if (res.ok) {
                            window.location.reload();
                            return;
                        }
                    } finally {
                        button.classList.remove('is-saving');
                    }
                }

                if (activeBrushMode === 'erase') {
                    if (!data.id) return;
                    button.classList.add('is-saving');
                    try {
                        const res = await fetch("{{ url('/calendario/turnos') }}/" + data.id, {
                            method: 'DELETE',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                        });
                        if (res.ok) {
                            window.location.reload();
                            return;
                        }
                    } finally {
                        button.classList.remove('is-saving');
                    }
                }

                window.openShiftModal(button);
            };

            window.openShiftModal = function (button) {
                const data = JSON.parse(button.dataset.shiftPayload || '{}');

                document.getElementById('shift_date').value = data.date || '';
                document.getElementById('shiftModalDateLabel').textContent = data.dateLabel || '';
                document.getElementById('shiftModalTitle').textContent = data.id ? 'Editar este día' : '¿Qué turno tienes?';

                const radio = document.getElementById('shift_type_' + (data.shift_type || 'manana'));
                if (radio) radio.checked = true;

                isSwapCheckbox.checked = Boolean(data.is_swap);
                document.getElementById('swap_partner_name').value = data.swap_partner_name || '';
                document.getElementById('swap_original_date').value = data.swap_original_date || '';
                document.getElementById('swap_return_date').value = data.swap_return_date || '';
                document.getElementById('swap_direction').value = data.swap_direction || 'owed_to_me';
                document.getElementById('notes').value = data.notes || '';

                if (data.id) {
                    deleteForm.action = "{{ url('/calendario/turnos') }}/" + data.id;
                    deleteBtn.classList.remove('d-none');
                } else {
                    deleteForm.action = '';
                    deleteBtn.classList.add('d-none');
                }

                syncSwapVisibility();
                window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
            };
        });
    </script>
</x-app-layout>
