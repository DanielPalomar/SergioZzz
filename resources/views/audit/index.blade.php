<x-app-layout>
    <x-slot name="header">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h1 class="h4 fw-bold mb-1">Auditoría y Trazabilidad RGPD</h1>
                <p class="small text-secondary mb-0">Registro de accesos, verificaciones 2FA y cambios sobre usuarios y turnos.</p>
            </div>
            <form method="GET" action="{{ route('audit.index') }}" class="d-flex gap-2">
                <input type="search" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="Buscar evento, usuario o IP...">
                <button type="submit" class="btn btn-dark btn-sm">Filtrar</button>
            </form>
        </div>
    </x-slot>

    <div class="container">
        <div class="row g-4">
            <div class="col-12 col-lg-6">
                <section class="card shadow-sm">
                    <div class="card-header bg-white py-3">
                        <h2 class="h6 fw-bold mb-0">Accesos y seguridad (AccessLog)</h2>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">Fecha</th>
                                    <th>Evento</th>
                                    <th>Usuario</th>
                                    <th>IP</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($accessEvents as $event)
                                    <tr>
                                        <td class="ps-3 text-nowrap">{{ $event->occurred_at?->format('d/m/Y H:i') }}</td>
                                        <td><span class="badge text-bg-light border font-monospace">{{ $event->event }}</span></td>
                                        <td>{{ $event->user?->email ?? 'Anónimo' }}</td>
                                        <td class="font-monospace text-secondary">{{ $event->ip_address }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-secondary py-4">Sin eventos registrados.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($accessEvents->hasPages())
                        <div class="card-footer bg-white">{{ $accessEvents->links() }}</div>
                    @endif
                </section>
            </div>

            <div class="col-12 col-lg-6">
                <section class="card shadow-sm">
                    <div class="card-header bg-white py-3">
                        <h2 class="h6 fw-bold mb-0">Cambios auditados (ActivityLog)</h2>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">Fecha</th>
                                    <th>Módulo</th>
                                    <th>Acción</th>
                                    <th>Autor</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($changes as $change)
                                    <tr>
                                        <td class="ps-3 text-nowrap">{{ $change->created_at?->format('d/m/Y H:i') }}</td>
                                        <td><span class="badge text-bg-secondary">{{ $change->log_name }}</span></td>
                                        <td>{{ $change->description }}</td>
                                        <td>{{ $change->causer?->email ?? 'Sistema' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-secondary py-4">Sin cambios registrados.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($changes->hasPages())
                        <div class="card-footer bg-white">{{ $changes->links() }}</div>
                    @endif
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
