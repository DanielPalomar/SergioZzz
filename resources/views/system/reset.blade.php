<x-app-layout>
    <x-slot name="header">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h1 class="h4 fw-bold mb-0">Reseteo del sistema</h1>
                <p class="small text-secondary mb-0">Vacía turnos de una cuenta, limpia todos los calendarios o reinicia los datos operativos.</p>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <x-admin-nav />
                <a href="{{ route('backups.export-full') }}" data-no-loading class="btn btn-soft btn-sm px-3">
                    Descargar copia
                </a>
            </div>
        </div>
    </x-slot>

    <div class="container">
        <div class="tg-metrics-bar mb-4">
            <div class="tg-metric-cell">
                <div class="tg-metric-label">Turnos guardados</div>
                <div class="tg-metric-value">{{ $shiftsCount }}</div>
            </div>
            <div class="tg-metric-cell">
                <div class="tg-metric-label">Cuentas totales</div>
                <div class="tg-metric-value">{{ $usersCount }}</div>
            </div>
            <div class="tg-metric-cell">
                <div class="tg-metric-label">Otras cuentas</div>
                <div class="tg-metric-value">{{ $nonAdminUsersCount }}</div>
            </div>
            <div class="tg-metric-cell">
                <div class="tg-metric-label">Registros de actividad</div>
                <div class="tg-metric-value">{{ $activityCount + $accessLogsCount }}</div>
            </div>
        </div>

        <section class="card">
            <div class="card-body p-4" x-data="{ scope: '{{ old('scope', 'all_shifts') }}' }">
                <div class="mb-3">
                    <h2 class="h5 fw-bold mb-1">Selecciona el alcance del reseteo</h2>
                    <p class="small text-secondary mb-0">
                        El borrado es permanente. Recomendamos descargar antes una copia completa en JSON.
                    </p>
                </div>

                <form
                    method="POST"
                    action="{{ route('system.reset.execute') }}"
                    data-confirm="Vas a borrar datos de Turnoges de forma irreversible. ¿Seguro que quieres continuar?"
                    data-confirm-title="Confirmar reseteo del sistema"
                    data-confirm-btn="Sí, resetear"
                    data-confirm-class="btn-danger"
                >
                    @csrf

                    <div class="d-grid gap-2 mb-4">
                        <label class="p-3 rounded-3 border d-flex align-items-start gap-3" style="cursor: pointer;" :class="scope === 'user_shifts' ? 'border-primary tg-subbox' : ''">
                            <input class="form-check-input mt-1" type="radio" name="scope" value="user_shifts" x-model="scope">
                            <div>
                                <div class="fw-semibold">Vaciar solo el calendario de una persona</div>
                                <div class="small text-secondary">Elimina únicamente los turnos del usuario seleccionado sin afectar a su cuenta ni al resto.</div>
                            </div>
                        </label>

                        <label class="p-3 rounded-3 border d-flex align-items-start gap-3" style="cursor: pointer;" :class="scope === 'all_shifts' ? 'border-primary tg-subbox' : ''">
                            <input class="form-check-input mt-1" type="radio" name="scope" value="all_shifts" x-model="scope">
                            <div>
                                <div class="fw-semibold">Vaciar todos los turnos (mantener cuentas)</div>
                                <div class="small text-secondary">Deja en blanco los calendarios de todos los usuarios conservando las cuentas y sus permisos.</div>
                            </div>
                        </label>

                        <label class="p-3 rounded-3 border d-flex align-items-start gap-3" style="cursor: pointer;" :class="scope === 'operational' ? 'border-danger bg-danger bg-opacity-10' : ''">
                            <input class="form-check-input mt-1" type="radio" name="scope" value="operational" x-model="scope">
                            <div>
                                <div class="fw-semibold text-danger">Vaciar turnos y eliminar cuentas de usuario</div>
                                <div class="small text-secondary">Elimina todos los turnos y todas las cuentas excepto tu cuenta de administrador.</div>
                            </div>
                        </label>

                        <label class="p-3 rounded-3 border d-flex align-items-start gap-3" style="cursor: pointer;" :class="scope === 'factory' ? 'border-danger bg-danger bg-opacity-10' : ''">
                            <input class="form-check-input mt-1" type="radio" name="scope" value="factory" x-model="scope">
                            <div>
                                <div class="fw-semibold text-danger">Reseteo de fábrica completo</div>
                                <div class="small text-secondary">Elimina turnos, otras cuentas, ajustes personalizados e historial de actividad, conservando tu acceso administrador.</div>
                            </div>
                        </label>
                    </div>

                    <div class="mb-3" x-show="scope === 'user_shifts'" x-cloak>
                        <label for="target_user_id" class="form-label small fw-semibold">Persona cuyo calendario se vaciará</label>
                        <select id="target_user_id" name="target_user_id" class="form-select @error('target_user_id') is-invalid @enderror">
                            <option value="">Selecciona una persona...</option>
                            @foreach ($users as $managedUser)
                                <option value="{{ $managedUser->id }}" @selected((string) old('target_user_id') === (string) $managedUser->id)>
                                    {{ $managedUser->name }} ({{ $managedUser->email }}) — {{ $managedUser->shifts_count }} turno(s)
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('target_user_id')" />
                    </div>

                    <div class="form-check mb-3" x-show="scope === 'all_shifts' || scope === 'operational'" x-cloak>
                        <input class="form-check-input" type="checkbox" value="1" id="clear_logs" name="clear_logs" @checked(old('clear_logs'))>
                        <label class="form-check-label small text-secondary" for="clear_logs">
                            Limpiar también los registros de actividad anteriores
                        </label>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="reset_password" class="form-label small fw-semibold">Tu contraseña actual</label>
                            <input id="reset_password" name="password" type="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="current-password">
                            <x-input-error :messages="$errors->get('password')" />
                        </div>
                        <div class="col-md-6">
                            <label for="reset_confirmation" class="form-label small fw-semibold">Escribe <code>RESETEAR</code> para confirmar</label>
                            <input id="reset_confirmation" name="confirmation" type="text" placeholder="RESETEAR" class="form-control font-monospace @error('confirmation') is-invalid @enderror" required autocomplete="off">
                            <x-input-error :messages="$errors->get('confirmation')" />
                        </div>
                    </div>

                    <button type="submit" class="btn btn-danger px-4">
                        Ejecutar reseteo
                    </button>
                </form>
            </div>
        </section>
    </div>
</x-app-layout>
