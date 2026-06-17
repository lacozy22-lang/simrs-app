<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — SIMRS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="{{ asset('css/simrs.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body>

<div class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="sidebar-brand-icon"><i class="bi bi-hospital-fill"></i></div>
        <div class="sidebar-brand-text">
            <span class="fw-bold">SIMRS</span>
            <small class="d-block text-white-50" style="font-size:10px;line-height:1">Hospital Information System</small>
        </div>
    </div>

    <nav class="sidebar-nav mt-2">

        <x-sidebar-item route="dashboard" icon="bi-speedometer2" label="Dashboard" />

        @canany(['patients.view'])
        <div class="sidebar-section-title">Patient</div>
        <x-sidebar-item route="patients.index" icon="bi-people-fill" label="Patients" />
        @endcanany

        @canany(['queues.view', 'queues.create'])
        <div class="sidebar-section-title">Clinical</div>
        <x-sidebar-item route="queues.index"   icon="bi-list-ol"    label="Queue" />
        <x-sidebar-item route="queues.monitor" icon="bi-display"    label="Queue Monitor" />
        @endcanany

        @canany(['doctors.view'])
        <div class="sidebar-section-title">Doctors</div>
        <x-sidebar-item route="doctors.index" icon="bi-person-badge-fill" label="Doctors" />
        @endcanany

        @can('reports.view')
        <div class="sidebar-section-title">Reports</div>
        <x-sidebar-item route="reports.daily"     icon="bi-bar-chart-fill"          label="Daily Report" />
        <x-sidebar-item route="reports.patients"  icon="bi-person-lines-fill"        label="Patient Report" />
        <x-sidebar-item route="reports.diagnoses" icon="bi-clipboard2-pulse-fill"    label="Diagnosis Report" />
        @endcan

        @canany(['users.view', 'roles.view'])
        <div class="sidebar-section-title">Administration</div>
        @can('users.view')
        <x-sidebar-item route="users.index" icon="bi-shield-lock-fill" label="Users" />
        @endcan
        @can('roles.view')
        <x-sidebar-item route="roles.index" icon="bi-key-fill" label="Roles &amp; Permissions" />
        @endcan
        @endcanany

    </nav>

    <div class="sidebar-footer">
        <div class="d-flex align-items-center gap-2">
            <div class="sidebar-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div>
            <div class="overflow-hidden">
                <div class="text-white fw-medium text-truncate" style="font-size:13px">{{ auth()->user()->name }}</div>
                <div class="text-white-50 text-truncate" style="font-size:11px">{{ auth()->user()->roles->pluck('label')->implode(', ') }}</div>
            </div>
        </div>
        <form action="{{ route('logout') }}" method="POST" class="mt-2">
            @csrf
            <button type="submit" class="btn btn-sm w-100 text-white-50 border-0 text-start px-0 py-1" style="background:none;font-size:12px">
                <i class="bi bi-box-arrow-left me-1"></i> Sign out
            </button>
        </form>
    </div>
</div>

<div class="main-content" id="mainContent">

    <nav class="topbar">
        <button class="btn btn-link text-muted p-0 me-3" id="sidebarToggle">
            <i class="bi bi-list fs-5"></i>
        </button>
        <nav aria-label="breadcrumb" class="flex-grow-1">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                @yield('breadcrumb')
            </ol>
        </nav>
        <div class="d-flex align-items-center gap-3">
            <span class="text-muted small d-none d-md-inline">
                <i class="bi bi-calendar3 me-1"></i>{{ now()->format('D, d M Y') }}
            </span>
            <span class="badge bg-primary-subtle text-primary">
                {{ auth()->user()->roles->first()?->label ?? 'No Role' }}
            </span>
        </div>
    </nav>

    <div class="page-content">
        @if(session('success'))
            <x-alert type="success" :message="session('success')" :dismissible="true" />
        @endif
        @if(session('error'))
            <x-alert type="danger" :message="session('error')" :dismissible="true" />
        @endif
        @if(session('warning'))
            <x-alert type="warning" :message="session('warning')" :dismissible="true" />
        @endif

        @yield('content')
    </div>

    <footer class="page-footer">
        <span>SIMRS &copy; {{ date('Y') }} &mdash; Hospital Management Information System</span>
        <span class="text-muted">v1.0.0</span>
    </footer>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="{{ asset('js/simrs.js') }}"></script>
@stack('scripts')
</body>
</html>
