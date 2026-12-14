<?php

namespace App\Console\Commands;

use App\Services\DataRetentionService;
use Illuminate\Console\Command;

class ApplyDataRetentionPolicy extends Command
{
    protected $signature = 'turnoges:apply-retention
                            {--years= : Años de retención antes de anonimizar (por defecto config/retention.php)}
                            {--dry-run : Simula la ejecución sin modificar registros}';

    protected $description = 'Aplica la política de retención y anonimización RGPD sobre turnos, usuarios inactivos y logs antiguos.';

    public function handle(DataRetentionService $service): int
    {
        $years = $this->option('years') !== null ? (int) $this->option('years') : null;
        $dryRun = (bool) $this->option('dry-run');

        $stats = $service->applyRetentionPolicy($years, $dryRun);

        $this->info($dryRun ? 'Simulación (dry-run) completada:' : 'Política de retención aplicada:');
        $this->table(
            ['Concepto', 'Registros'],
            [
                ['Turnos anonimizados', $stats['shifts_anonymized']],
                ['Usuarios inactivos anonimizados', $stats['users_anonymized']],
                ['Logs de acceso purgados', $stats['access_logs_purged']],
                ['Logs de actividad purgados', $stats['activity_logs_purged']],
            ]
        );

        return self::SUCCESS;
    }
}
