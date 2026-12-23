<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ManualController extends Controller
{
    public function userManual(Request $request): BinaryFileResponse
    {
        abort_unless($request->user()?->is_active, 403);

        $path = resource_path('manuals/Manual-Usuario-Turnoges.pdf');
        abort_unless(is_file($path), 404);

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="Manual-Usuario-Turnoges.pdf"',
        ]);
    }

    public function adminManual(Request $request): BinaryFileResponse
    {
        abort_unless($request->user()?->is_active && $request->user()?->hasRole('admin'), 403);

        $path = resource_path('manuals/Manual-Administrador-Turnoges.pdf');
        abort_unless(is_file($path), 404);

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="Manual-Administrador-Turnoges.pdf"',
        ]);
    }
}
