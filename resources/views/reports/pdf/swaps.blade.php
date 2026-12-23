@php
    $reportTitle = match ($report['status'] ?? 'all') {
        'owed_to_me' => 'Informe: Quién me debe turnos',
        'i_owe' => 'Informe: A quién le debo turnos',
        'pending' => 'Informe de Turnos Cambiados Pendientes',
        'settled' => 'Informe de Turnos Cambiados Devueltos',
        default => 'Informe de Turnos Cambiados',
    };
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $reportTitle }} — Turnoges</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #1F2A44; margin: 0; }
        .header { border-bottom: 3px solid #1F2A44; padding-bottom: 10px; margin-bottom: 14px; }
        .brand { font-size: 17px; font-weight: bold; }
        .sub { color: #64748B; font-size: 9.5px; margin-top: 3px; }
        h2 { font-size: 12.5px; margin: 14px 0 8px; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.data th { background: #1F2A44; color: #FFFFFF; padding: 6px; text-align: left; font-size: 9px; text-transform: uppercase; }
        table.data td { border-bottom: 1px solid #E2E8F0; padding: 6px; }
        .badge { display: inline-block; padding: 2px 7px; border-radius: 4px; font-weight: bold; font-size: 9px; }
        .footer { margin-top: 16px; border-top: 1px solid #E2E8F0; padding-top: 8px; font-size: 9px; color: #64748B; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">Turnoges · {{ $reportTitle }} ({{ $report['year'] }})</div>
        <div class="sub">
            Persona: <strong>{{ $user->name }}</strong> ({{ $user->email }}) ·
            Me deben: <strong>{{ $report['owedToMeCount'] }}</strong> ·
            Debo devolver: <strong>{{ $report['iOweCount'] }}</strong> ·
            Devueltos: <strong>{{ $report['settledCount'] }}</strong> ·
            Generado: {{ now()->format('d/m/Y H:i') }}
        </div>
    </div>

    @if ($report['partnerSummary']->isNotEmpty())
        <h2>Balance pendiente por compañero/a</h2>
        <table class="data">
            <thead>
                <tr>
                    <th>Compañero/a</th>
                    <th>Me debe</th>
                    <th>Le debo</th>
                    <th>Balance neto</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($report['partnerSummary'] as $row)
                    <tr>
                        <td><strong>{{ $row['partner'] }}</strong></td>
                        <td>{{ $row['owed_to_me'] }}</td>
                        <td>{{ $row['i_owe'] }}</td>
                        <td>{{ $row['net'] > 0 ? "+{$row['net']} a favor" : ($row['net'] < 0 ? "{$row['net']} por devolver" : 'En paz') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>Detalle de cambios</h2>
    <table class="data">
        <thead>
            <tr>
                <th>Cuándo</th>
                <th>Turno</th>
                <th>Con quién</th>
                <th>Día cambiado</th>
                <th>Turno del cambio</th>
                <th>Devolución</th>
                <th>Turno de devolución</th>
                <th>Estado</th>
                <th>Notas</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($report['swaps'] as $swap)
                <tr>
                    <td>{{ $swap->date->format('d/m/Y') }}</td>
                    <td>
                        <span class="badge" style="background: {{ $swap->shift_type->color() }}; color: {{ $swap->shift_type->textColor() }};">
                            {{ $swap->shift_type->label() }}
                        </span>
                    </td>
                    <td>{{ $swap->swap_partner_name ?: 'Sin indicar' }}</td>
                    <td>{{ $swap->swap_original_date?->format('d/m/Y') ?? '—' }}</td>
                    <td>{{ $swap->swapOriginalShift?->shift_type->label() ?? '—' }}</td>
                    <td>{{ $swap->swap_return_date?->format('d/m/Y') ?? ($swap->swap_settled ? 'Saldado' : 'Pendiente') }}</td>
                    <td>{{ $swap->swapReturnShift?->shift_type->label() ?? '—' }}</td>
                    <td>{{ $service->swapStatusLabel($swap) }}</td>
                    <td>{{ $swap->notes ?: '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="9">No hay cambios de turno registrados para este filtro.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">Turnoges · Registro de cambios de turno y devoluciones pendientes.</div>
</body>
</html>
