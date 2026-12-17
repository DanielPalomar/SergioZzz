<nav class="tg-segmented" aria-label="Secciones de administración">
    <a href="{{ route('system.general.index') }}" class="tg-segmented-link {{ request()->routeIs('system.general.*', 'system.smtp.*') ? 'is-active' : '' }}">
        Ajustes y correo
    </a>
    <a href="{{ route('backups.index') }}" class="tg-segmented-link {{ request()->routeIs('backups.*') ? 'is-active' : '' }}">
        Copias
    </a>
    <a href="{{ route('audit.index') }}" class="tg-segmented-link {{ request()->routeIs('audit.*') ? 'is-active' : '' }}">
        Actividad
    </a>
    <a href="{{ route('system.reset.index') }}" class="tg-segmented-link {{ request()->routeIs('system.reset.*') ? 'is-active' : '' }}">
        Reseteo
    </a>
</nav>
