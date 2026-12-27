<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'HR Management System') }} @yield('title')</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"
          crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet"
          crossorigin="anonymous">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body class="d-flex h-100">

<div class="wrapper d-flex min-vh-100">

    <!-- Mobile sidebar toggle (only visible on small screens) -->
    <button class="btn btn-primary d-md-none position-fixed" style="top: 1rem; left: 1rem; z-index: 1050;"
            onclick="toggleSidebar()">
        <i class="bi bi-list"></i> Menu
    </button>

    <!-- Sidebar navigation -->
    <nav id="sidebar" class="sidebar">
        <div class="sidebar-brand p-3 d-flex justify-content-between align-items-center">
            <span class="fw-bold">{{ config('app.name', 'HR Management System') }}</span>
            <button class="btn-close btn-close-white d-md-none" onclick="toggleSidebar()"></button>
        </div>
        <ul class="nav flex-column p-3 small">
            <li class="nav-item mb-2">
                <a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">
                    <i class="bi bi-house me-2"></i> Dashboard
                </a>
            </li>
            @can('viewAny', \App\Models\User::class)
            <li class="nav-item mb-2">
                <a class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}">
                    <i class="bi bi-people me-2"></i> Users
                </a>
            </li>
            @endcan
            @can('viewAny', \App\Models\Track::class)
            <li class="nav-item mb-2">
                <a class="nav-link {{ request()->routeIs('tracks.*') ? 'active' : '' }}" href="{{ route('tracks.index') }}">
                    <i class="bi bi-layout-sidebar me-2"></i> Tracks
                </a>
            </li>
            @endcan
            @can('viewAny', \App\Models\Session::class)
            <li class="nav-item mb-2">
                <a class="nav-link {{ request()->routeIs('sessions.*') ? 'active' : '' }}" href="{{ route('sessions.index') }}">
                    <i class="bi bi-calendar me-2"></i> Sessions
                </a>
            </li>
            @endcan
            @can('viewAny', \App\Models\MemberAdjustment::class)
            <li class="nav-item mb-2">
                <a class="nav-link {{ request()->routeIs('adjustments.*') ? 'active' : '' }}" href="{{ route('adjustments.index') }}">
                    <i class="bi bi-currency-dollar me-2"></i> Adjustments
                </a>
            </li>
            @endcan
            @can('viewAny', \App\Models\WarningRequest::class)
            <li class="nav-item mb-2">
                <a class="nav-link {{ request()->routeIs('warning_requests.*') ? 'active' : '' }}" href="{{ route('warning_requests.index') }}">
                    <i class="bi bi-exclamation-triangle me-2"></i> Warnings
                </a>
            </li>
            @endcan
            @can('viewAny', \App\Models\TerminationRequest::class)
            <li class="nav-item mb-2">
                <a class="nav-link {{ request()->routeIs('termination_requests.*') ? 'active' : '' }}" href="{{ route('termination_requests.index') }}">
                    <i class="bi bi-person-x me-2"></i> Terminations
                </a>
            </li>
            @endcan
            @can('viewAny', \App\Models\AuditLog::class)
            <li class="nav-item mb-2">
                <a class="nav-link {{ request()->routeIs('audit_logs.*') ? 'active' : '' }}" href="{{ route('audit_logs.index') }}">
                    <i class="bi bi-journal me-2"></i> Audit Log
                </a>
            </li>
            @endcan
            @can('viewAny', \App\Models\Meeting::class)
            <li class="nav-item mb-2">
                <a class="nav-link {{ request()->routeIs('meetings.*') ? 'active' : '' }}" href="{{ route('meetings.index') }}">
                    <i class="bi bi-calendar me-2"></i> Meetings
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
                        <span class="me-2 d-none d-md-inline">{{ auth()->user()->name }}</span>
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
<script>
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        sidebar.classList.toggle('sidebar-open');
    }

    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', function (event) {
        const sidebar = document.getElementById('sidebar');
        const toggleBtn = document.querySelector('.d-md-none');
        if (sidebar && sidebar.classList.contains('sidebar-open') &&
            !sidebar.contains(event.target) && !toggleBtn.contains(event.target)) {
            sidebar.classList.remove('sidebar-open');
        }
    });
</script>
@stack('scripts')
</body>
</html>
