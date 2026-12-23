<?php

namespace App\Http\Controllers;

use App\Enums\ShiftType;
use App\Enums\UserRole;
use App\Models\AccessLog;
use App\Models\Shift;
use App\Models\User;
use App\Models\UserHoliday;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class BackupController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeAdmin($request);

        $diskName = (string) config('backup.backup.destination.disks.0', 'backups');
        $disk = Storage::disk($diskName);
        $directory = (string) config('backup.backup.name', 'Turnoges');

        $backups = collect($disk->allFiles($directory))
            ->filter(fn (string $path): bool => str_ends_with(strtolower($path), '.zip'))
            ->map(fn (string $path): array => [
                'path' => $path,
                'name' => basename($path),
                'size' => $disk->size($path),
                'created_at' => $disk->lastModified($path),
            ])
            ->sortByDesc('created_at')
            ->take(30)
            ->values();

        $users = User::query()
            ->withCount('shifts')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'is_active']);

        return view('backups.index', [
            'backups' => $backups,
            'users' => $users,
            'encrypted' => filled(config('backup.backup.password')),
        ]);
    }

    public function create(Request $request): RedirectResponse
    {
        $this->authorizeAdmin($request);

        if (blank(config('backup.backup.password'))) {
            return redirect()->route('backups.index')->withErrors([
                'backup' => 'Configura BACKUP_ARCHIVE_PASSWORD en .env para generar copias cifradas.',
            ]);
        }

        try {
            $exitCode = Artisan::call('backup:run', ['--disable-notifications' => true]);
            $output = trim(Artisan::output());
        } catch (Throwable $exception) {
            Log::error('No se pudo crear la copia de seguridad desde el panel.', ['exception' => $exception]);

            return redirect()->route('backups.index')->withErrors([
                'backup' => 'No se pudo crear la copia. Revisa el registro de la aplicación.',
            ]);
        }

        if ($exitCode !== 0) {
            Log::error('El comando backup:run terminó con error.', ['output' => $output]);

            return redirect()->route('backups.index')->withErrors([
                'backup' => 'La copia cifrada no se completó. Revisa el registro de la aplicación.',
            ]);
        }

        return redirect()->route('backups.index')->with('status', 'backup-created');
    }

    public function download(Request $request, string $backup): StreamedResponse
    {
        $this->authorizeAdmin($request);
        abort_unless($backup === basename($backup) && str_ends_with(strtolower($backup), '.zip'), 404);

        $disk = Storage::disk((string) config('backup.backup.destination.disks.0', 'backups'));
        $path = collect($disk->allFiles((string) config('backup.backup.name', 'Turnoges')))
            ->first(fn (string $path): bool => basename($path) === $backup);

        abort_unless($path !== null, 404);

        return $disk->download($path, $backup);
    }

    public function exportFullJson(Request $request): StreamedResponse
    {
        $this->authorizeAdmin($request);

        $users = User::query()
            ->with(['roles', 'shifts' => fn ($q) => $q->orderBy('date')])
            ->orderBy('id')
            ->get();

        $payload = [
            'schema' => 'turnoges-backup-v1',
            'scope' => 'full',
            'exported_at' => now()->toIso8601String(),
            'app' => config('app.name', 'Turnoges'),
            'users' => $users->map(fn (User $user): array => $this->serializeUserForBackup($user))->values(),
        ];

        $filename = 'turnoges-backup-total-'.now()->format('Ymd-His').'.json';

        return $this->streamJsonDownload($payload, $filename);
    }

    public function exportUserJson(Request $request, User $user): StreamedResponse
    {
        $this->authorizeAdmin($request);

        $user->load(['roles', 'shifts' => fn ($q) => $q->orderBy('date')]);

        $payload = [
            'schema' => 'turnoges-backup-v1',
            'scope' => 'user',
            'exported_at' => now()->toIso8601String(),
            'app' => config('app.name', 'Turnoges'),
            'users' => [$this->serializeUserForBackup($user)],
        ];

        $slug = Str::slug($user->name) ?: 'usuario-'.$user->id;
        $filename = "turnoges-backup-{$slug}-".now()->format('Ymd-His').'.json';

        return $this->streamJsonDownload($payload, $filename);
    }

    public function restoreJson(Request $request): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'backup_file' => ['required', 'file', 'extensions:json', 'max:20480'],
            'replace_existing_shifts' => ['nullable', 'boolean'],
        ]);

        $raw = file_get_contents($validated['backup_file']->getRealPath());
        $decoded = json_decode((string) $raw, true, 512);

        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded) || ($decoded['schema'] ?? null) !== 'turnoges-backup-v1' || ! isset($decoded['users']) || ! is_array($decoded['users'])) {
            return redirect()->route('backups.index')->withErrors([
                'backup' => 'El archivo no corresponde a un backup válido de Turnoges.',
            ]);
        }

        if (count($decoded['users']) > 500) {
            return redirect()->route('backups.index')->withErrors([
                'backup' => 'El archivo supera el límite máximo permitido de usuarios por restauración (500).',
            ]);
        }

        $replaceExisting = (bool) ($validated['replace_existing_shifts'] ?? false);
        $restoredUsers = 0;
        $restoredShifts = 0;

        try {
            DB::transaction(function () use ($decoded, $replaceExisting, &$restoredUsers, &$restoredShifts): void {
                foreach ($decoded['users'] as $userData) {
                    if (! is_array($userData) || empty($userData['email']) || empty($userData['name'])) {
                        continue;
                    }

                    $email = strtolower(trim((string) $userData['email']));
                    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        continue;
                    }

                    $safeName = mb_substr(trim((string) $userData['name']), 0, 255);
                    $user = User::query()->where('email', $email)->first();

                    if (! $user) {
                        $user = User::create([
                            'name' => $safeName,
                            'email' => $email,
                            'password' => Hash::make(Str::password(24)),
                            'is_active' => (bool) ($userData['is_active'] ?? true),
                            'two_factor_email_enabled' => (bool) ($userData['two_factor_email_enabled'] ?? false),
                        ]);
                        $user->forceFill(['email_verified_at' => now()])->save();

                        // Por seguridad, nunca crear nuevos administradores desde un archivo externo
                        $user->syncRoles(Role::findOrCreate(UserRole::USER->value, 'web'));
                    }

                    $restoredUsers++;

                    if ($replaceExisting) {
                        $user->shifts()->delete();
                        if (Schema::hasTable('user_holidays')) {
                            UserHoliday::query()->where('user_id', $user->id)->delete();
                        }
                    }

                    $shiftsList = is_array($userData['shifts'] ?? null) ? array_slice($userData['shifts'], 0, 5000) : [];

                    foreach ($shiftsList as $shiftData) {
                        if (! is_array($shiftData)) {
                            continue;
                        }

                        $typeValue = (string) ($shiftData['shift_type'] ?? '');
                        $date = (string) ($shiftData['date'] ?? '');

                        if (! in_array($typeValue, ShiftType::values(), true)
                            || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
                            || $date < '2020-01-01'
                            || $date > '2100-12-31') {
                            continue;
                        }

                        $shiftType = ShiftType::from($typeValue);
                        $hours = isset($shiftData['hours']) && is_numeric($shiftData['hours'])
                            ? max(0.0, min(24.0, (float) $shiftData['hours']))
                            : $shiftType->defaultHours();

                        $swapOrig = isset($shiftData['swap_original_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $shiftData['swap_original_date'])
                            ? (string) $shiftData['swap_original_date']
                            : null;
                        $swapRet = isset($shiftData['swap_return_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $shiftData['swap_return_date'])
                            ? (string) $shiftData['swap_return_date']
                            : null;
                        $swapDir = in_array($shiftData['swap_direction'] ?? null, ['owed_to_me', 'i_owe', 'settled'], true)
                            ? $shiftData['swap_direction']
                            : null;

                        Shift::updateOrCreate(
                            [
                                'user_id' => $user->id,
                                'date' => $date,
                            ],
                            [
                                'shift_type' => $shiftType,
                                'hours' => $hours,
                                'is_swap' => (bool) ($shiftData['is_swap'] ?? false),
                                'swap_partner_name' => isset($shiftData['swap_partner_name']) ? mb_substr((string) $shiftData['swap_partner_name'], 0, 120) : null,
                                'swap_original_date' => $swapOrig,
                                'swap_return_date' => $swapRet,
                                'swap_direction' => $swapDir,
                                'swap_settled' => (bool) ($shiftData['swap_settled'] ?? false),
                                'notes' => isset($shiftData['notes']) ? mb_substr((string) $shiftData['notes'], 0, 1000) : null,
                            ]
                        );
                        $restoredShifts++;
                    }

                    if (Schema::hasTable('user_holidays') && is_array($userData['custom_holidays'] ?? null)) {
                        foreach (array_slice($userData['custom_holidays'], 0, 1000) as $holidayData) {
                            if (! is_array($holidayData)) {
                                continue;
                            }
                            $hDate = (string) ($holidayData['date'] ?? '');
                            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $hDate) || $hDate < '2020-01-01' || $hDate > '2100-12-31') {
                                continue;
                            }
                            $hFlag = (bool) ($holidayData['is_holiday'] ?? true);
                            $hName = isset($holidayData['name']) ? mb_substr(trim((string) $holidayData['name']), 0, 120) : null;

                            UserHoliday::updateOrCreate(
                                ['user_id' => $user->id, 'date' => $hDate],
                                ['is_holiday' => $hFlag, 'name' => $hFlag ? ($hName ?: 'Festivo') : null]
                            );
                        }
                    }
                }
            });
        } catch (Throwable $exception) {
            Log::error('Error restaurando backup JSON de Turnoges.', ['exception' => $exception]);

            return redirect()->route('backups.index')->withErrors([
                'backup' => 'Ocurrió un error al restaurar la copia de seguridad. No se aplicaron cambios parciales.',
            ]);
        }

        AccessLog::record($request, 'backup_restored', $request->user()->id);

        return redirect()
            ->route('backups.index')
            ->with('status', "Copia restaurada correctamente: {$restoredUsers} usuario(s) y {$restoredShifts} turno(s) procesados.");
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeUserForBackup(User $user): array
    {
        return [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->getRoleNames()->first() ?? UserRole::USER->value,
            'is_active' => (bool) $user->is_active,
            'two_factor_email_enabled' => (bool) $user->two_factor_email_enabled,
            'shifts' => $user->shifts->map(fn (Shift $shift): array => [
                'date' => $shift->date->toDateString(),
                'shift_type' => $shift->shift_type->value,
                'hours' => $shift->hours,
                'is_swap' => $shift->is_swap,
                'swap_partner_name' => $shift->swap_partner_name,
                'swap_original_date' => $shift->swap_original_date?->toDateString(),
                'swap_return_date' => $shift->swap_return_date?->toDateString(),
                'swap_direction' => $shift->swap_direction,
                'swap_settled' => $shift->swap_settled,
                'notes' => $shift->notes,
            ])->values()->all(),
            'custom_holidays' => Schema::hasTable('user_holidays')
                ? UserHoliday::query()
                    ->where('user_id', $user->id)
                    ->orderBy('date')
                    ->get()
                    ->map(fn (UserHoliday $h): array => [
                        'date' => $h->date->toDateString(),
                        'name' => $h->name,
                        'is_holiday' => (bool) $h->is_holiday,
                    ])->values()->all()
                : [],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function streamJsonDownload(array $payload, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($payload): void {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }, $filename, [
            'Content-Type' => 'application/json; charset=UTF-8',
        ]);
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()?->is_active && $request->user()?->can('backups.manage'), 403);
    }
}
