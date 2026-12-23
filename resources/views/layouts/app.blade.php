<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'HR Management System') }} @yield('title')</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"
          crossorigin="anonymous">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body class="d-flex h-100">

<div class="wrapper d-flex min-vh-100">

    <!-- Sidebar navigation -->
    <nav id="sidebar" class="sidebar">
        <div class="sidebar-brand p-3">
            <span class="fw-bold">{{ config('app.name', 'HR Management System') }}</span>
        </div>
        <ul class="nav flex-column p-3 small">
            <li class="nav-item mb-2">
                <a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">
                    Dashboard
                </a>
            </li>
            @can('viewAny', \App\Models\User::class)
            <li class="nav-item mb-2">
                <a class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}">
                    Users
                </a>
            </li>
            @endcan
            @can('viewAny', \App\Models\Track::class)
            <li class="nav-item mb-2">
                <a class="nav-link {{ request()->routeIs('tracks.*') ? 'active' : '' }}" href="{{ route('tracks.index') }}">
                    Tracks
                </a>
            </li>
            @endcan
        </ul>
        <div class="p-3 mt-auto">
            <a class="nav-link d-flex align-items-center text-muted" href="{{ route('logout') }}" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                <i class="me-2 bi bi-box-arrow-right"></i> Logout
            </a>
            <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                @csrf
            </form>
        </div>
    </nav>

    <!-- Page content -->
    <div class="page-content flex-grow-1 d-flex flex-column">
        <nav class="navbar navbar-light bg-white border-bottom px-3">
            <div class="d-flex justify-content-between align-items-center w-100">
                <span class="navbar-brand me-auto fw-semibold">
                    {{ request()->route()->getName() ? ucfirst(str_replace('.', ' ', request()->route()->getName())) : '' }}
                </span>
                @auth
                <div class="dropdown">
                    <a class="d-flex align-items-center text-decoration-none dropdown-toggle" href="#" id="userMenu" data-bs-toggle="dropdown">
                        <span class="me-2">{{ auth()->user()->name }}</span>
                        <span class="badge bg-secondary">{{ auth()->user()->roleNames()[0] ?? 'User' }}</span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="{{ route('home') }}">Profile</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form class="d-inline" action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button class="dropdown-item text-danger" type="submit">Logout</button>
                            </form>
                        </li>
                    </ul>
                </div>
                @endauth
            </div>
        </nav>

        <main class="container flex-grow-1 py-4">
            @foreach (['error', 'warning', 'success', 'info', 'status'] as $type)
                @if (session($type))
                    <div class="alert alert-{{ $type === 'status' ? 'info' : $type }} alert-dismissible fade show">
                        {{ session($type) }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif
            @endforeach

            @yield('content')
        </main>
    </div>
</div>

<form id="logout-form-alt" action="{{ route('logout') }}" method="POST" class="d-none">
    @csrf
</form>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"
        crossorigin="anonymous"></script>
@stack('scripts')
</body>
</html>
