<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Coop Tracker')</title>
    <link rel="icon" href="{{ asset('images/logo.png') }}">

    {{-- Load the RTL build of Bootstrap when the locale is Arabic --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap{{ app()->getLocale() === 'ar' ? '.rtl' : '' }}.min.css" rel="stylesheet">

    {{-- Arabic font used by the shared theme in RTL mode --}}
    @if (app()->getLocale() === 'ar')
        <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    @endif

    {{-- Shared team theme: must be loaded after Bootstrap so it overrides it --}}
    <link href="{{ asset('css/coop.css') }}" rel="stylesheet">
</head>
<body>
{{-- Accessibility: lets keyboard users jump straight to the main content --}}
<a href="#main" class="visually-hidden-focusable">{{ __('messages.skip') }}</a>

{{-- Every page that uses this layout is behind the auth middleware, so a user always exists --}}
@php $role = auth()->user()->role; @endphp

<div class="d-flex flex-wrap min-vh-100">

    {{-- Sidebar: menu items depend on the user's role --}}
    <aside class="sidebar">
        {{-- Same logo block as the dashboard service --}}
        <div class="d-flex align-items-center gap-2 px-2 pb-4">
            <img src="{{ asset('images/logo.png') }}" alt="" width="40" height="40">
            <span class="fw-bold" style="font-size: 17px;">Coop Tracker</span>
        </div>

        @php
            // Each link goes through our login so the other service receives a token at its /auth/callback,
            // plus ?lang= so it opens in the same language the user chose here
            $dashboardLink  = '/login?redirect=' . urlencode(config('services.coop.dashboard_url') . '/auth/callback?lang=' . app()->getLocale());
            $attendanceLink = '/login?redirect=' . urlencode(config('services.coop.attendance_url') . '/auth/callback?lang=' . app()->getLocale());
            $reportsLink    = '/login?redirect=' . urlencode(config('services.coop.reports_url') . '/auth/callback?lang=' . app()->getLocale());
        @endphp

        <nav aria-label="{{ __('messages.nav_label') }}">
            {{-- Dashboard service (Shahad): goes through our login so it receives a token --}}
            <a href="{{ $dashboardLink }}">{{ __('messages.dashboard') }}</a>
            @if ($role === 'coordinator')
                <a href="/companies" class="{{ request()->is('companies*') ? 'active' : '' }}">{{ __('messages.companies') }}</a>
                <a href="/placements" class="{{ request()->is('placements*') ? 'active' : '' }}">{{ __('messages.placements') }}</a>
                <a href="/students" class="{{ request()->is('students*') ? 'active' : '' }}">{{ __('messages.my_students') }}</a>
                <a href="/supervisors" class="{{ request()->is('supervisors*') ? 'active' : '' }}">{{ __('messages.supervisors') }}</a>
                {{-- Same report and evaluation links as the supervisor --}}
                <a href="{{ $reportsLink }}">{{ __('messages.weekly_reports') }}</a>
                <a href="{{ $reportsLink }}">{{ __('messages.evaluations') }}</a>
            @elseif ($role === 'supervisor')
                <a href="/placements" class="{{ request()->is('placements*') ? 'active' : '' }}">{{ __('messages.my_students') }}</a>
                {{-- Other services: each link goes through our login so the service receives a token
                     at its /auth/callback, then sends the user to the right page for their role --}}
                <a href="{{ $attendanceLink }}">{{ __('messages.attendance') }}</a>
                <a href="{{ $reportsLink }}">{{ __('messages.weekly_reports') }}</a>
                <a href="{{ $reportsLink }}">{{ __('messages.evaluations') }}</a>
            @else
                <a href="/placements" class="{{ request()->is('placements*') ? 'active' : '' }}">{{ __('messages.my_placement') }}</a>
                {{-- Same hand-off links for the student --}}
                <a href="{{ $attendanceLink }}">{{ __('messages.my_attendance') }}</a>
                <a href="{{ $reportsLink }}">{{ __('messages.weekly_reports') }}</a>
                <a href="{{ $reportsLink }}">{{ __('messages.my_evaluation') }}</a>
            @endif
        </nav>
    </aside>

    <main id="main" class="main">
        {{-- Header like the dashboard service: role · name and page title on one side,
             page actions, language switcher and logout on the other --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <p class="eyebrow mb-1">{{ __('messages.role_' . $role) }} · {{ auth()->user()->name }}</p>
                <h1 class="fw-bold mb-0" style="font-size: 28px;">@yield('title')</h1>
            </div>

            <div class="d-flex gap-2 align-items-center">
                @yield('actions')

                <a class="btn-quiet px-3 text-decoration-none d-inline-flex align-items-center"
                   href="/lang/{{ app()->getLocale() === 'ar' ? 'en' : 'ar' }}">{{ app()->getLocale() === 'ar' ? 'EN' : 'العربية' }}</a>

                {{-- Logout link: goes to our GET /logout (the same route the other services use).
                     It needs no CSRF token, so it cannot fail with 419 Page Expired --}}
                <a href="/logout" class="btn-quiet px-3 text-decoration-none d-inline-flex align-items-center">{{ __('messages.logout') }}</a>
            </div>
        </div>

        {{-- Flash messages set by the controllers --}}
        @if (session('success'))
            <div class="alert alert-success py-2">{{ __(session('success')) }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger py-2">{{ __(session('error')) }}</div>
        @endif

        @yield('content')
    </main>
</div>
</body>
</html>