<div class="d-inline-flex flex-wrap p-1 rounded-pill tg-subbox gap-1">
    <a href="{{ route('system.general.index') }}" class="btn btn-sm btn-pill px-3 {{ request()->routeIs('system.general.*', 'system.smtp.*') ? 'btn-dark' : 'btn-link text-secondary text-decoration-none' }}">
        Ajustes y correo
    </a>
    <a href="{{ route('backups.index') }}" class="btn btn-sm btn-pill px-3 {{ request()->routeIs('backups.*') ? 'btn-dark' : 'btn-link text-secondary text-decoration-none' }}">
        Copias
    </a>
    <a href="{{ route('audit.index') }}" class="btn btn-sm btn-pill px-3 {{ request()->routeIs('audit.*') ? 'btn-dark' : 'btn-link text-secondary text-decoration-none' }}">
        Actividad
    </a>
    <a href="{{ route('system.reset.index') }}" class="btn btn-sm btn-pill px-3 {{ request()->routeIs('system.reset.*') ? 'btn-dark' : 'btn-link text-secondary text-decoration-none' }}">
        Reseteo
    </a>
</div>
