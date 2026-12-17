<?php

namespace App\Http\Controllers;

use App\Models\Shift;
use App\Services\ShiftReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Spatie\SimpleExcel\SimpleExcelWriter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ShiftReportService $reports,
    ) {}

    public function index(Request $request): View
    {
        $this->authorizeReports($request);

        $validated = $request->validate([
            'tab' => ['nullable', 'in:mensual,anual,cambios'],
            'month' => ['nullable', 'date_format:Y-m'],
            'year' => ['nullable', 'integer', 'min:2020', 'max:2100'],
            'swap_status' => ['nullable', 'in:all,pending,settled,owed_to_me,i_owe'],
        ]);

        $tab = $validated['tab'] ?? 'mensual';
        $month = Carbon::createFromFormat('!Y-m', $validated['month'] ?? now()->format('Y-m'))->locale('es');
        $year = (int) ($validated['year'] ?? $month->year);
        $swapStatus = $validated['swap_status'] ?? 'all';
        $user = $request->user();

        return view('reports.index', [
            'tab' => $tab,
            'monthParam' => $month->format('Y-m'),
            'yearParam' => $year,
            'swapStatusParam' => $swapStatus,
            'monthly' => $this->reports->monthly($user, $month),
            'annual' => $this->reports->annual($user, $year),
            'swaps' => $this->reports->swaps($user, $year, $swapStatus),
            'availableYears' => range(now()->year + 1, max(2023, now()->year - 5)),
        ]);
    }

    public function monthlyPdf(Request $request): Response
    {
        $this->authorizeReports($request);

        $validated = $request->validate(['month' => ['nullable', 'date_format:Y-m']]);
        $month = Carbon::createFromFormat('!Y-m', $validated['month'] ?? now()->format('Y-m'))->locale('es');
        $user = $request->user();
        $data = $this->reports->monthly($user, $month);

        $pdf = Pdf::loadView('reports.pdf.monthly', [
            'user' => $user,
            'report' => $data,
        ])->setPaper('a4', 'portrait');

        return $pdf->download("turnoges-informe-mensual-{$month->format('Y-m')}.pdf");
    }

    public function monthlyExcel(Request $request): BinaryFileResponse
    {
        $this->authorizeReports($request);

        $validated = $request->validate(['month' => ['nullable', 'date_format:Y-m']]);
        $month = Carbon::createFromFormat('!Y-m', $validated['month'] ?? now()->format('Y-m'))->locale('es');
        $data = $this->reports->monthly($request->user(), $month);

        $rows = $data['shifts']->map(function (Shift $shift): array {
            $swap = $shift->is_swap ? $shift : $shift->swapParent;

            return [
                'Fecha' => $shift->date->format('d/m/Y'),
                'Día' => ucfirst($shift->date->locale('es')->translatedFormat('l')),
                'Turno' => $shift->shift_type->label(),
                'Horas' => $shift->hours,
                'Cambio' => $swap !== null ? 'Sí' : 'No',
                'Compañero' => $this->safeSpreadsheetCell($swap?->swap_partner_name),
                'Notas' => $this->safeSpreadsheetCell($shift->notes),
            ];
        })->all();

        $rows[] = [
            'Fecha' => 'TOTAL MES',
            'Día' => $data['totalShifts'].' turno(s)',
            'Turno' => '',
            'Horas' => $data['totalHours'],
            'Cambio' => $data['swapsCount'].' cambio(s)',
            'Compañero' => '',
            'Notas' => '',
        ];

        return $this->downloadXlsx($rows, "turnoges-informe-mensual-{$month->format('Y-m')}.xlsx");
    }

    public function annualPdf(Request $request): Response
    {
        $this->authorizeReports($request);

        $validated = $request->validate(['year' => ['nullable', 'integer', 'min:2020', 'max:2100']]);
        $year = (int) ($validated['year'] ?? now()->year);
        $user = $request->user();
        $data = $this->reports->annual($user, $year);

        $pdf = Pdf::loadView('reports.pdf.annual', [
            'user' => $user,
            'report' => $data,
        ])->setPaper('a4', 'landscape');

        return $pdf->download("turnoges-informe-anual-{$year}.pdf");
    }

    public function annualExcel(Request $request): BinaryFileResponse
    {
        $this->authorizeReports($request);

        $validated = $request->validate(['year' => ['nullable', 'integer', 'min:2020', 'max:2100']]);
        $year = (int) ($validated['year'] ?? now()->year);
        $data = $this->reports->annual($request->user(), $year);

        $rows = $data['months']->map(fn (array $m): array => [
            'Mes' => $m['label'],
            'Turnos' => $m['totalShifts'],
            'Horas' => $m['totalHours'],
            'Mañana (7h)' => $m['manana'],
            'Tarde (7h)' => $m['tarde'],
            'Noche (10h)' => $m['noche'],
            'Dobles' => $m['dobles'],
            'Libre por cambio' => $m['libreCambio'],
            'Libre disposición' => $m['libreDisposicion'],
            'Vacaciones' => $m['vacaciones'],
        ])->all();

        $rows[] = [
            'Mes' => "TOTAL {$year}",
            'Turnos' => $data['totalShifts'],
            'Horas' => $data['totalHours'],
            'Mañana (7h)' => $data['months']->sum('manana'),
            'Tarde (7h)' => $data['months']->sum('tarde'),
            'Noche (10h)' => $data['months']->sum('noche'),
            'Dobles' => $data['months']->sum('dobles'),
            'Libre por cambio' => $data['months']->sum('libreCambio'),
            'Libre disposición' => $data['months']->sum('libreDisposicion'),
            'Vacaciones' => $data['months']->sum('vacaciones'),
        ];

        return $this->downloadXlsx($rows, "turnoges-informe-anual-{$year}.xlsx");
    }

    public function swapsPdf(Request $request): Response
    {
        $this->authorizeReports($request);

        $validated = $request->validate([
            'year' => ['nullable', 'integer', 'min:2020', 'max:2100'],
            'swap_status' => ['nullable', 'in:all,pending,settled,owed_to_me,i_owe'],
        ]);

        $year = isset($validated['year']) ? (int) $validated['year'] : now()->year;
        $status = $validated['swap_status'] ?? 'all';
        $user = $request->user();
        $data = $this->reports->swaps($user, $year, $status);

        $pdf = Pdf::loadView('reports.pdf.swaps', [
            'user' => $user,
            'report' => $data,
            'service' => $this->reports,
        ])->setPaper('a4', 'portrait');

        return $pdf->download("turnoges-informe-cambios-{$year}.pdf");
    }

    public function swapsExcel(Request $request): BinaryFileResponse
    {
        $this->authorizeReports($request);

        $validated = $request->validate([
            'year' => ['nullable', 'integer', 'min:2020', 'max:2100'],
            'swap_status' => ['nullable', 'in:all,pending,settled,owed_to_me,i_owe'],
        ]);

        $year = isset($validated['year']) ? (int) $validated['year'] : now()->year;
        $status = $validated['swap_status'] ?? 'all';
        $data = $this->reports->swaps($request->user(), $year, $status);

        $rows = $data['swaps']->map(fn (Shift $shift): array => [
            'Fecha del turno' => $shift->date->format('d/m/Y'),
            'Tipo' => $shift->shift_type->label(),
            'Compañero/a' => $this->safeSpreadsheetCell($shift->swap_partner_name ?: 'Sin indicar'),
            'Día cambiado' => $shift->swap_original_date?->format('d/m/Y') ?? '—',
            'Turno del día cambiado' => $shift->swapOriginalShift?->shift_type->label() ?? '—',
            'Cuándo se devolvió' => $shift->swap_return_date?->format('d/m/Y') ?? 'Pendiente',
            'Turno de devolución' => $shift->swapReturnShift?->shift_type->label() ?? '—',
            'Estado' => $this->reports->swapStatusLabel($shift),
            'Notas' => $this->safeSpreadsheetCell($shift->notes),
        ])->all();

        if ($rows === []) {
            $rows[] = [
                'Fecha del turno' => 'Sin cambios registrados',
                'Tipo' => '',
                'Compañero/a' => '',
                'Día cambiado' => '',
                'Turno del día cambiado' => '',
                'Cuándo se devolvió' => '',
                'Turno de devolución' => '',
                'Estado' => '',
                'Notas' => '',
            ];
        }

        return $this->downloadXlsx($rows, "turnoges-informe-cambios-{$year}.xlsx");
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function downloadXlsx(array $rows, string $filename): BinaryFileResponse
    {
        $tempPath = sys_get_temp_dir().'/'.Str::uuid().'.xlsx';

        $writer = SimpleExcelWriter::create($tempPath);
        $writer->addRows($rows);
        $writer->close();

        return response()
            ->download($tempPath, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    private function safeSpreadsheetCell(?string $value): string
    {
        $text = (string) ($value ?? '');
        if ($text !== '' && in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$text;
        }

        return $text;
    }

    private function authorizeReports(Request $request): void
    {
        abort_unless($request->user()?->is_active && $request->user()?->can('reports.view.own'), 403);
    }
}
