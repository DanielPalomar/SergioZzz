@php
    $eventLabels = [
        'login' => ['Inicio de sesión', 'tg-pill-success'],
        'login_2fa' => ['Acceso con 2FA', 'tg-pill-success'],
        'logout' => ['Cierre de sesión', ''],
        'failed_login' => ['Intento fallido', 'tg-pill-danger'],
        'two_factor_failed' => ['Código 2FA incorrecto', 'tg-pill-danger'],
        'two_factor_email_sent' => ['Código enviado al correo', 'tg-pill-primary'],
        'two_factor_email_enabled' => ['2FA correo activado', 'tg-pill-primary'],
        'two_factor_email_disabled' => ['2FA correo desactivado', 'tg-pill-warning'],
        'two_factor_totp_confirmed' => ['App 2FA vinculada', 'tg-pill-primary'],
        'two_factor_totp_disabled' => ['App 2FA desvinculada', 'tg-pill-warning'],
        'rgpd_consent_recorded' => ['Privacidad aceptada', 'tg-pill-success'],
        'user_calendar_reset' => ['Calendario personal vaciado', 'tg-pill-warning'],
        'admin_reset_user_shifts' => ['Admin vació turnos de usuario', 'tg-pill-warning'],
        'admin_reset_all_shifts' => ['Admin vació todos los turnos', 'tg-pill-danger'],
        'admin_reset_operational' => ['Reseteo operativo del sistema', 'tg-pill-danger'],
        'admin_reset_factory' => ['Reseteo de fábrica completo', 'tg-pill-danger'],
        'smtp_settings_updated' => ['Configuración SMTP actualizada', 'tg-pill-primary'],
        'smtp_test_sent' => ['Correo SMTP de prueba enviado', 'tg-pill-success'],
        'system_settings_updated' => ['Ajustes generales actualizados', 'tg-pill-primary'],
        'database_settings_updated' => ['Conexión de BD actualizada', 'tg-pill-warning'],
        'backup_restored' => ['Copia de seguridad restaurada', 'tg-pill-warning'],
    ];

    $moduleLabels = [
        'users' => 'Equipo',
        'shifts' => 'Turnos',
    ];

    $actionLabels = [
        'created' => 'Creado',
        'updated' => 'Actualizado',
        'deleted' => 'Eliminado',
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h1 class="h4 fw-bold mb-0">Registro de actividad</h1>
                <p class="small text-secondary mb-0">Seguimiento claro de accesos, verificaciones y cambios para cumplimiento RGPD.</p>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <x-admin-nav />
                <form method="GET" action="{{ route('audit.index') }}" class="d-flex gap-2">
                    <input type="search" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="Buscar persona o IP...">
                    <button type="submit" class="btn btn-soft btn-sm px-3">Filtrar</button>
                </form>
            </div>
        </div>
    </x-slot>

    <div class="container">
        <div class="row g-4">
            <div class="col-12 col-lg-6">
                <section class="card overflow-hidden">
                    <div class="card-header py-3 px-4">
                        <h2 class="h6 fw-bold mb-0">Accesos y seguridad</h2>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead>
                                <tr>
                                    <th class="ps-4">Cuándo</th>
                                    <th>Evento</th>
                                    <th>Persona</th>
                                    <th class="pe-4">IP</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($accessEvents as $event)
                                    @php [$label, $pillClass] = $eventLabels[$event->event] ?? [$event->event, '']; @endphp
                                    <tr>
                                        <td class="ps-4 text-nowrap text-secondary">{{ $event->occurred_at?->format('d/m/Y H:i') }}</td>
                                        <td><span class="tg-pill {{ $pillClass }}">{{ $label }}</span></td>
                                        <td>{{ $event->user?->name ?? 'Visitante' }}</td>
                                        <td class="pe-4 font-monospace text-secondary">{{ $event->ip_address }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-secondary py-5">Todavía no hay accesos registrados.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($accessEvents->hasPages())
                        <div class="card-footer bg-white border-top">{{ $accessEvents->links() }}</div>
                    @endif
                </section>
            </div>

            <div class="col-12 col-lg-6">
                <section class="card overflow-hidden">
                    <div class="card-header py-3 px-4">
                        <h2 class="h6 fw-bold mb-0">Cambios recientes</h2>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead>
                                <tr>
                                    <th class="ps-4">Cuándo</th>
                                    <th>Sección</th>
                                    <th>Qué ocurrió</th>
                                    <th class="pe-4">Quién</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($changes as $change)
                                    <tr>
                                        <td class="ps-4 text-nowrap text-secondary">{{ $change->created_at?->format('d/m/Y H:i') }}</td>
                                        <td><span class="tg-pill">{{ $moduleLabels[$change->log_name] ?? $change->log_name }}</span></td>
                                        <td class="fw-medium">{{ $actionLabels[$change->description] ?? $change->description }}</td>
                                        <td class="pe-4 text-secondary">{{ $change->causer?->name ?? 'Sistema' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-secondary py-5">Todavía no hay cambios registrados.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($changes->hasPages())
                        <div class="card-footer bg-white border-top">{{ $changes->links() }}</div>
                    @endif
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
