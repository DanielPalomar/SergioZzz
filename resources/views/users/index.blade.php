<x-app-layout>
    <x-slot name="header">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h1 class="h4 fw-bold mb-1">Gestión de usuarios y roles</h1>
                <p class="small text-secondary mb-0">Crea cuentas, asigna el rol de Administrador o Usuario, gestiona backups individuales o aplica anonimización RGPD.</p>
            </div>
            <a href="{{ route('users.create') }}" class="btn btn-dark btn-sm fw-semibold">+ Nuevo usuario</a>
        </div>
    </x-slot>

    <div class="container">
        {{-- Resumen de roles del sistema --}}
        <div class="row g-3 mb-4">
            @foreach ($roles as $role)
                <div class="col-12 col-md-6">
                    <div class="card shadow-sm h-100">
                        <div class="card-body py-3">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span class="fw-bold">{{ $role->label() }}</span>
                                <span class="badge font-monospace" style="background-color: {{ $role === \App\Enums\UserRole::ADMIN ? '#F5A623' : '#2F80ED' }}; color: {{ $role === \App\Enums\UserRole::ADMIN ? '#1F2A44' : '#FFFFFF' }};">
                                    {{ $role->value }}
                                </span>
                            </div>
                            <p class="small text-secondary mb-0">{{ $role->description() }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h2 class="h6 fw-bold mb-0">Usuarios registrados</h2>
                <form method="GET" action="{{ route('users.index') }}" class="d-flex gap-2">
                    <input type="search" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="Buscar por nombre o correo...">
                    <button type="submit" class="btn btn-outline-secondary btn-sm">Buscar</button>
                </form>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Usuario</th>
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
                            @endphp
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-semibold">{{ $managedUser->name }}</div>
                                    <div class="small text-secondary">{{ $managedUser->email }}</div>
                                </td>
                                <td>
                                    <span class="badge" style="background-color: {{ $roleName === 'admin' ? '#F5A623' : '#2F80ED' }}; color: {{ $roleName === 'admin' ? '#1F2A44' : '#FFFFFF' }};">
                                        {{ $roleEnum?->label() ?? $roleName }}
                                    </span>
                                </td>
                                <td>
                                    @if ($managedUser->anonymized_at)
                                        <span class="badge text-bg-secondary">Anonimizado RGPD</span>
                                    @elseif ($managedUser->is_active)
                                        <span class="badge text-bg-success">Activo</span>
                                    @else
                                        <span class="badge text-bg-danger">Inactivo</span>
                                    @endif
                                </td>
                                <td class="small">
                                    {{ $managedUser->two_factor_email_enabled ? 'Activado' : 'Desactivado' }}
                                </td>
                                <td><span class="badge text-bg-light border">{{ $managedUser->shifts_count }}</span></td>
                                <td class="text-end pe-4">
                                    <div class="d-inline-flex flex-wrap gap-1 justify-content-end">
                                        <a href="{{ route('users.edit', $managedUser) }}" class="btn btn-sm btn-outline-dark">Editar</a>
                                        <a href="{{ route('backups.export-user', $managedUser) }}" data-no-loading class="btn btn-sm btn-outline-primary">Backup</a>

                                        @can('delete', $managedUser)
                                            @if (! $managedUser->anonymized_at)
                                                <form method="POST" action="{{ route('users.anonymize', $managedUser) }}" data-confirm="¿Anonimizar los datos personales de {{ $managedUser->name }} conforme al derecho al olvido (RGPD)?" data-confirm-title="Anonimizar usuario (RGPD)" data-confirm-btn="Anonimizar">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-outline-warning">RGPD</button>
                                                </form>
                                            @endif
                                            <form method="POST" action="{{ route('users.destroy', $managedUser) }}" data-confirm="¿Eliminar permanentemente a {{ $managedUser->name }} y todos sus turnos?" data-confirm-title="Eliminar usuario" data-confirm-btn="Eliminar">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Borrar</button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-secondary py-4">No se encontraron usuarios.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($users->hasPages())
                <div class="card-footer bg-white">{{ $users->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
