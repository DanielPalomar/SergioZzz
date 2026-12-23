<x-app-layout>
    <x-slot name="header">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h1 class="h4 fw-bold mb-0">Mis informes</h1>
                <p class="small text-secondary mb-0">Resumen claro de tus horas, turnos y cambios, listo para descargar en PDF o Excel.</p>
            </div>

            <div class="d-inline-flex flex-wrap p-1 rounded-pill tg-subbox gap-1">
                <a
                    href="{{ route('reports.index', ['tab' => 'mensual', 'month' => $monthParam, 'year' => $yearParam]) }}"
                    class="btn btn-sm btn-pill px-3 {{ $tab === 'mensual' ? 'btn-dark' : 'btn-link text-secondary text-decoration-none' }}"
                >
                    Mensual
                </a>
                <a
                    href="{{ route('reports.index', ['tab' => 'anual', 'year' => $yearParam]) }}"
                    class="btn btn-sm btn-pill px-3 {{ $tab === 'anual' ? 'btn-dark' : 'btn-link text-secondary text-decoration-none' }}"
                >
                    Anual
                </a>
                <a
                    href="{{ route('reports.index', ['tab' => 'cambios', 'year' => $yearParam, 'swap_status' => 'all']) }}"
                    class="btn btn-sm btn-pill px-3 {{ $tab === 'cambios' && ! in_array($swapStatusParam, ['owed_to_me', 'i_owe'], true) ? 'btn-dark' : 'btn-link text-secondary text-decoration-none' }}"
                >
                    Cambios
                </a>
                <a
                    href="{{ route('reports.index', ['tab' => 'cambios', 'year' => $yearParam, 'swap_status' => 'owed_to_me']) }}"
                    class="btn btn-sm btn-pill px-3 {{ $tab === 'cambios' && $swapStatusParam === 'owed_to_me' ? 'btn-dark' : 'btn-link text-secondary text-decoration-none' }}"
                >
                    Quién me debe
                    @if ($swaps['owedToMeCount'] > 0)
                        <span class="badge rounded-pill ms-1" style="background: #2E9E5B; color: #FFFFFF;">{{ $swaps['owedToMeCount'] }}</span>
                    @endif
                </a>
                <a
                    href="{{ route('reports.index', ['tab' => 'cambios', 'year' => $yearParam, 'swap_status' => 'i_owe']) }}"
                    class="btn btn-sm btn-pill px-3 {{ $tab === 'cambios' && $swapStatusParam === 'i_owe' ? 'btn-dark' : 'btn-link text-secondary text-decoration-none' }}"
                >
                    A quién le debo
                    @if ($swaps['iOweCount'] > 0)
                        <span class="badge rounded-pill ms-1" style="background: #E07A5F; color: #FFFFFF;">{{ $swaps['iOweCount'] }}</span>
                    @endif
                </a>
            </div>
        </div>
    </x-slot>

    <div class="container">
        {{-- ======================= PESTAÑA 1: INFORME MENSUAL ======================= --}}
        @if ($tab === 'mensual')
            <section class="card mb-4">
                <div class="card-body p-3 p-md-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <form method="GET" action="{{ route('reports.index') }}" class="d-flex flex-wrap align-items-center gap-2">
                        <input type="hidden" name="tab" value="mensual">
                        <label for="report_month" class="small fw-semibold text-secondary">Mes:</label>
                        <input id="report_month" name="month" type="month" value="{{ $monthParam }}" class="form-control form-control-sm" style="width: auto;" onchange="this.form.submit()">
                    </form>

                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('reports.monthly.pdf', ['month' => $monthParam]) }}" data-no-loading class="btn btn-sm btn-dark px-3">
                            Descargar PDF
                        </a>
                        <a href="{{ route('reports.monthly.excel', ['month' => $monthParam]) }}" data-no-loading class="btn btn-sm btn-soft px-3">
                            Descargar Excel
                        </a>
                    </div>
                </div>
            </section>

            <div class="row g-3 mb-4">
                <div class="col-6 col-md-3">
                    <div class="card h-100">
                        <div class="card-body py-3">
                            <div class="small text-secondary">Horas totales</div>
                            <div class="h3 fw-bold mb-0 mt-1">{{ rtrim(rtrim(number_format($monthly['totalHours'], 1, ',', '.'), '0'), ',') }} h</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card h-100">
                        <div class="card-body py-3">
                            <div class="small text-secondary">Turnos registrados</div>
                            <div class="h3 fw-bold mb-0 mt-1">{{ $monthly['totalShifts'] }}</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card h-100">
                        <div class="card-body py-3">
                            <div class="small text-secondary">Días trabajados</div>
                            <div class="h3 fw-bold mb-0 mt-1">{{ $monthly['workingDays'] }}</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card h-100">
                        <div class="card-body py-3">
                            <div class="small text-secondary">Turnos dobles / cambios</div>
                            <div class="h3 fw-bold mb-0 mt-1">{{ $monthly['doubleShiftsCount'] }} <span class="fs-6 fw-normal text-secondary">/ {{ $monthly['swapsCount'] }}</span></div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Desglose por tipo de turno --}}
            <section class="card mb-4">
                <div class="card-header py-3 px-4">
                    <h2 class="h6 fw-bold mb-0 text-capitalize">Resumen de {{ $monthly['month']->translatedFormat('F Y') }}</h2>
                </div>
                <div class="card-body p-4">
                    <div class="row g-2">
                        @foreach ($monthly['byType'] as $item)
                            @php /** @var \App\Enums\ShiftType $type */ $type = $item['type']; @endphp
                            <div class="col-6 col-md-3">
                                <div class="p-3 rounded-3 h-100" style="background: {{ $item['count'] > 0 ? $type->softBackground() : 'var(--tg-surface-subtle)' }}; border: 1px solid {{ $item['count'] > 0 ? $type->softBorder() : 'var(--tg-border)' }};">
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <span class="tg-shift-swatch" style="background-color: {{ $type->color() }};"></span>
                                        <span class="small fw-semibold">{{ $type->label() }}</span>
                                    </div>
                                    <div class="d-flex align-items-baseline justify-content-between">
                                        <span class="h5 fw-bold mb-0">{{ $item['count'] }}</span>
                                        <span class="small text-secondary">{{ rtrim(rtrim(number_format($item['hours'], 1, ',', '.'), '0'), ',') }} h</span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- Detalle día a día --}}
            <section class="card mb-4 overflow-hidden">
                <div class="card-header py-3 px-4 d-flex align-items-center justify-content-between">
                    <h2 class="h6 fw-bold mb-0">Detalle día a día</h2>
                    <a href="{{ route('calendar.index', ['month' => $monthParam]) }}" class="btn btn-sm btn-soft">Abrir en calendario</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead>
                            <tr>
                                <th class="ps-4">Fecha</th>
                                <th>Turno</th>
                                <th>Horas</th>
                                <th>Cambio</th>
                                <th class="pe-4">Notas</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($monthly['shifts'] as $shift)
                                <tr>
                                    <td class="ps-4 fw-semibold text-capitalize">
                                        {{ $shift->date->format('d/m/Y') }}
                                        <span class="text-secondary fw-normal">· {{ $shift->date->locale('es')->translatedFormat('l') }}</span>
                                    </td>
                                    <td>
                                        <span class="badge px-2 py-1" style="background-color: {{ $shift->shift_type->color() }}; color: {{ $shift->shift_type->textColor() }};">
                                            {{ $shift->shift_type->label() }}
                                        </span>
                                    </td>
                                    <td class="fw-semibold">{{ rtrim(rtrim(number_format($shift->hours, 1, ',', '.'), '0'), ',') }} h</td>
                                    <td>
                                        @if ($shift->is_swap)
                                            <span class="tg-pill tg-pill-primary">⇄ {{ $shift->swap_partner_name ?: 'Sí' }}</span>
                                        @else
                                            <span class="text-secondary">—</span>
                                        @endif
                                    </td>
                                    <td class="pe-4 text-secondary">{{ $shift->notes ?: '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-secondary py-5">No tienes turnos anotados en este mes.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        {{-- ======================= PESTAÑA 2: INFORME ANUAL ======================= --}}
        @if ($tab === 'anual')
            <section class="card mb-4">
                <div class="card-body p-3 p-md-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <form method="GET" action="{{ route('reports.index') }}" class="d-flex align-items-center gap-2">
                        <input type="hidden" name="tab" value="anual">
                        <label for="report_year" class="small fw-semibold text-secondary">Año:</label>
                        <select id="report_year" name="year" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                            @foreach ($availableYears as $y)
                                <option value="{{ $y }}" @selected($yearParam === $y)>{{ $y }}</option>
                            @endforeach
                        </select>
                    </form>

                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('reports.annual.pdf', ['year' => $yearParam]) }}" data-no-loading class="btn btn-sm btn-dark px-3">
                            Descargar PDF
                        </a>
                        <a href="{{ route('reports.annual.excel', ['year' => $yearParam]) }}" data-no-loading class="btn btn-sm btn-soft px-3">
                            Descargar Excel
                        </a>
                    </div>
                </div>
            </section>

            <div class="row g-3 mb-4">
                <div class="col-6 col-md-3">
                    <div class="card h-100">
                        <div class="card-body py-3">
                            <div class="small text-secondary">Horas en {{ $annual['year'] }}</div>
                            <div class="h3 fw-bold mb-0 mt-1">{{ rtrim(rtrim(number_format($annual['totalHours'], 1, ',', '.'), '0'), ',') }} h</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card h-100">
                        <div class="card-body py-3">
                            <div class="small text-secondary">Turnos totales</div>
                            <div class="h3 fw-bold mb-0 mt-1">{{ $annual['totalShifts'] }}</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card h-100">
                        <div class="card-body py-3">
                            <div class="small text-secondary">Vacaciones</div>
                            <div class="h3 fw-bold mb-0 mt-1">{{ $annual['vacacionesCount'] }} <span class="fs-6 fw-normal text-secondary">días</span></div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card h-100">
                        <div class="card-body py-3">
                            <div class="small text-secondary">Turnos cambiados</div>
                            <div class="h3 fw-bold mb-0 mt-1">{{ $annual['swapsCount'] }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <section class="card mb-4 overflow-hidden">
                <div class="card-header py-3 px-4">
                    <h2 class="h6 fw-bold mb-0">Resumen mes a mes · {{ $annual['year'] }}</h2>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead>
                            <tr>
                                <th class="ps-4">Mes</th>
                                <th>Turnos</th>
                                <th style="min-width: 170px;">Horas</th>
                                <th class="text-center">M</th>
                                <th class="text-center">T</th>
                                <th class="text-center">N</th>
                                <th class="text-center">Dobles</th>
                                <th class="text-center">Cambio</th>
                                <th class="text-center">LD</th>
                                <th class="text-center pe-4">Vacac.</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($annual['months'] as $row)
                                @php $pct = round(($row['totalHours'] / $annual['maxMonthHours']) * 100); @endphp
                                <tr>
                                    <td class="ps-4 fw-semibold">
                                        <a href="{{ route('reports.index', ['tab' => 'mensual', 'month' => $row['monthKey']]) }}" class="text-decoration-none text-dark">
                                            {{ $row['label'] }}
                                        </a>
                                    </td>
                                    <td>{{ $row['totalShifts'] }}</td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="fw-semibold text-nowrap" style="min-width: 48px;">{{ rtrim(rtrim(number_format($row['totalHours'], 1, ',', '.'), '0'), ',') }} h</span>
                                            <div class="progress flex-grow-1" style="height: 6px; background: var(--tg-surface-subtle);">
                                                <div class="progress-bar" role="progressbar" style="width: {{ $pct }}%; background-color: #2F80ED;"></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-center">{{ $row['manana'] ?: '·' }}</td>
                                    <td class="text-center">{{ $row['tarde'] ?: '·' }}</td>
                                    <td class="text-center">{{ $row['noche'] ?: '·' }}</td>
                                    <td class="text-center">{{ $row['dobles'] ?: '·' }}</td>
                                    <td class="text-center">{{ $row['libreCambio'] ?: '·' }}</td>
                                    <td class="text-center">{{ $row['libreDisposicion'] ?: '·' }}</td>
                                    <td class="text-center pe-4">{{ $row['vacaciones'] ?: '·' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="table-light fw-bold">
                            <tr>
                                <td class="ps-4">Total {{ $annual['year'] }}</td>
                                <td>{{ $annual['totalShifts'] }}</td>
                                <td>{{ rtrim(rtrim(number_format($annual['totalHours'], 1, ',', '.'), '0'), ',') }} h</td>
                                <td class="text-center">{{ $annual['months']->sum('manana') }}</td>
                                <td class="text-center">{{ $annual['months']->sum('tarde') }}</td>
                                <td class="text-center">{{ $annual['months']->sum('noche') }}</td>
                                <td class="text-center">{{ $annual['months']->sum('dobles') }}</td>
                                <td class="text-center">{{ $annual['months']->sum('libreCambio') }}</td>
                                <td class="text-center">{{ $annual['months']->sum('libreDisposicion') }}</td>
                                <td class="text-center pe-4">{{ $annual['months']->sum('vacaciones') }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>
        @endif

        {{-- ======================= PESTAÑA 3: TURNOS CAMBIADOS ======================= --}}
        @if ($tab === 'cambios')
            <section class="card mb-4">
                <div class="card-body p-3 p-md-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <form method="GET" action="{{ route('reports.index') }}" class="d-flex flex-wrap align-items-center gap-2">
                        <input type="hidden" name="tab" value="cambios">
                        <label for="swap_year" class="small fw-semibold text-secondary">Año:</label>
                        <select id="swap_year" name="year" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                            @foreach ($availableYears as $y)
                                <option value="{{ $y }}" @selected($yearParam === $y)>{{ $y }}</option>
                            @endforeach
                        </select>

                        <select name="swap_status" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                            <option value="all" @selected($swapStatusParam === 'all')>Todos los cambios</option>
                            <option value="pending" @selected($swapStatusParam === 'pending')>Solo pendientes</option>
                            <option value="owed_to_me" @selected($swapStatusParam === 'owed_to_me')>Quién me debe turnos</option>
                            <option value="i_owe" @selected($swapStatusParam === 'i_owe')>A quién le debo turnos</option>
                            <option value="settled" @selected($swapStatusParam === 'settled')>Solo devueltos</option>
                        </select>
                    </form>

                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('reports.swaps.pdf', ['year' => $yearParam, 'swap_status' => $swapStatusParam]) }}" data-no-loading class="btn btn-sm btn-dark px-3">
                            Descargar PDF
                        </a>
                        <a href="{{ route('reports.swaps.excel', ['year' => $yearParam, 'swap_status' => $swapStatusParam]) }}" data-no-loading class="btn btn-sm btn-soft px-3">
                            Descargar Excel
                        </a>
                    </div>
                </div>
            </section>

            <div class="row g-3 mb-4">
                <div class="col-6 col-md-3">
                    <div class="card h-100">
                        <div class="card-body py-3">
                            <div class="small text-secondary">Total cambios</div>
                            <div class="h3 fw-bold mb-0 mt-1">{{ $swaps['totalCount'] }}</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card h-100">
                        <div class="card-body py-3">
                            <div class="small text-secondary">Me deben</div>
                            <div class="h3 fw-bold mb-0 mt-1" style="color: #2E9E5B;">{{ $swaps['owedToMeCount'] }}</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card h-100">
                        <div class="card-body py-3">
                            <div class="small text-secondary">Debo devolver</div>
                            <div class="h3 fw-bold mb-0 mt-1 text-danger">{{ $swaps['iOweCount'] }}</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card h-100">
                        <div class="card-body py-3">
                            <div class="small text-secondary">Ya devueltos</div>
                            <div class="h3 fw-bold mb-0 mt-1">{{ $swaps['settledCount'] }}</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Balance pendiente por compañero --}}
            @if ($swaps['partnerSummary']->isNotEmpty())
                <section class="card mb-4">
                    <div class="card-header py-3 px-4">
                        <h2 class="h6 fw-bold mb-0">Quién te debe / a quién le debes</h2>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-2">
                            @foreach ($swaps['partnerSummary'] as $partnerRow)
                                <div class="col-12 col-md-4">
                                    <div class="p-3 rounded-3 tg-subbox d-flex align-items-center justify-content-between gap-2">
                                        <div>
                                            <div class="fw-semibold">{{ $partnerRow['partner'] }}</div>
                                            <div class="small text-secondary">
                                                @if ($partnerRow['owed_to_me'] > 0)
                                                    Te debe <strong>{{ $partnerRow['owed_to_me'] }}</strong>
                                                @endif
                                                @if ($partnerRow['owed_to_me'] > 0 && $partnerRow['i_owe'] > 0)
                                                    ·
                                                @endif
                                                @if ($partnerRow['i_owe'] > 0)
                                                    Le debes <strong>{{ $partnerRow['i_owe'] }}</strong>
                                                @endif
                                            </div>
                                        </div>
                                        @if ($partnerRow['net'] > 0)
                                            <span class="tg-pill tg-pill-success">+{{ $partnerRow['net'] }} a favor</span>
                                        @elseif ($partnerRow['net'] < 0)
                                            <span class="tg-pill tg-pill-danger">{{ $partnerRow['net'] }} por devolver</span>
                                        @else
                                            <span class="tg-pill">En paz</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>
            @endif

            <div class="row g-3 mb-4">
                @foreach ([
                    ['title' => 'Turnos que te deben', 'items' => $swaps['owedToMe'], 'empty' => 'No tienes turnos pendientes a tu favor.'],
                    ['title' => 'Turnos que debes', 'items' => $swaps['iOwe'], 'empty' => 'No tienes turnos pendientes que devolver.'],
                ] as $debtList)
                    <div class="col-12 col-lg-6">
                        <section class="card h-100">
                            <div class="card-header py-3 px-4">
                                <h2 class="h6 fw-bold mb-0">{{ $debtList['title'] }} <span class="text-secondary">({{ $debtList['items']->count() }})</span></h2>
                            </div>
                            <div class="list-group list-group-flush">
                                @forelse ($debtList['items'] as $swap)
                                    <div class="list-group-item px-4 py-3">
                                        <div class="d-flex flex-wrap justify-content-between gap-2">
                                            <strong>{{ $swap->swap_partner_name ?: 'Sin indicar' }}</strong>
                                            <span>{{ $swap->swapOriginalShift?->shift_type->label() ?? 'Turno sin asignar' }}</span>
                                        </div>
                                        <div class="small text-secondary mt-1">
                                            Día cambiado: {{ $swap->swap_original_date?->format('d/m/Y') ?? 'Sin fecha' }}
                                            · Devolución: {{ $swap->swap_return_date?->format('d/m/Y') ?? 'Pendiente de fecha' }}
                                        </div>
                                    </div>
                                @empty
                                    <div class="list-group-item px-4 py-3 small text-secondary">{{ $debtList['empty'] }}</div>
                                @endforelse
                            </div>
                        </section>
                    </div>
                @endforeach
            </div>

            <section class="card mb-4 overflow-hidden">
                <div class="card-header py-3 px-4">
                    <h2 class="h6 fw-bold mb-0">Historial de turnos cambiados ({{ $yearParam }})</h2>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead>
                            <tr>
                                <th class="ps-4">Cuándo</th>
                                <th>Turno</th>
                                <th>Con quién</th>
                                <th>Día cambiado</th>
                                <th>Turno del cambio</th>
                                <th>Cuándo se devolvió</th>
                                <th>Turno de devolución</th>
                                <th>Estado</th>
                                <th class="pe-4">Notas</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($swaps['swaps'] as $swap)
                                <tr>
                                    <td class="ps-4 fw-semibold">{{ $swap->date->format('d/m/Y') }}</td>
                                    <td>
                                        <span class="badge px-2 py-1" style="background-color: {{ $swap->shift_type->color() }}; color: {{ $swap->shift_type->textColor() }};">
                                            {{ $swap->shift_type->label() }}
                                        </span>
                                    </td>
                                    <td class="fw-medium">{{ $swap->swap_partner_name ?: 'Sin indicar' }}</td>
                                    <td class="text-secondary">{{ $swap->swap_original_date?->format('d/m/Y') ?? '—' }}</td>
                                    <td>{{ $swap->swapOriginalShift?->shift_type->label() ?? '—' }}</td>
                                    <td>
                                        @if ($swap->swap_return_date)
                                            <span class="fw-semibold">{{ $swap->swap_return_date->format('d/m/Y') }}</span>
                                        @elseif ($swap->swap_settled)
                                            <span class="text-secondary">Saldado</span>
                                        @else
                                            <span class="text-warning fw-semibold">Sin fecha</span>
                                        @endif
                                    </td>
                                    <td>{{ $swap->swapReturnShift?->shift_type->label() ?? '—' }}</td>
                                    <td>
                                        @if ($swap->swap_settled || $swap->swap_return_date !== null || $swap->swap_direction === 'settled')
                                            <span class="tg-pill tg-pill-success">Devuelto</span>
                                        @elseif ($swap->swap_direction === 'i_owe')
                                            <span class="tg-pill tg-pill-danger">Debo devolverlo</span>
                                        @else
                                            <span class="tg-pill tg-pill-warning">Me lo deben</span>
                                        @endif
                                    </td>
                                    <td class="pe-4 text-secondary">{{ $swap->notes ?: '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="9" class="text-center text-secondary py-5">No hay cambios de turno con estos filtros.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
</x-app-layout>
