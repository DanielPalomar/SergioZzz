<x-app-layout>
    <x-slot name="header">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h1 class="h4 fw-bold mb-1 text-capitalize">{{ $month->translatedFormat('F Y') }}</h1>
                <p class="small text-secondary mb-0">
                    Calendario personal de <strong>{{ Auth::user()->name }}</strong> · Pulsa cualquier día para asignar o editar tu turno.
                </p>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('calendar.index', ['month' => $previousMonth]) }}">← Anterior</a>
                <form method="GET" action="{{ route('calendar.index') }}" class="d-flex gap-2">
                    <label for="month" class="visually-hidden">Mes</label>
                    <input id="month" name="month" type="month" value="{{ $month->format('Y-m') }}" class="form-control form-control-sm">
                    <button class="btn btn-dark btn-sm" type="submit">Ir</button>
                </form>
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('calendar.index', ['month' => $nextMonth]) }}">Siguiente →</a>
            </div>
        </div>
    </x-slot>

    <div class="container">
        {{-- Resumen mensual rápido --}}
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-4">
                <div class="card shadow-sm h-100">
                    <div class="card-body py-3">
                        <div class="small text-secondary text-uppercase fw-semibold">Horas del mes</div>
                        <div class="h3 fw-bold mb-0 mt-1">{{ rtrim(rtrim(number_format($totalHours, 1, ',', '.'), '0'), ',') }} h</div>
                        <div class="small text-secondary">M/T: 7h · N: 10h · Dobles sumados</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-4">
                <div class="card shadow-sm h-100">
                    <div class="card-body py-3">
                        <div class="small text-secondary text-uppercase fw-semibold">Turnos registrados</div>
                        <div class="h3 fw-bold mb-0 mt-1">{{ $totalShifts }}</div>
                        <div class="small text-secondary">En {{ $month->translatedFormat('F') }}</div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="card shadow-sm h-100">
                    <div class="card-body py-3">
                        <div class="small text-secondary text-uppercase fw-semibold">Cambios sin fecha de devolución</div>
                        <div class="h3 fw-bold mb-0 mt-1 {{ $pendingSwaps->isNotEmpty() ? 'text-warning' : '' }}">{{ $pendingSwaps->count() }}</div>
                        <div class="small text-secondary">
                            {{ $pendingSwaps->isEmpty() ? 'Sin devoluciones pendientes' : 'Revisa el detalle debajo del calendario' }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Leyenda corporativa de turnos --}}
        <div class="card shadow-sm mb-3">
            <div class="card-body py-2 px-3 d-flex flex-wrap align-items-center gap-3 small">
                @foreach ($shiftTypes as $type)
                    <div class="d-inline-flex align-items-center gap-1">
                        <span class="tg-shift-swatch" style="background-color: {{ $type->color() }};"></span>
                        <span class="fw-medium">{{ $type->label() }}</span>
                        <span class="text-secondary">({{ $countsByType[$type->value] ?? 0 }})</span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Cuadrícula mensual responsiva (móvil, tablet y escritorio) --}}
        <div class="card shadow-sm mb-4">
            <div class="card-body p-2 p-md-3">
                <div class="tg-calendar-weekdays mb-2">
                    @foreach (['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'] as $weekday)
                        <div class="text-center small fw-semibold text-secondary text-uppercase py-1">{{ $weekday }}</div>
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
                        @endphp

                        <button
                            type="button"
                            class="tg-day-card {{ $day['inMonth'] ? '' : 'is-other-month' }} {{ $day['date']->isToday() ? 'is-today' : '' }}"
                            data-shift-payload='@json($payload)'
                            onclick="window.openShiftModal(this)"
                        >
                            <div class="d-flex align-items-center justify-content-between w-100 mb-1">
                                <span class="fw-bold small">{{ $day['date']->day }}</span>
                                @if ($day['date']->isToday())
                                    <span class="badge bg-primary" style="font-size: 0.62rem;">Hoy</span>
                                @elseif ($shift && $shift->is_swap)
                                    <span class="badge bg-light text-dark border" style="font-size: 0.6rem;" title="Turno cambiado">⇄</span>
                                @endif
                            </div>

                            @if ($shift)
                                <div class="w-100">
                                    <span
                                        class="tg-shift-pill"
                                        style="background-color: {{ $shift->shift_type->color() }}; color: {{ $shift->shift_type->textColor() }};"
                                    >
                                        <span class="d-md-none">{{ $shift->shift_type->shortCode() }}</span>
                                        <span class="d-none d-md-inline text-truncate">{{ $shift->shift_type->label() }}</span>
                                        @if ($shift->hours > 0)
                                            <span class="d-none d-md-inline opacity-75">{{ rtrim(rtrim((string) $shift->hours, '0'), '.') }}h</span>
                                        @endif
                                    </span>
                                    @if ($shift->is_swap && $shift->swap_partner_name)
                                        <div class="d-none d-md-block text-truncate text-secondary mt-1" style="font-size: 0.68rem;">
                                            Con {{ $shift->swap_partner_name }}
                                        </div>
                                    @endif
                                </div>
                            @else
                                <span class="small text-muted opacity-50 d-none d-md-inline" style="font-size: 0.72rem;">+ Añadir</span>
                            @endif
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Cambios pendientes sin fecha de devolución --}}
        @if ($pendingSwaps->isNotEmpty())
            <section class="card shadow-sm mb-4 border-start border-4 border-warning">
                <div class="card-header bg-white py-3">
                    <h2 class="h6 fw-bold mb-0">Cambios pendientes sin fecha de devolución</h2>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Fecha del turno</th>
                                <th>Tipo</th>
                                <th>Compañero/a</th>
                                <th>Estado</th>
                                <th>Fecha original</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pendingSwaps as $swap)
                                <tr>
                                    <td class="ps-3 fw-semibold">{{ $swap->date->format('d/m/Y') }}</td>
                                    <td>
                                        <span class="badge" style="background-color: {{ $swap->shift_type->color() }}; color: {{ $swap->shift_type->textColor() }};">
                                            {{ $swap->shift_type->label() }}
                                        </span>
                                    </td>
                                    <td>{{ $swap->swap_partner_name ?: 'Sin especificar' }}</td>
                                    <td>
                                        @if ($swap->swap_direction === 'i_owe')
                                            <span class="badge text-bg-danger">Debo devolver este turno</span>
                                        @else
                                            <span class="badge text-bg-warning">Me deben este turno</span>
                                        @endif
                                    </td>
                                    <td class="text-secondary small">{{ $swap->swap_original_date?->format('d/m/Y') ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>

    {{-- Modal para crear / editar / eliminar turno del día --}}
    <div class="modal fade" id="shiftModal" tabindex="-1" aria-labelledby="shiftModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content shadow">
                <form method="POST" action="{{ route('calendar.shifts.upsert') }}" id="shiftForm">
                    @csrf
                    <input type="hidden" name="date" id="shift_date">

                    <div class="modal-header">
                        <div>
                            <h2 class="modal-title h5 fw-bold mb-0" id="shiftModalTitle">Asignar turno</h2>
                            <div class="small text-secondary text-capitalize" id="shiftModalDateLabel"></div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>

                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Tipo de turno</label>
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
                                            class="btn btn-outline-secondary w-100 text-start d-flex align-items-center justify-content-between py-2 px-2 small"
                                            for="shift_type_{{ $type->value }}"
                                        >
                                            <span class="d-inline-flex align-items-center gap-2 text-truncate">
                                                <span class="tg-shift-swatch" style="background-color: {{ $type->color() }};"></span>
                                                <span class="text-truncate">{{ $type->label() }}</span>
                                            </span>
                                            <span class="text-secondary ms-1">{{ $type->defaultHours() > 0 ? $type->defaultHours().'h' : '0h' }}</span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" role="switch" id="is_swap" name="is_swap" value="1">
                            <label class="form-check-label small fw-semibold" for="is_swap">
                                Marcar como cambio de turno (libre por cambio o turno cubierto)
                            </label>
                        </div>

                        <div id="swapFieldsBox" class="p-3 rounded bg-light border mb-3 d-none">
                            <div class="mb-2">
                                <label for="swap_partner_name" class="form-label small fw-semibold">¿Con quién se cambia?</label>
                                <input type="text" class="form-control form-control-sm" id="swap_partner_name" name="swap_partner_name" placeholder="Nombre del compañero/a">
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-6">
                                    <label for="swap_original_date" class="form-label small fw-semibold">Día cambiado</label>
                                    <input type="date" class="form-control form-control-sm" id="swap_original_date" name="swap_original_date">
                                </div>
                                <div class="col-6">
                                    <label for="swap_return_date" class="form-label small fw-semibold">Fecha devolución (opcional)</label>
                                    <input type="date" class="form-control form-control-sm" id="swap_return_date" name="swap_return_date">
                                </div>
                            </div>
                            <div>
                                <label for="swap_direction" class="form-label small fw-semibold">Si no hay fecha de devolución</label>
                                <select class="form-select form-select-sm" id="swap_direction" name="swap_direction">
                                    <option value="owed_to_me">Me deben este turno</option>
                                    <option value="i_owe">Debo devolver este turno</option>
                                    <option value="settled">Ya devuelto / saldado</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-0">
                            <label for="notes" class="form-label small fw-semibold">Notas (opcional)</label>
                            <textarea id="notes" name="notes" rows="2" class="form-control form-control-sm" placeholder="Observaciones del turno..."></textarea>
                        </div>
                    </div>

                    <div class="modal-footer justify-content-between">
                        <div>
                            <button type="button" id="deleteShiftTrigger" class="btn btn-sm btn-outline-danger d-none">
                                Quitar turno
                            </button>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-sm btn-dark px-3 fw-semibold">Guardar turno</button>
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

            window.openShiftModal = function (button) {
                const data = JSON.parse(button.dataset.shiftPayload || '{}');

                document.getElementById('shift_date').value = data.date || '';
                document.getElementById('shiftModalDateLabel').textContent = data.dateLabel || '';
                document.getElementById('shiftModalTitle').textContent = data.id ? 'Editar turno' : 'Asignar turno';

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
