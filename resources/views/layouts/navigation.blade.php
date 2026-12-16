@php
    $user = Auth::user();
    $cleanName = trim(str_ireplace('Turnoges', '', $user->name)) ?: trim($user->name);
    $firstName = explode(' ', $cleanName)[0] ?: $user->name;
    $initial = mb_strtoupper(mb_substr($firstName, 0, 1)) ?: 'U';
@endphp

<nav class="navbar navbar-expand-lg navbar-turnoges sticky-top py-2">
    <div class="container">
        <a class="navbar-brand d-inline-flex align-items-center gap-2 fw-bold fs-5 py-1" href="{{ route('calendar.index') }}">
            <img src="{{ asset('brand/turnoges-icon.svg') }}" alt="Turnoges" width="28" height="28">
            <span>Turnoges</span>
        </a>

        <div class="d-flex align-items-center gap-2 d-lg-none">
            <button type="button" class="tg-theme-btn" onclick="window.toggleTurnogesTheme()" title="Modo claro / oscuro" aria-label="Modo claro / oscuro">
                <span class="tg-theme-icon-sun">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
                </span>
                <span class="tg-theme-icon-moon">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                </span>
            </button>
            <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#main-navigation" aria-controls="main-navigation" aria-expanded="false" aria-label="Menú">
                <span class="navbar-toggler-icon"></span>
            </button>
        </div>

        <div class="collapse navbar-collapse" id="main-navigation">
            <ul class="navbar-nav me-auto gap-1 mt-2 mt-lg-0 ms-lg-3">
                <li class="nav-item">
                    <a class="nav-link d-inline-flex align-items-center gap-2 {{ request()->routeIs('calendar.*') ? 'active' : '' }}" href="{{ route('calendar.index') }}">
                        <span>Calendario</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link d-inline-flex align-items-center gap-2 {{ request()->routeIs('reports.*') ? 'active' : '' }}" href="{{ route('reports.index') }}">
                        <span>Informes</span>
                    </a>
                </li>

                @role('admin')
                    <li class="nav-item">
                        <a class="nav-link d-inline-flex align-items-center gap-2 {{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}">
                            <span>Personas</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link d-inline-flex align-items-center gap-2 {{ request()->routeIs('backups.*') ? 'active' : '' }}" href="{{ route('backups.index') }}">
                            <span>Copias</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link d-inline-flex align-items-center gap-2 {{ request()->routeIs('audit.*') ? 'active' : '' }}" href="{{ route('audit.index') }}">
                            <span>Actividad</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link d-inline-flex align-items-center gap-2 {{ request()->routeIs('system.*') ? 'active' : '' }}" href="{{ route('system.general.index') }}">
                            <span>Ajustes</span>
                        </a>
                    </li>
                @endrole
            </ul>

            <ul class="navbar-nav ms-lg-auto align-items-lg-center gap-2 pt-2 pt-lg-0 mt-2 mt-lg-0 border-top border-lg-0">
                <li class="nav-item d-none d-lg-block">
                    <button type="button" class="tg-theme-btn" onclick="window.toggleTurnogesTheme()" title="Cambiar modo claro / oscuro" aria-label="Cambiar modo claro / oscuro">
                        <span class="tg-theme-icon-sun">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
                        </span>
                        <span class="tg-theme-icon-moon">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                        </span>
                    </button>
                </li>
                <li class="nav-item dropdown">
                    <button class="tg-user-chip dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="tg-avatar">{{ $initial }}</span>
                        <span class="fw-medium">{{ $firstName }}</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end tg-user-menu shadow-sm mt-2">
                        <li class="px-3 py-2 border-bottom">
                            <div class="fw-semibold small text-truncate">{{ $cleanName }}</div>
                            <div class="text-secondary" style="font-size: 0.76rem;">{{ $user->email }}</div>
                        </li>
                        <li class="pt-1">
                            <a class="dropdown-item small py-2" href="{{ route('profile.edit') }}">
                                Mi cuenta y privacidad
                            </a>
                        </li>
                        @role('admin')
                            <li>
                                <a class="dropdown-item small py-2" href="{{ route('system.general.index') }}">
                                    Ajustes del sistema
                                </a>
                            </li>
                        @endrole
                        <li><hr class="dropdown-divider my-1"></li>
                        <li class="pb-1">
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item small py-2 text-danger">
                                    Cerrar sesión
                                </button>
                            </form>
                        </li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>
