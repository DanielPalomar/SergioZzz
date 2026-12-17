<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Informe Anual — Turnoges</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #1F2A44; margin: 0; }
        .header { border-bottom: 3px solid #1F2A44; padding-bottom: 10px; margin-bottom: 14px; }
        .brand { font-size: 17px; font-weight: bold; }
        .sub { color: #64748B; font-size: 9.5px; margin-top: 3px; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.data th { background: #1F2A44; color: #FFFFFF; padding: 6px; text-align: left; font-size: 9px; text-transform: uppercase; }
        table.data td { border-bottom: 1px solid #E2E8F0; padding: 6px; }
        table.data tfoot td { background: #F1F4F9; font-weight: bold; border-top: 2px solid #1F2A44; }
        .num { text-align: center; }
        .footer { margin-top: 16px; border-top: 1px solid #E2E8F0; padding-top: 8px; font-size: 9px; color: #64748B; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">Turnoges · Informe Anual {{ $report['year'] }}</div>
        <div class="sub">
            Persona: <strong>{{ $user->name }}</strong> ({{ $user->email }}) ·
            Total anual: <strong>{{ rtrim(rtrim(number_format($report['totalHours'], 1, ',', '.'), '0'), ',') }} h</strong> en {{ $report['totalShifts'] }} turnos ·
            Generado: {{ now()->format('d/m/Y H:i') }}
        </div>
    </div>

    <table class="data">
        <thead>
            <tr>
                <th>Mes</th>
                <th class="num">Turnos</th>
                <th class="num">Horas</th>
                <th class="num">Mañana (7h)</th>
                <th class="num">Tarde (7h)</th>
                <th class="num">Noche (10h)</th>
                <th class="num">Dobles</th>
                <th class="num">Libre cambio</th>
                <th class="num">LD</th>
                <th class="num">Vacaciones</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($report['months'] as $row)
                <tr>
                    <td><strong>{{ $row['label'] }}</strong></td>
                    <td class="num">{{ $row['totalShifts'] }}</td>
                    <td class="num"><strong>{{ rtrim(rtrim(number_format($row['totalHours'], 1, ',', '.'), '0'), ',') }} h</strong></td>
                    <td class="num">{{ $row['manana'] }}</td>
                    <td class="num">{{ $row['tarde'] }}</td>
                    <td class="num">{{ $row['noche'] }}</td>
                    <td class="num">{{ $row['dobles'] }}</td>
                    <td class="num">{{ $row['libreCambio'] }}</td>
                    <td class="num">{{ $row['libreDisposicion'] }}</td>
                    <td class="num">{{ $row['vacaciones'] }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td>TOTAL {{ $report['year'] }}</td>
                <td class="num">{{ $report['totalShifts'] }}</td>
                <td class="num">{{ rtrim(rtrim(number_format($report['totalHours'], 1, ',', '.'), '0'), ',') }} h</td>
                <td class="num">{{ $report['months']->sum('manana') }}</td>
                <td class="num">{{ $report['months']->sum('tarde') }}</td>
                <td class="num">{{ $report['months']->sum('noche') }}</td>
                <td class="num">{{ $report['months']->sum('dobles') }}</td>
                <td class="num">{{ $report['months']->sum('libreCambio') }}</td>
                <td class="num">{{ $report['months']->sum('libreDisposicion') }}</td>
                <td class="num">{{ $report['months']->sum('vacaciones') }}</td>
            </tr>
        </tfoot>
    </table>

    <div class="footer">Turnoges · Resumen anual de turnos y horas computadas por mes.</div>
</body>
</html>
