<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class ConfirmablePasswordController extends Controller
{
    public function show(): View
    {
        return view('auth.confirm-password');
    }

    public function store(Request $request): RedirectResponse
    {
        if (! Auth::guard('web')->validate([
            'email' => $request->user()->email,
            'password' => $request->password,
        ])) {
            throw ValidationException::withMessages([
                'password' => 'La contraseña introducida no es correcta.',
            ]);
        }

        $request->session()->put('auth.password_confirmed_at', time());

        $intended = $request->session()->get('url.intended');
        if (is_string($intended) && $intended !== '') {
            try {
                Route::getRoutes()->match(Request::create($intended, 'GET'));
            } catch (Throwable) {
                $request->session()->forget('url.intended');

                return redirect()
                    ->route('profile.edit')
                    ->with('status', 'Contraseña confirmada. Pulsa de nuevo para completar el ajuste de seguridad.');
            }
        }

        return redirect()->intended(route('calendar.index', absolute: false));
    }
}
