<x-app-layout>
    <x-slot name="header">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h1 class="h4 fw-bold mb-0">Personas</h1>
                <p class="small text-secondary mb-0">Gestiona las cuentas del equipo, sus permisos y sus copias individuales.</p>
            </div>
            <a href="{{ route('users.create') }}" class="btn btn-dark btn-sm px-3">Añadir persona</a>
        </div>
    </x-slot>

    <div class="container">
        <div class="card overflow-hidden">
            <div class="card-header py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex flex-wrap align-items-center gap-2 small text-secondary">
                    <span class="fw-semibold text-dark">{{ $users->total() }} {{ $users->total() === 1 ? 'cuenta' : 'cuentas' }}</span>
                    <span>·</span>
                    <span>Cada persona accede únicamente a su propio calendario.</span>
                </div>
                <form method="GET" action="{{ route('users.index') }}" class="d-flex gap-2">
                    <input type="search" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="Buscar nombre o correo...">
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
                            <th>2FA correo</th>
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
                                        <span class="tg-avatar" style="background: {{ $roleName === 'admin' ? '#1F2A44' : '#2F80ED' }}; color: #FFFFFF;">{{ $initials }}</span>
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
                                        <span class="tg-pill tg-pill-success">Activa</span>
                                    @else
                                        <span class="tg-pill tg-pill-danger">Pausada</span>
                                    @endif
                                </td>
                                <td class="small text-secondary">
                                    {{ $managedUser->two_factor_email_enabled ? 'Activo' : 'No' }}
                                </td>
                                <td class="small fw-semibold">{{ $managedUser->shifts_count }}</td>
                                <td class="text-end pe-4">
                                    <div class="d-inline-flex align-items-center gap-1 justify-content-end">
                                        <a href="{{ route('users.edit', $managedUser) }}" class="btn btn-sm btn-soft">Editar</a>
                                        <a href="{{ route('backups.export-user', $managedUser) }}" data-no-loading class="btn btn-sm btn-soft">Copia</a>

                                        @can('delete', $managedUser)
                                            <div class="dropdown">
                                                <button type="button" class="btn btn-sm btn-soft px-2" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Más opciones">
                                                    ⋯
                                                </button>
                                                <div class="dropdown-menu dropdown-menu-end tg-user-menu">
                                                    @if (! $managedUser->anonymized_at)
                                                        <form method="POST" action="{{ route('users.anonymize', $managedUser) }}" data-confirm="¿Anonimizar los datos personales de {{ $managedUser->name }}? Se conservarán los registros sin información personal." data-confirm-title="Anonimizar cuenta" data-confirm-btn="Anonimizar">
                                                            @csrf
                                                            <button type="submit" class="dropdown-item small py-2">Anonimizar datos</button>
                                                        </form>
                                                    @endif
                                                    <form method="POST" action="{{ route('users.destroy', $managedUser) }}" data-confirm="¿Eliminar la cuenta de {{ $managedUser->name }} junto con todos sus turnos?" data-confirm-title="Eliminar cuenta" data-confirm-btn="Eliminar">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="dropdown-item small py-2 text-danger">Eliminar cuenta</button>
                                                    </form>
                                                </div>
                                            </div>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-secondary py-5">No hay cuentas que coincidan con la búsqueda.</td></tr>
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
