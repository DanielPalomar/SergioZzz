<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\AccessLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('profile.edit', [
            'user' => $user,
            'ownShiftsCount' => $user->shifts()->count(),
            'availableYears' => range(now()->year + 1, max(2023, now()->year - 5)),
        ]);
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->fill($request->safe()->only(['name', 'email']));
        $user->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    public function toggleEmailTwoFactor(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $enable = ! $user->two_factor_email_enabled;

        $user->forceFill([
            'two_factor_email_enabled' => $enable,
        ])->save();

        AccessLog::record(
            $request,
            $enable ? 'two_factor_email_enabled' : 'two_factor_email_disabled',
            $user->id
        );

        return Redirect::route('profile.edit')->with(
            'status',
            $enable ? 'two-factor-email-enabled' : 'two-factor-email-disabled'
        );
    }

    public function twoFactorStart(Request $request, EnableTwoFactorAuthentication $enable): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->two_factor_secret === null || $request->boolean('force')) {
            $enable($user, $request->boolean('force'));
        }

        return Redirect::route('profile.two-factor-setup');
    }

    public function twoFactorSetup(Request $request): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->two_factor_secret === null || $user->two_factor_confirmed_at !== null) {
            $request->session()->reflash();

            return Redirect::route('profile.edit');
        }

        return view('profile.two-factor-setup', [
            'user' => $user,
        ]);
    }

    public function acceptRgpd(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->forceFill(['rgpd_accepted_at' => now()])->save();

        AccessLog::record($request, 'rgpd_consent_recorded', $user->id);

        return Redirect::route('profile.edit')->with('status', 'rgpd-accepted');
    }

    public function exportPersonalData(Request $request): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();

        $data = [
            'exported_at' => now()->toIso8601String(),
            'rgpd_notice' => 'Copia portable de datos personales conforme al Art. 20 del RGPD (Turnoges).',
            'profile' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'roles' => $user->getRoleNames()->values(),
                'two_factor_email_enabled' => (bool) $user->two_factor_email_enabled,
                'two_factor_totp_enabled' => $user->hasTotpTwoFactor(),
                'rgpd_accepted_at' => $user->rgpd_accepted_at?->toIso8601String(),
                'created_at' => $user->created_at?->toIso8601String(),
            ],
            'shifts' => $user->shifts()
                ->orderBy('date')
                ->get([
                    'date',
                    'shift_type',
                    'hours',
                    'is_swap',
                    'swap_partner_name',
                    'swap_original_date',
                    'swap_return_date',
                    'swap_direction',
                    'swap_settled',
                    'notes',
                    'created_at',
                ]),
            'access_logs' => AccessLog::query()
                ->where('user_id', $user->id)
                ->latest('occurred_at')
                ->limit(200)
                ->get(['event', 'ip_address', 'user_agent', 'occurred_at']),
        ];

        $filename = 'turnoges-mis-datos-rgpd-'.$user->id.'-'.now()->format('Ymd-His').'.json';

        return response()->streamDownload(function () use ($data): void {
            echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }, $filename, [
            'Content-Type' => 'application/json; charset=UTF-8',
        ]);
    }

    public function resetOwnCalendar(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('calendarReset', [
            'scope' => ['required', 'in:all,year'],
            'year' => ['nullable', 'integer', 'min:2020', 'max:2100', 'required_if:scope,year'],
            'password' => ['required', 'current_password'],
            'confirmation' => ['required', 'string', 'in:RESETEAR'],
        ], [
            'confirmation.in' => 'Escribe exactamente RESETEAR para confirmar que quieres vaciar tu calendario.',
            'password.current_password' => 'La contraseña actual no es correcta.',
            'year.required_if' => 'Indica el año que deseas vaciar.',
        ]);

        /** @var User $user */
        $user = $request->user();

        $query = $user->shifts();

        if ($validated['scope'] === 'year') {
            $year = (int) $validated['year'];
            $query->whereBetween('date', ["{$year}-01-01", "{$year}-12-31"]);
            $deleted = $query->delete();
            $message = "Tu calendario de {$year} se ha vaciado ({$deleted} turno(s) eliminados).";
        } else {
            $deleted = $query->delete();
            $message = "Tu calendario completo se ha vaciado ({$deleted} turno(s) eliminados).";
        }

        AccessLog::record($request, 'user_calendar_reset', $user->id);

        return Redirect::route('profile.edit')->with('status', $message);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        /** @var User $user */
        $user = $request->user();

        if ($user->isAdmin() && User::role(\App\Enums\UserRole::ADMIN->value)->where('is_active', true)->count() <= 1) {
            return Redirect::route('profile.edit')->withErrors([
                'password' => 'No puedes eliminar la única cuenta administradora activa del sistema.',
            ], 'userDeletion');
        }

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/login');
    }
}
