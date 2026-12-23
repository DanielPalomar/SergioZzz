<?php

namespace App\Services;

use App\Models\AccessLog;
use App\Models\Shift;
use App\Models\User;
use App\Models\UserHoliday;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

class DataRetentionService
{
    public function applyRetentionPolicy(?int $years = null, bool $dryRun = false): array
    {
        $retentionYears = $years ?? (int) config('retention.retention_years', 6);
        $cutoffDate = now()->subYears($retentionYears);

        $stats = [
            'shifts_anonymized' => 0,
            'users_anonymized' => 0,
            'access_logs_purged' => 0,
            'activity_logs_purged' => 0,
        ];

        $oldShiftsQuery = Shift::query()->where('date', '<', $cutoffDate->toDateString());
        $stats['shifts_anonymized'] = $oldShiftsQuery->count();

        if ($dryRun) {
            $stats['access_logs_purged'] = AccessLog::where('occurred_at', '<', $cutoffDate)->count();
            $stats['activity_logs_purged'] = Activity::where('created_at', '<', $cutoffDate)->count();
            $stats['users_anonymized'] = User::query()
                ->where('is_active', false)
                ->whereNull('anonymized_at')
                ->where('created_at', '<', $cutoffDate)
                ->count();

            return $stats;
        }

        DB::transaction(function () use ($cutoffDate, &$stats): void {
            $stats['shifts_anonymized'] = Shift::query()
                ->where('date', '<', $cutoffDate->toDateString())
                ->update([
                    'swap_partner_name' => null,
                    'notes' => '[NOTA ANONIMIZADA POR POLÍTICA DE RETENCIÓN RGPD]',
                ]);

            $inactiveUsers = User::query()
                ->where('is_active', false)
                ->whereNull('anonymized_at')
                ->where('created_at', '<', $cutoffDate)
                ->whereDoesntHave('shifts', fn ($q) => $q->where('date', '>=', $cutoffDate->toDateString()))
                ->get();

            foreach ($inactiveUsers as $user) {
                $this->anonymizeUser($user);
                $stats['users_anonymized']++;
            }

            $stats['access_logs_purged'] = AccessLog::where('occurred_at', '<', $cutoffDate)->delete();
            $stats['activity_logs_purged'] = Activity::where('created_at', '<', $cutoffDate)->delete();
        });

        Log::info('Política de retención RGPD aplicada en Turnoges.', $stats);

        return $stats;
    }

    public function anonymizeUser(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $user->shifts()->update([
                'swap_partner_name' => null,
                'notes' => '[DATOS ANONIMIZADOS POR DERECHO DE SUPRESIÓN RGPD]',
            ]);

            if (Schema::hasTable('user_holidays')) {
                UserHoliday::query()->where('user_id', $user->id)->delete();
            }

            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }

            $user->forceFill([
                'name' => "Usuario Anónimo #{$user->id}",
                'email' => "anonimo_{$user->id}@retencion.local",
                'anonymized_at' => now(),
                'is_active' => false,
                'remember_token' => Str::random(60),
                'two_factor_email_enabled' => false,
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
            ])->save();
        });
    }
}
