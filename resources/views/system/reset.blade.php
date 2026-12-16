<x-app-layout>
    <x-slot name="header">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h1 class="h4 fw-bold mb-0">Reseteo del sistema</h1>
                <p class="small text-secondary mb-0">Limpia turnos, reinicia cuentas o deja la aplicación lista para empezar de cero.</p>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <div class="d-inline-flex p-1 rounded-pill tg-subbox gap-1">
                    <a href="{{ route('system.general.index') }}" class="btn btn-sm btn-pill btn-link text-secondary text-decoration-none px-3">General y BD</a>
                    <a href="{{ route('system.smtp.index') }}" class="btn btn-sm btn-pill btn-link text-secondary text-decoration-none px-3">Correo SMTP</a>
                    <a href="{{ route('system.reset.index') }}" class="btn btn-sm btn-pill btn-dark px-3">Reseteo</a>
                </div>
                <a href="{{ route('backups.export-full') }}" data-no-loading class="btn btn-soft btn-sm px-3">
                    Copia antes
                </a>
            </div>
        </div>
    </x-slot>

    <div class="container">
        {{-- Estado actual del sistema --}}
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="card h-100">
                    <div class="card-body py-3">
                        <div class="small text-secondary">Turnos guardados</div>
                        <div class="h3 fw-bold mb-0 mt-1">{{ $shiftsCount }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card h-100">
                    <div class="card-body py-3">
                        <div class="small text-secondary">Cuentas totales</div>
                        <div class="h3 fw-bold mb-0 mt-1">{{ $usersCount }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card h-100">
                    <div class="card-body py-3">
                        <div class="small text-secondary">Otras cuentas</div>
                        <div class="h3 fw-bold mb-0 mt-1">{{ $nonAdminUsersCount }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card h-100">
                    <div class="card-body py-3">
                        <div class="small text-secondary">Registros de actividad</div>
                        <div class="h3 fw-bold mb-0 mt-1">{{ $activityCount + $accessLogsCount }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-12 col-lg-8">
                <section class="card">
                    <div class="card-body p-4" x-data="{ scope: '{{ old('scope', 'all_shifts') }}' }">
                        <div class="mb-3">
                            <span class="tg-pill tg-pill-danger mb-2">Zona delicada</span>
                            <h2 class="h5 fw-bold mb-1">Elige qué quieres resetear</h2>
                            <p class="small text-secondary mb-0">
                                Esta acción no se puede deshacer. Te recomendamos descargar una copia de seguridad total antes de continuar.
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
                                <label class="p-3 rounded-3 border d-flex align-items-start gap-3" style="cursor: pointer;" :class="scope === 'user_shifts' ? 'border-primary bg-light' : ''">
                                    <input class="form-check-input mt-1" type="radio" name="scope" value="user_shifts" x-model="scope">
                                    <div>
                                        <div class="fw-semibold">Vaciar solo el calendario de una persona</div>
                                        <div class="small text-secondary">Elimina únicamente los turnos del usuario que selecciones, sin tocar su cuenta ni al resto del equipo.</div>
                                    </div>
                                </label>

                                <label class="p-3 rounded-3 border d-flex align-items-start gap-3" style="cursor: pointer;" :class="scope === 'all_shifts' ? 'border-primary bg-light' : ''">
                                    <input class="form-check-input mt-1" type="radio" name="scope" value="all_shifts" x-model="scope">
                                    <div>
                                        <div class="fw-semibold">Vaciar todos los turnos (mantener usuarios)</div>
                                        <div class="small text-secondary">Deja en blanco los calendarios de todas las cuentas, conservando los usuarios y sus roles.</div>
                                    </div>
                                </label>

                                <label class="p-3 rounded-3 border d-flex align-items-start gap-3" style="cursor: pointer;" :class="scope === 'operational' ? 'border-danger bg-danger bg-opacity-10' : ''">
                                    <input class="form-check-input mt-1" type="radio" name="scope" value="operational" x-model="scope">
                                    <div>
                                        <div class="fw-semibold text-danger">Vaciar turnos y eliminar usuarios (reseteo operativo)</div>
                                        <div class="small text-secondary">Elimina todos los turnos y todas las cuentas excepto la tuya de administrador.</div>
                                    </div>
                                </label>

                                <label class="p-3 rounded-3 border d-flex align-items-start gap-3" style="cursor: pointer;" :class="scope === 'factory' ? 'border-danger bg-danger bg-opacity-10' : ''">
                                    <input class="form-check-input mt-1" type="radio" name="scope" value="factory" x-model="scope">
                                    <div>
                                        <div class="fw-semibold text-danger">Reseteo de fábrica completo</div>
                                        <div class="small text-secondary">Elimina turnos, otras cuentas, ajustes personalizados e historial de actividad/accesos para volver a empezar limpio conservando tu cuenta administradora.</div>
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
                                    Limpiar también los registros de actividad antiguos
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

            <div class="col-12 col-lg-4">
                <section class="card mb-3">
                    <div class="card-body p-4">
                        <h2 class="h6 fw-bold mb-2">Antes de resetear</h2>
                        <ul class="small text-secondary ps-3 mb-3 lh-lg">
                            <li>Descarga una copia total JSON desde <strong>Copias</strong> para poder restaurar todo si cambias de opinión.</li>
                            <li>Tu cuenta administradora actual (<strong>{{ Auth::user()->email }}</strong>) siempre se conserva para que no pierdas el acceso.</li>
                            <li>Si solo quieres limpiar <strong>tu propio calendario</strong>, puedes hacerlo también desde <a href="{{ route('profile.edit') }}">tu perfil</a>.</li>
                        </ul>
                        <a href="{{ route('backups.index') }}" class="btn btn-soft btn-sm w-100">Ir a copias de seguridad</a>
                    </div>
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
