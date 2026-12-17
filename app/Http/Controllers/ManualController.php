<?php

namespace App\Http\Controllers;

use App\Enums\ShiftType;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ManualController extends Controller
{
    public function userManual(Request $request): Response
    {
        abort_unless($request->user()?->is_active, 403);

        $pdf = Pdf::loadView('manuals.pdf.user', [
            'appName' => config('app.name', 'Turnoges'),
            'appUrl' => config('app.url', 'https://turnoges.soportetecnico.online'),
            'shiftTypes' => ShiftType::cases(),
        ])->setPaper('a4', 'portrait');

        return $pdf->download('Manual-Usuario-Turnoges.pdf');
    }

    public function adminManual(Request $request): Response
    {
        abort_unless($request->user()?->is_active && $request->user()?->isAdmin(), 403);

        $pdf = Pdf::loadView('manuals.pdf.admin', [
            'appName' => config('app.name', 'Turnoges'),
            'appUrl' => config('app.url', 'https://turnoges.soportetecnico.online'),
            'shiftTypes' => ShiftType::cases(),
        ])->setPaper('a4', 'portrait');

        return $pdf->download('Manual-Administrador-Turnoges.pdf');
    }
}
