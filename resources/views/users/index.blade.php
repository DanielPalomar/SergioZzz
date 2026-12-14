<x-app-layout>
    <x-slot name="header">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h1 class="h4 fw-bold mb-0">Equipo y permisos</h1>
                <p class="small text-secondary mb-0">Crea cuentas, asigna si administran o solo ven su calendario y gestiona sus copias.</p>
            </div>
            <a href="{{ route('users.create') }}" class="btn btn-dark btn-sm px-3">+ Nueva persona</a>
        </div>
    </x-slot>

    <div class="container">
        <div class="card overflow-hidden">
            <div class="card-header py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex flex-wrap align-items-center gap-2 small text-secondary">
                    <span class="fw-semibold text-dark">{{ $users->total() }} cuenta(s)</span>
                    <span>·</span>
                    <span>Cada usuario accede únicamente a su propio calendario.</span>
                </div>
                <form method="GET" action="{{ route('users.index') }}" class="d-flex gap-2">
                    <input type="search" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="Buscar por nombre o correo...">
                    <button type="submit" class="btn btn-soft btn-sm px-3">Buscar</button>
                </form>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">Persona</th>
                            <th>Rol</th>
                            <th>Estado</th>
                            <th>2FA Correo</th>
                            <th>Turnos</th>
                            <th class="text-end pe-4">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $managedUser)
                            @php
                                $roleName = $managedUser->getRoleNames()->first() ?? 'user';
                                $roleEnum = \App\Enums\UserRole::tryFrom($roleName);
                                $initials = collect(explode(' ', trim($managedUser->name)))
                                    ->filter()
                                    ->take(2)
                                    ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                                    ->implode('') ?: 'U';
                            @endphp
                            <tr>
                                <td class="ps-4">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="tg-avatar" style="background: {{ $roleName === 'admin' ? '#1F2A44' : '#2F80ED' }};">{{ $initials }}</span>
                                        <div>
                                            <div class="fw-semibold lh-sm">{{ $managedUser->name }}</div>
                                            <div class="small text-secondary">{{ $managedUser->email }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="tg-pill {{ $roleName === 'admin' ? 'tg-pill-warning' : 'tg-pill-primary' }}">
                                        {{ $roleEnum?->label() ?? $roleName }}
                                    </span>
                                </td>
                                <td>
                                    @if ($managedUser->anonymized_at)
                                        <span class="tg-pill">Anonimizado</span>
                                    @elseif ($managedUser->is_active)
                                        <span class="tg-pill tg-pill-success">Activo</span>
                                    @else
                                        <span class="tg-pill tg-pill-danger">Pausado</span>
                                    @endif
                                </td>
                                <td class="small text-secondary">
                                    {{ $managedUser->two_factor_email_enabled ? 'Sí' : 'No' }}
                                </td>
                                <td class="small fw-semibold">{{ $managedUser->shifts_count }}</td>
                                <td class="text-end pe-4">
                                    <div class="d-inline-flex flex-wrap gap-1 justify-content-end">
                                        <a href="{{ route('users.edit', $managedUser) }}" class="btn btn-sm btn-soft">Editar</a>
                                        <a href="{{ route('backups.export-user', $managedUser) }}" data-no-loading class="btn btn-sm btn-soft">Copia</a>

                                        @can('delete', $managedUser)
                                            @if (! $managedUser->anonymized_at)
                                                <form method="POST" action="{{ route('users.anonymize', $managedUser) }}" data-confirm="¿Anonimizar los datos personales de {{ $managedUser->name }}? Conservará los registros sin información personal." data-confirm-title="Anonimizar por privacidad" data-confirm-btn="Anonimizar">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-outline-warning">Anonimizar</button>
                                                </form>
                                            @endif
                                            <form method="POST" action="{{ route('users.destroy', $managedUser) }}" data-confirm="¿Eliminar la cuenta de {{ $managedUser->name }} junto con todos sus turnos?" data-confirm-title="Eliminar cuenta" data-confirm-btn="Eliminar">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Borrar</button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-secondary py-5">Todavía no hay resultados para esa búsqueda.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($users->hasPages())
                <div class="card-footer bg-white border-top">{{ $users->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
