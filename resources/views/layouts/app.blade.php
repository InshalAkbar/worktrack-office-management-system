<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') | Worktrack</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Crect width='100' height='100' rx='24' fill='%23008060'/%3E%3Cpath d='M28 34l12 34 10-24 10 24 12-34' stroke='white' stroke-width='9' fill='none' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E">
    {{-- Apply the saved theme BEFORE the page paints (no white flash in dark mode) --}}
    <script>document.documentElement.setAttribute('data-bs-theme', localStorage.getItem('wt-theme') || 'light');</script>

    {{-- Libraries from CDN: Bootstrap 5, Bootstrap Icons, DataTables, AOS (scroll animations), SweetAlert2 --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://unpkg.com/aos@2.3.4/dist/aos.css" rel="stylesheet">
    {{-- Our own styles --}}
    <link href="{{ asset('css/worktrack.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
@php
    $me = auth()->user();
    $alerts = $navAlerts ?? [];

    // Items shown in the Ctrl+K command palette (depends on the role)
    $commands = [
        ['label' => 'Dashboard', 'url' => route($me->dashboardRoute()), 'icon' => 'bi-grid-1x2-fill', 'keywords' => 'home overview', 'hint' => 'Go to'],
        ['label' => $me->isEmployee() ? 'My Tasks' : 'Tasks', 'url' => route('tasks.index'), 'icon' => 'bi-list-check', 'keywords' => 'work board kanban', 'hint' => 'Go to'],
        ['label' => 'My Attendance', 'url' => route('attendance.my'), 'icon' => 'bi-clock-history', 'keywords' => 'check in check out', 'hint' => 'Go to'],
        ['label' => 'My Salary', 'url' => route('salaries.mine'), 'icon' => 'bi-wallet2', 'keywords' => 'payslip pay', 'hint' => 'Go to'],
        ['label' => 'My Profile', 'url' => route('profile.edit'), 'icon' => 'bi-person-circle', 'keywords' => 'password photo account', 'hint' => 'Go to'],
        ['label' => 'Toggle dark mode', 'action' => 'theme', 'icon' => 'bi-moon-stars-fill', 'keywords' => 'theme light dark night', 'hint' => 'Action'],
    ];
    if (! $me->isEmployee()) {
        $commands[] = ['label' => 'Assign a new task', 'url' => route('tasks.create'), 'icon' => 'bi-plus-circle-fill', 'keywords' => 'create task', 'hint' => 'Action'];
        $commands[] = ['label' => $me->isAdmin() ? 'Employees' : 'Team members', 'url' => route('employees.index'), 'icon' => 'bi-people-fill', 'keywords' => 'staff people team', 'hint' => 'Go to'];
        $commands[] = ['label' => 'Attendance sheet', 'url' => route('attendance.sheet'), 'icon' => 'bi-calendar-check-fill', 'keywords' => 'monthly team attendance', 'hint' => 'Go to'];
    }
    if ($me->isAdmin()) {
        $commands[] = ['label' => 'Add employee', 'url' => route('employees.create'), 'icon' => 'bi-person-plus-fill', 'keywords' => 'new staff hire', 'hint' => 'Action'];
        $commands[] = ['label' => 'Departments', 'url' => route('departments.index'), 'icon' => 'bi-building', 'keywords' => 'team group', 'hint' => 'Go to'];
        $commands[] = ['label' => 'Salaries', 'url' => route('salaries.index'), 'icon' => 'bi-cash-stack', 'keywords' => 'payroll payment', 'hint' => 'Go to'];
        $commands[] = ['label' => 'Reports', 'url' => route('reports.index'), 'icon' => 'bi-bar-chart-line-fill', 'keywords' => 'analytics stats', 'hint' => 'Go to'];
    }
@endphp

{{-- Page loader --}}
<div id="pageLoader"><div class="loader-logo"><i class="bi bi-diagram-3-fill"></i> Worktrack</div><div class="loader-bar"></div></div>

{{-- ================= SIDEBAR ================= --}}
<aside class="wt-sidebar">
    <a href="{{ route($me->dashboardRoute()) }}" class="wt-brand">
        <span class="logo-box"><i class="bi bi-diagram-3-fill"></i></span> Worktrack
    </a>

    <nav class="wt-nav">
        <div class="wt-nav-title">Main</div>
        <a href="{{ route($me->dashboardRoute()) }}" class="{{ request()->routeIs('*.dashboard') ? 'active' : '' }}">
            <i class="bi bi-grid-1x2-fill"></i> Dashboard
        </a>

        @if($me->isAdmin())
            <div class="wt-nav-title">Management</div>
            <a href="{{ route('employees.index') }}" class="{{ request()->routeIs('employees.*') ? 'active' : '' }}"><i class="bi bi-people-fill"></i> Employees</a>
            <a href="{{ route('departments.index') }}" class="{{ request()->routeIs('departments.*') ? 'active' : '' }}"><i class="bi bi-building"></i> Departments</a>
            <a href="{{ route('tasks.index') }}" class="{{ request()->routeIs('tasks.*') ? 'active' : '' }}"><i class="bi bi-list-check"></i> All Tasks</a>
            <a href="{{ route('attendance.sheet') }}" class="{{ request()->routeIs('attendance.sheet') ? 'active' : '' }}"><i class="bi bi-calendar-check-fill"></i> Attendance Sheet</a>
            <a href="{{ route('salaries.index') }}" class="{{ request()->routeIs('salaries.index') ? 'active' : '' }}"><i class="bi bi-cash-stack"></i> Salaries</a>
            <a href="{{ route('reports.index') }}" class="{{ request()->routeIs('reports.*') ? 'active' : '' }}"><i class="bi bi-bar-chart-line-fill"></i> Reports</a>
        @elseif($me->isManager())
            <div class="wt-nav-title">My Team</div>
            <a href="{{ route('employees.index') }}" class="{{ request()->routeIs('employees.*') ? 'active' : '' }}"><i class="bi bi-people-fill"></i> Team Members</a>
            <a href="{{ route('tasks.index') }}" class="{{ request()->routeIs('tasks.index', 'tasks.show', 'tasks.edit') ? 'active' : '' }}"><i class="bi bi-list-check"></i> Team Tasks</a>
            <a href="{{ route('tasks.create') }}" class="{{ request()->routeIs('tasks.create') ? 'active' : '' }}"><i class="bi bi-plus-circle-fill"></i> Assign Task</a>
            <a href="{{ route('attendance.sheet') }}" class="{{ request()->routeIs('attendance.sheet') ? 'active' : '' }}"><i class="bi bi-calendar-check-fill"></i> Team Attendance</a>
        @else
            <div class="wt-nav-title">My Work</div>
            <a href="{{ route('tasks.index') }}" class="{{ request()->routeIs('tasks.*') ? 'active' : '' }}"><i class="bi bi-list-check"></i> My Tasks</a>
        @endif

        <div class="wt-nav-title">Personal</div>
        <a href="{{ route('attendance.my') }}" class="{{ request()->routeIs('attendance.my') ? 'active' : '' }}"><i class="bi bi-clock-history"></i> My Attendance</a>
        <a href="{{ route('salaries.mine') }}" class="{{ request()->routeIs('salaries.mine') ? 'active' : '' }}"><i class="bi bi-wallet2"></i> My Salary</a>
        <a href="{{ route('profile.edit') }}" class="{{ request()->routeIs('profile.*') ? 'active' : '' }}"><i class="bi bi-person-circle"></i> My Profile</a>
    </nav>

    <div class="wt-side-user">
        @include('partials.avatar', ['user' => $me, 'size' => 40])
        <div class="flex-grow-1 overflow-hidden">
            <div class="name text-truncate">{{ $me->name }}</div>
            <div class="role">{{ $me->designation ?? $me->role }}</div>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="btn btn-sm text-secondary p-1 no-lock" title="Logout"><i class="bi bi-box-arrow-right fs-5"></i></button>
        </form>
    </div>
</aside>
<div class="wt-overlay"></div>

{{-- ================= MAIN ================= --}}
<div class="wt-main">
    <header class="wt-topbar">
        <button class="wt-toggle" id="sidebarToggle" type="button" aria-label="Toggle menu"><i class="bi bi-list"></i></button>
        <div class="fw-bold d-none d-md-block">@yield('title', 'Dashboard')</div>

        <div class="ms-auto d-flex align-items-center gap-3">
            <button class="search-btn d-none d-md-flex js-open-palette no-lock" type="button">
                <i class="bi bi-search"></i><span class="flex-grow-1 text-start small">Search...</span><kbd>Ctrl K</kbd>
            </button>
            <button class="wt-toggle js-open-palette d-md-none no-lock" type="button" aria-label="Search"><i class="bi bi-search"></i></button>

            <button class="wt-toggle no-lock" id="themeToggle" type="button" title="Dark / light mode"><i class="bi bi-moon-stars-fill"></i></button>

            <div class="dropdown">
                <button class="bell-btn {{ count($alerts) ? 'ring' : '' }} no-lock" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-label="Notifications">
                    <i class="bi bi-bell-fill"></i>@if(count($alerts))<span class="count">{{ count($alerts) }}</span>@endif
                </button>
                <div class="dropdown-menu dropdown-menu-end notif-menu shadow mt-2">
                    <div class="px-3 py-2 fw-bold border-bottom">Notifications</div>
                    @forelse($alerts as $a)
                        <a href="{{ $a['url'] }}" class="notif-item">
                            <span class="ni {{ $a['tone'] }}"><i class="bi {{ $a['icon'] }}"></i></span>
                            <div><div class="nt">{{ \Illuminate\Support\Str::limit($a['title'], 38) }}</div><div class="ns">{{ $a['text'] }}</div></div>
                        </a>
                    @empty
                        <div class="empty-state py-4"><i class="bi bi-bell-slash"></i>You are all caught up</div>
                    @endforelse
                </div>
            </div>

            <div class="wt-clock d-none d-lg-block">
                <div class="time" id="liveTime"></div>
                <div class="date" id="liveDate"></div>
            </div>
            <div class="dropdown">
                <button class="btn p-0 border-0 no-lock" data-bs-toggle="dropdown">
                    @include('partials.avatar', ['user' => $me, 'size' => 40])
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2">
                    <li class="px-3 py-2"><div class="fw-bold">{{ $me->name }}</div><div class="small text-muted">{{ $me->email }}</div></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person me-2"></i>My Profile</a></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">@csrf
                            <button class="dropdown-item text-danger no-lock"><i class="bi bi-box-arrow-right me-2"></i>Logout</button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </header>

    <main class="wt-content">
        @yield('content')
    </main>
</div>

{{-- Command palette (opens with Ctrl+K) --}}
<div id="cmdPalette">
    <div class="cmd-box">
        <input type="text" id="cmdInput" class="cmd-input" placeholder="Type to search pages and actions..." autocomplete="off">
        <div class="cmd-list" id="cmdList"></div>
        <div class="cmd-foot"><span><kbd>&uarr;</kbd> <kbd>&darr;</kbd> move</span><span><kbd>Enter</kbd> open</span><span><kbd>Esc</kbd> close</span></div>
    </div>
</div>

{{-- Scripts --}}
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="https://unpkg.com/aos@2.3.4/dist/aos.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.9.3/dist/confetti.browser.min.js"></script>
<script>
    // Flash messages from Laravel (success / error) -> shown as toasts by worktrack.js
    window.WT_FLASH = {
        success: @json(session('success')),
        error: @json(session('error')),
        confetti: @json(session('confetti')),
    };
    // Items for the Ctrl+K command palette
    window.WT_COMMANDS = @json($commands);
</script>
<script src="{{ asset('js/worktrack.js') }}"></script>
@stack('scripts')
</body>
</html>
