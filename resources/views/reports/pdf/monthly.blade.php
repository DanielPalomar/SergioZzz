<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Informe Mensual — Turnoges</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1F2A44; margin: 0; }
        .header { border-bottom: 3px solid #1F2A44; padding-bottom: 10px; margin-bottom: 16px; }
        .brand { font-size: 18px; font-weight: bold; color: #1F2A44; }
        .sub { color: #64748B; font-size: 10px; margin-top: 3px; }
        .kpis { width: 100%; border-collapse: separate; border-spacing: 8px 0; margin: 0 -8px 16px; }
        .kpi { background: #F7F8FB; border: 1px solid #E2E8F0; border-radius: 6px; padding: 8px 10px; text-align: left; }
        .kpi-label { font-size: 9px; color: #64748B; text-transform: uppercase; }
        .kpi-val { font-size: 16px; font-weight: bold; margin-top: 3px; }
        h2 { font-size: 13px; margin: 16px 0 8px; color: #1F2A44; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.data th { background: #1F2A44; color: #FFFFFF; padding: 6px 8px; text-align: left; font-size: 9.5px; text-transform: uppercase; }
        table.data td { border-bottom: 1px solid #E2E8F0; padding: 6px 8px; }
        .badge { display: inline-block; padding: 2px 7px; border-radius: 4px; font-weight: bold; font-size: 9.5px; }
        .footer { margin-top: 18px; border-top: 1px solid #E2E8F0; padding-top: 8px; font-size: 9px; color: #64748B; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">Turnoges · Informe Mensual de Turnos y Horas</div>
        <div class="sub">
            Persona: <strong>{{ $user->name }}</strong> ({{ $user->email }}) ·
            Periodo: <strong style="text-transform: capitalize;">{{ $report['month']->translatedFormat('F Y') }}</strong> ·
            Generado: {{ now()->format('d/m/Y H:i') }}
        </div>
    </div>

    <table class="kpis">
        <tr>
            <td class="kpi"><div class="kpi-label">Horas totales</div><div class="kpi-val">{{ rtrim(rtrim(number_format($report['totalHours'], 1, ',', '.'), '0'), ',') }} h</div></td>
            <td class="kpi"><div class="kpi-label">Turnos</div><div class="kpi-val">{{ $report['totalShifts'] }}</div></td>
            <td class="kpi"><div class="kpi-label">Días trabajados</div><div class="kpi-val">{{ $report['workingDays'] }}</div></td>
            <td class="kpi"><div class="kpi-label">Cambios</div><div class="kpi-val">{{ $report['swapsCount'] }}</div></td>
        </tr>
    </table>

    <h2>Resumen por tipo de turno</h2>
    <table class="data">
        <thead>
            <tr>
                <th>Tipo de turno</th>
                <th>Cantidad</th>
                <th>Horas computadas</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($report['byType'] as $item)
                @if ($item['count'] > 0)
                    <tr>
                        <td>
                            <span class="badge" style="background: {{ $item['type']->color() }}; color: {{ $item['type']->textColor() }};">
                                {{ $item['type']->label() }}
                            </span>
                        </td>
                        <td>{{ $item['count'] }}</td>
                        <td><strong>{{ rtrim(rtrim(number_format($item['hours'], 1, ',', '.'), '0'), ',') }} h</strong></td>
                    </tr>
                @endif
            @endforeach
        </tbody>
    </table>

    <h2>Detalle diario</h2>
    <table class="data">
        <thead>
            <tr>
                <th>Fecha</th>
                <th>Turno</th>
                <th>Horas</th>
                <th>Cambio</th>
                <th>Notas</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($report['shifts'] as $shift)
                <tr>
                    <td>{{ $shift->date->format('d/m/Y') }} ({{ ucfirst($shift->date->locale('es')->translatedFormat('l')) }})</td>
                    <td>
                        <span class="badge" style="background: {{ $shift->shift_type->color() }}; color: {{ $shift->shift_type->textColor() }};">
                            {{ $shift->shift_type->label() }}
                        </span>
                    </td>
                    <td>{{ rtrim(rtrim(number_format($shift->hours, 1, ',', '.'), '0'), ',') }} h</td>
                    <td>
                        @php($swap = $shift->is_swap ? $shift : $shift->swapParent)
                        {{ $swap ? ($swap->swap_partner_name ?: 'Sí') : '—' }}
                    </td>
                    <td>{{ $shift->notes ?: '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="5">No hay turnos registrados en este mes.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">Turnoges · Cómputo de horas: Mañana/Tarde 7h · Noche 10h · Turnos dobles sumados.</div>
</body>
</html>
