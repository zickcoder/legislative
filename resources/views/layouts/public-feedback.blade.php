<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Public Feedback Collection')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Inter:wght@400;500;600;700;800&family=IBM+Plex+Mono:wght@500;600&display=swap" rel="stylesheet">

   <link rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
      crossorigin="anonymous"
      referrerpolicy="no-referrer">

    <link rel="stylesheet" href="{{ asset('build/assets/app-D8gJ3E5Q.css') }}">
    <script type="module" src="{{ asset('build/assets/app-QyadR_Lo.js') }}"></script>


    @stack('head')
</head>
<body class="pf-body">
    <header class="pf-header">
        <div class="pf-shell pf-header-inner">
            <a href="{{ route('dashboard') }}" class="pf-brand" aria-label="Legislative Management System">
                <span class="pf-brand-mark"><i class="fa-solid fa-landmark-dome"></i></span>
                <span class="pf-brand-copy">
                    <span class="pf-brand-eyebrow">Sangguniang Panlungsod</span>
                    <span class="pf-brand-title">Legislative Management System</span>
                </span>
            </a>

            @auth
                <div class="pf-user" style="display:flex; align-items:center; gap:16px;">
                    <div style="display:flex; align-items:center; gap:10px;">
                        <div class="pf-user-meta">
                            <span class="pf-user-label">SIGNED IN</span>
                            <strong>{{ Auth::user()->name }}</strong>
                        </div>
                        <span class="pf-user-avatar">{{ strtoupper(substr(Auth::user()->name ?? 'U', 0, 1)) }}</span>
                    </div>

                    <form action="{{ route('logout') }}" method="POST" style="margin: 0;">
                        @csrf
                        <button type="submit" class="pf-action pf-action-danger" style="display:inline-flex; align-items:center; gap:6px; padding:6px 12px; font-size:12px; font-weight:600; border-radius:6px; text-decoration:none; cursor:pointer;" title="Sign out of your account">
                            <i class="fa-solid fa-arrow-right-from-bracket"></i>
                            <span>Logout</span>
                        </button>
                    </form>
                </div>
            @endauth
        </div>
    </header>

    <nav class="pf-module-nav" aria-label="Legislative system modules">
        <div class="pf-shell pf-module-nav-inner">
            @php
                $modules = [
                    ['number' => '01', 'label' => 'Hearing Scheduling', 'route' => 'hearings.index'],
                    ['number' => '02', 'label' => 'Stakeholder Registration', 'route' => 'stakeholders.index'],
                    ['number' => '03', 'label' => 'Attendance Tracking', 'route' => 'attendance.index'],
                    ['number' => '04', 'label' => 'Public Feedback', 'route' => 'public-feedback.index'],
                    ['number' => '05', 'label' => 'Issue Logging', 'route' => 'issue-logging.index'],
                    ['number' => '06', 'label' => 'Response & Actions', 'route' => 'response-actions.index'],
                    ['number' => '07', 'label' => 'Audit Logs', 'route' => 'audit-logs.index', 'super_admin_only' => true],
                    ['number' => '08', 'label' => 'Documents Archive', 'route' => 'documents.index'],
                ];
            @endphp

            @foreach ($modules as $module)
                @if(!empty($module['super_admin_only']) && auth()->user()?->role?->name !== 'super_admin')
                    @continue
                @endif
                <a href="{{ route($module['route']) }}"
                   class="pf-module-tab {{ request()->routeIs($module['route'] . '.*') ? 'is-active' : '' }}"
                   @if (request()->routeIs($module['route'] . '.*')) aria-current="page" @endif>
                    <span class="pf-module-number">{{ $module['number'] }}</span>
                    <span class="pf-module-label">{{ $module['label'] }}</span>
                </a>
            @endforeach
        </div>
    </nav>

    <main class="pf-main">
        <div class="pf-shell">
            @if (session('success'))
                <div class="pf-alert pf-alert-success" role="status">
                    <i class="fa-solid fa-circle-check"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if (session('error'))
                <div class="pf-alert pf-alert-error" role="alert">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <footer class="pf-footer">
        <div class="pf-shell">
            <span>© {{ now()->year }} Legislative Management System</span>
            <span>Public Feedback Collection Module</span>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
