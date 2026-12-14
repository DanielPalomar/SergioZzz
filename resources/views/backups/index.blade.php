<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="h4 fw-bold mb-1">Copias de seguridad y restauración</h1>
            <p class="small text-secondary mb-0">Backups cifrados completos, exportación por usuario y restauración directa desde la web.</p>
        </div>
    </x-slot>

    <div class="container">
        <div class="row g-4 mb-4">
            {{-- Copia cifrada completa (Spatie Backup) --}}
            <div class="col-12 col-lg-6">
                <section class="card shadow-sm h-100 border-start border-4 border-primary">
                    <div class="card-body p-4 d-flex flex-column justify-content-between gap-3">
                        <div>
                            <h2 class="h5 fw-bold">Backup completo cifrado (ZIP)</h2>
                            <p class="small text-secondary mb-0">
                                Genera una copia íntegra de la base de datos y almacenamiento privado en un archivo ZIP cifrado con AES-256 mediante <code>spatie/laravel-backup</code>.
                            </p>
                            @unless ($encrypted)
                                <div class="alert alert-warning small mt-2 mb-0 py-2">
                                    Configura <code>BACKUP_ARCHIVE_PASSWORD</code> en <code>.env</code> para habilitar copias cifradas.
                                </div>
                            @endunless
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <form method="POST" action="{{ route('backups.create') }}">
                                @csrf
                                <button class="btn btn-dark" type="submit" @disabled(! $encrypted)>Crear backup cifrado</button>
                            </form>
                            <a href="{{ route('backups.export-full') }}" data-no-loading class="btn btn-outline-primary">
                                Descargar backup total (JSON)
                            </a>
                        </div>
                    </div>
                </section>
            </div>

            {{-- Restauración desde JSON --}}
            <div class="col-12 col-lg-6">
                <section class="card shadow-sm h-100 border-start border-4 border-success">
                    <div class="card-body p-4">
                        <h2 class="h5 fw-bold">Restaurar backup (Total o por Usuario)</h2>
                        <p class="small text-secondary mb-3">
                            Sube un archivo JSON generado por Turnoges para restaurar los usuarios y turnos incluidos de forma transaccional.
                        </p>
                        <form method="POST" action="{{ route('backups.restore') }}" enctype="multipart/form-data" data-confirm="¿Seguro que deseas restaurar esta copia de seguridad?" data-confirm-title="Restaurar backup" data-confirm-btn="Restaurar ahora" data-confirm-class="btn-success">
                            @csrf
                            <div class="mb-2">
                                <input type="file" name="backup_file" accept=".json,application/json" class="form-control form-control-sm" required>
                            </div>
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" value="1" id="replace_existing_shifts" name="replace_existing_shifts">
                                <label class="form-check-label small" for="replace_existing_shifts">
                                    Reemplazar todos los turnos previos de los usuarios incluidos en el archivo
                                </label>
                            </div>
                            <button type="submit" class="btn btn-success btn-sm fw-semibold">Subir y restaurar backup</button>
                        </form>
                    </div>
                </section>
            </div>
        </div>

        {{-- Backup individual por usuario --}}
        <section class="card shadow-sm mb-4">
            <div class="card-header bg-white py-3 px-4">
                <h2 class="h5 fw-bold mb-0">Backup individual por usuario</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Usuario</th>
                            <th>Correo</th>
                            <th>Turnos registrados</th>
                            <th class="text-end pe-4">Exportar</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $user)
                            <tr>
                                <td class="ps-4 fw-semibold">{{ $user->name }}</td>
                                <td class="text-secondary small">{{ $user->email }}</td>
                                <td><span class="badge text-bg-light border">{{ $user->shifts_count }}</span></td>
                                <td class="text-end pe-4">
                                    <a href="{{ route('backups.export-user', $user) }}" data-no-loading class="btn btn-sm btn-outline-dark">
                                        Backup JSON
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-secondary py-4">No hay usuarios registrados.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Historial de copias ZIP cifradas --}}
        <section class="card shadow-sm mb-4">
            <div class="card-header bg-white py-3 px-4">
                <h2 class="h5 fw-bold mb-0">Copias ZIP cifradas almacenadas</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Archivo</th>
                            <th>Fecha</th>
                            <th>Tamaño</th>
                            <th class="text-end pe-4">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($backups as $item)
                            <tr>
                                <td class="ps-4 font-monospace small">{{ $item['name'] }}</td>
                                <td class="small">{{ \Illuminate\Support\Carbon::createFromTimestamp($item['created_at'])->format('d/m/Y H:i') }}</td>
                                <td class="small">{{ number_format($item['size'] / 1048576, 2) }} MB</td>
                                <td class="text-end pe-4">
                                    <a href="{{ route('backups.download', $item['name']) }}" data-no-loading class="btn btn-sm btn-outline-primary">Descargar</a>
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
