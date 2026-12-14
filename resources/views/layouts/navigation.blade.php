<nav class="navbar navbar-expand-lg navbar-dark navbar-turnoges shadow-sm sticky-top">
    <div class="container">
        <a class="navbar-brand d-inline-flex align-items-center gap-2 fw-bold fs-5 text-white py-1" href="{{ route('calendar.index') }}">
            <img src="{{ asset('brand/turnoges-icon.svg') }}" alt="Turnoges" width="34" height="34">
            <span>Turnoges</span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#main-navigation" aria-controls="main-navigation" aria-expanded="false" aria-label="Menú">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="main-navigation">
            <ul class="navbar-nav me-auto gap-lg-1 mt-2 mt-lg-0">
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('calendar.*') ? 'active' : '' }}" href="{{ route('calendar.index') }}">
                        Mi calendario
                    </a>
                </li>

                @role('admin')
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}">
                            Usuarios y roles
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('backups.*') ? 'active' : '' }}" href="{{ route('backups.index') }}">
                            Backups
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('audit.*') ? 'active' : '' }}" href="{{ route('audit.index') }}">
                            Auditoría RGPD
                        </a>
                    </li>
                @endrole
            </ul>

            <ul class="navbar-nav ms-lg-auto align-items-lg-center gap-2 pt-2 pt-lg-0 border-top border-lg-0 border-secondary">
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}" href="{{ route('profile.edit') }}">
                        {{ Auth::user()->name }}
                        <span class="badge ms-1" style="background-color: {{ Auth::user()->isAdmin() ? '#F5A623' : '#2F80ED' }}; color: {{ Auth::user()->isAdmin() ? '#1F2A44' : '#FFFFFF' }};">
                            {{ Auth::user()->isAdmin() ? 'Admin' : 'Usuario' }}
                        </span>
                    </a>
                </li>
                <li class="nav-item">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-light w-100 w-lg-auto">Salir</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</nav>
