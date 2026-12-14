<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <title>@yield('title') · Coop Tracker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap{{ app()->getLocale() == 'ar' ? '.rtl' : '' }}.min.css" rel="stylesheet">
    <link href="{{ asset('css/coop.css') }}" rel="stylesheet">
    <style>
        
        .sidebar { width: 220px; }
        .sidebar-logo img { filter: none; }
        .btn-primary {
            --bs-btn-bg: var(--accent);
            --bs-btn-border-color: var(--accent);
            --bs-btn-hover-bg: var(--navy);
            --bs-btn-hover-border-color: var(--navy);
        }
    </style>
</head>
<body>
<div class="d-flex">
    <nav class="sidebar vh-100 position-fixed">
        <div class="sidebar-logo mb-3 d-flex align-items-center gap-2">
            <img src="{{ asset('images/logo-mark-light.png') }}" alt="Coop Tracker">
            <span class="fw-bold" style="color: #fff; font-size: 20px;">Coop Tracker</span>
        </div>
        <ul class="nav nav-pills flex-column gap-1">
            <li class="nav-item"><a class="nav-link" href="{{ config('services.dashboard.url') }}/auth/callback?token={{ session('token') }}&lang={{ app()->getLocale() }}">{{ __('attendance.sidebar_dashboard') }}</a></li>
            @yield('sidebar-links')
        </ul>
    </nav>

    <div class="flex-grow-1 p-4" style="margin-inline-start: 220px;">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <p class="eyebrow mb-1">
                    @yield('eyebrow')
                    @if(session('user'))
                        · {{ session('user')['name'] }}
                    @endif
                </p>
                <h3 class="mb-0">@yield('title')</h3>
            </div>
            <div class="d-flex align-items-center gap-3">
                <a href="{{ route('lang.switch', app()->getLocale() === 'ar' ? 'en' : 'ar') }}"
                   class="btn-quiet px-3 text-decoration-none d-inline-flex align-items-center">
                    {{ app()->getLocale() === 'ar' ? 'EN' : 'العربية' }}
                </a>
                @if(session('user'))
                    <a href="/logout" class="btn-quiet px-3 text-decoration-none d-inline-flex align-items-center">
                        {{ __('attendance.sidebar_logout') }}
                    </a>
                @endif
            </div>
        </div>
        @yield('content')
    </div>
</div>
</body>
</html>
