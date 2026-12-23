<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\AccessLog;
use App\Models\AppSetting;
use App\Models\Shift;
use App\Models\User;
use App\Models\UserHoliday;
use App\Services\InstallationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;

class SystemResetController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeReset($request);

        return view('system.reset', [
            'usersCount' => User::count(),
            'nonAdminUsersCount' => User::where('id', '!=', $request->user()->id)->count(),
            'shiftsCount' => Shift::count(),
            'activityCount' => Activity::count(),
            'accessLogsCount' => AccessLog::count(),
            'users' => User::query()
                ->withCount('shifts')
                ->orderBy('name')
                ->get(['id', 'name', 'email']),
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $this->authorizeReset($request);

        $validated = $request->validate([
            'scope' => ['required', Rule::in(['user_shifts', 'all_shifts', 'operational', 'factory'])],
            'target_user_id' => ['nullable', 'integer', 'exists:users,id', Rule::requiredIf($request->input('scope') === 'user_shifts')],
            'clear_logs' => ['nullable', 'boolean'],
            'password' => ['required', 'current_password'],
            'confirmation' => ['required', 'string', 'in:RESETEAR'],
        ], [
            'confirmation.in' => 'Debes escribir exactamente RESETEAR para confirmar esta acción.',
            'password.current_password' => 'La contraseña actual no es correcta.',
            'target_user_id.required' => 'Selecciona el usuario cuyo calendario deseas vaciar.',
        ]);

        /** @var User $admin */
        $admin = $request->user();
        $scope = $validated['scope'];
        $clearLogs = (bool) ($validated['clear_logs'] ?? false);

        if ($scope === 'user_shifts') {
            $targetUser = User::findOrFail($validated['target_user_id']);
            $deletedShifts = $targetUser->shifts()->delete();
            if (Schema::hasTable('user_holidays')) {
                UserHoliday::query()->where('user_id', $targetUser->id)->delete();
            }

            AccessLog::record($request, 'admin_reset_user_shifts', $admin->id);

            return redirect()
                ->route('system.reset.index')
                ->with('status', "Se han vaciado {$deletedShifts} turno(s) del calendario de {$targetUser->name}.");
        }

        if ($scope === 'all_shifts') {
            $deletedShifts = 0;

            DB::transaction(function () use ($clearLogs, &$deletedShifts): void {
                $deletedShifts = Shift::query()->delete();
                if (Schema::hasTable('user_holidays')) {
                    UserHoliday::query()->delete();
                }

                if ($clearLogs) {
                    Activity::query()->delete();
                }
            });

            AccessLog::record($request, 'admin_reset_all_shifts', $admin->id);

            return redirect()
                ->route('system.reset.index')
                ->with('status', "Calendarios vaciados: se eliminaron {$deletedShifts} turno(s). Las cuentas de usuario se han conservado.");
        }

        if ($scope === 'operational') {
            $deletedShifts = 0;
            $deletedUsers = 0;

            DB::transaction(function () use ($admin, $clearLogs, &$deletedShifts, &$deletedUsers): void {
                $deletedShifts = Shift::query()->delete();
                if (Schema::hasTable('user_holidays')) {
                    UserHoliday::query()->delete();
                }

                $deletedUsers = User::query()
                    ->where('id', '!=', $admin->id)
                    ->delete();

                // Garantizar que el admin actual mantiene su rol y estado activo
                if (! $admin->hasRole(UserRole::ADMIN->value)) {
                    $admin->assignRole(UserRole::ADMIN->value);
                }

                if (Schema::hasTable('sessions')) {
                    DB::table('sessions')
                        ->where('user_id', '!=', $admin->id)
                        ->delete();
                }

                if ($clearLogs) {
                    Activity::query()->delete();
                    AccessLog::query()->delete();
                }
            });

            AccessLog::record($request, 'admin_reset_operational', $admin->id);

            return redirect()
                ->route('system.reset.index')
                ->with('status', "Reseteo operativo completado: {$deletedShifts} turno(s) y {$deletedUsers} usuario(s) eliminados. Solo se mantiene tu cuenta administradora.");
        }

        // scope === 'factory': vacía turnos, usuarios (conservando admin actual), ajustes SMTP, logs y quita installed.lock
        $deletedShifts = 0;
        $deletedUsers = 0;

        DB::transaction(function () use ($admin, &$deletedShifts, &$deletedUsers): void {
            $deletedShifts = Shift::query()->delete();
            if (Schema::hasTable('user_holidays')) {
                UserHoliday::query()->delete();
            }
            $deletedUsers = User::query()->where('id', '!=', $admin->id)->delete();
            AppSetting::query()->delete();
            Activity::query()->delete();
            AccessLog::query()->delete();

            if (Schema::hasTable('sessions')) {
                DB::table('sessions')
                    ->where('user_id', '!=', $admin->id)
                    ->delete();
            }
        });

        AppSetting::forgetCache();

        AccessLog::record($request, 'admin_reset_factory', $admin->id);

        return redirect()
            ->route('system.reset.index')
            ->with('status', "Reseteo de fábrica completado: {$deletedShifts} turno(s), {$deletedUsers} usuario(s) y registros limpiados.");
    }

    private function authorizeReset(Request $request): void
    {
        abort_unless($request->user()?->is_active && $request->user()?->can('system.reset'), 403);
    }
}
