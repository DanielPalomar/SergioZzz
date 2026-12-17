<x-app-layout>
    <x-slot name="header">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h1 class="h4 fw-bold mb-0">Copias de seguridad</h1>
                <p class="small text-secondary mb-0">Guarda un respaldo completo o por persona y restáuralo cuando lo necesites.</p>
            </div>
            <x-admin-nav />
        </div>
    </x-slot>

    <div class="container">
        <div class="row g-4 mb-4">
            {{-- Crear copia --}}
            <div class="col-12 col-lg-6">
                <section class="card h-100">
                    <div class="card-body p-4 d-flex flex-column justify-content-between gap-3">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <h2 class="h5 fw-bold mb-0">
                                    Hacer una copia ahora
                                    <x-info-tip text="La copia cifrada genera un ZIP protegido con AES-256 en el servidor; la copia JSON descarga usuarios y turnos para restaurar desde la web." />
                                </h2>
                                <span class="tg-pill {{ $encrypted ? 'tg-pill-success' : 'tg-pill-warning' }}">
                                    {{ $encrypted ? 'Cifrado listo' : 'Sin clave ZIP' }}
                                </span>
                            </div>
                            <p class="small text-secondary mb-0">
                                Puedes guardar una copia cifrada completa en el servidor o descargar un archivo JSON con todos los usuarios y sus turnos para tenerlo a mano.
                            </p>
                            @unless ($encrypted)
                                <p class="small text-warning mt-2 mb-0">
                                    Añade <code>BACKUP_ARCHIVE_PASSWORD</code> en la configuración para habilitar las copias ZIP cifradas.
                                </p>
                            @endunless
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <form method="POST" action="{{ route('backups.create') }}">
                                @csrf
                                <button class="btn btn-dark btn-sm px-3" type="submit" @disabled(! $encrypted)>Crear copia cifrada</button>
                            </form>
                            <a href="{{ route('backups.export-full') }}" data-no-loading class="btn btn-soft btn-sm px-3">
                                Descargar todo (JSON)
                            </a>
                        </div>
                    </div>
                </section>
            </div>

            {{-- Restaurar --}}
            <div class="col-12 col-lg-6">
                <section class="card h-100">
                    <div class="card-body p-4">
                        <h2 class="h5 fw-bold mb-1">
                            Restaurar desde archivo
                            <x-info-tip text="Sube un backup JSON total o de un usuario concreto. Por seguridad, nunca crea nuevos administradores desde un archivo externo." />
                        </h2>
                        <p class="small text-secondary mb-3">
                            Sube una copia JSON (completa o de una sola persona) y recuperaremos sus turnos de forma segura.
                        </p>
                        <form method="POST" action="{{ route('backups.restore') }}" enctype="multipart/form-data" data-confirm="¿Quieres restaurar los datos de esta copia ahora?" data-confirm-title="Restaurar copia" data-confirm-btn="Restaurar" data-confirm-class="btn-dark">
                            @csrf
                            <div class="mb-2">
                                <input type="file" name="backup_file" accept=".json,application/json" class="form-control form-control-sm" required>
                            </div>
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" value="1" id="replace_existing_shifts" name="replace_existing_shifts">
                                <label class="form-check-label small text-secondary" for="replace_existing_shifts">
                                    Sustituir los turnos actuales de las personas incluidas en el archivo
                                </label>
                            </div>
                            <button type="submit" class="btn btn-dark btn-sm px-3">Subir y restaurar</button>
                        </form>
                    </div>
                </section>
            </div>
        </div>

        {{-- Copia por persona --}}
        <section class="card mb-4 overflow-hidden">
            <div class="card-header py-3 px-4">
                <h2 class="h6 fw-bold mb-0">
                    Copia individual por persona
                    <x-info-tip text="Descarga únicamente los datos y turnos de un usuario concreto en formato JSON." />
                </h2>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">Persona</th>
                            <th>Correo</th>
                            <th>Turnos</th>
                            <th class="text-end pe-4"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $user)
                            <tr>
                                <td class="ps-4 fw-semibold">{{ $user->name }}</td>
                                <td class="text-secondary small">{{ $user->email }}</td>
                                <td class="small fw-semibold">{{ $user->shifts_count }}</td>
                                <td class="text-end pe-4">
                                    <a href="{{ route('backups.export-user', $user) }}" data-no-loading class="btn btn-sm btn-soft">
                                        Descargar copia
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-secondary py-4">Aún no hay usuarios registrados.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Copias cifradas guardadas --}}
        <section class="card mb-4 overflow-hidden">
            <div class="card-header py-3 px-4">
                <h2 class="h6 fw-bold mb-0">Copias cifradas guardadas en el servidor</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">Archivo</th>
                            <th>Creada</th>
                            <th>Tamaño</th>
                            <th class="text-end pe-4"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($backups as $item)
                            <tr>
                                <td class="ps-4 font-monospace small">{{ $item['name'] }}</td>
                                <td class="small text-secondary">{{ \Illuminate\Support\Carbon::createFromTimestamp($item['created_at'])->format('d/m/Y H:i') }}</td>
                                <td class="small text-secondary">{{ number_format($item['size'] / 1048576, 2) }} MB</td>
                                <td class="text-end pe-4">
                                    <a href="{{ route('backups.download', $item['name']) }}" data-no-loading class="btn btn-sm btn-soft">Descargar</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-secondary py-4">Todavía no hay copias ZIP almacenadas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>
