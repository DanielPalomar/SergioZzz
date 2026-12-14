@php
    $user = Auth::user();
    $initials = collect(explode(' ', trim($user->name)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('') ?: 'U';
@endphp

<nav class="navbar navbar-expand-lg navbar-light navbar-turnoges sticky-top py-2">
    <div class="container">
        <a class="navbar-brand d-inline-flex align-items-center gap-2 fw-bold fs-5 py-1" href="{{ route('calendar.index') }}">
            <img src="{{ asset('brand/turnoges-icon.svg') }}" alt="Turnoges" width="32" height="32">
            <span>Turnoges</span>
        </a>

        <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#main-navigation" aria-controls="main-navigation" aria-expanded="false" aria-label="Menú">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="main-navigation">
            <ul class="navbar-nav me-auto gap-1 mt-2 mt-lg-0 ms-lg-3">
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('calendar.*') ? 'active' : '' }}" href="{{ route('calendar.index') }}">
                        Calendario
                    </a>
                </li>

                @role('admin')
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}">
                            Equipo
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('backups.*') ? 'active' : '' }}" href="{{ route('backups.index') }}">
                            Copias
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('audit.*') ? 'active' : '' }}" href="{{ route('audit.index') }}">
                            Actividad
                        </a>
                    </li>
                @endrole
            </ul>

            <ul class="navbar-nav ms-lg-auto align-items-lg-center gap-2 pt-2 pt-lg-0 mt-2 mt-lg-0 border-top border-lg-0">
                <li class="nav-item">
                    <a class="nav-link d-inline-flex align-items-center gap-2 py-1 px-2 {{ request()->routeIs('profile.*') ? 'active' : '' }}" href="{{ route('profile.edit') }}">
                        <span class="tg-avatar">{{ $initials }}</span>
                        <span class="fw-medium">{{ $user->name }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-soft px-3 w-100 w-lg-auto">Salir</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</nav>
