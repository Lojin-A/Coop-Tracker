@php
  $locale = app()->getLocale();
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('title') · Coop Tracker</title>

  {{-- Same head as Jana's and Shahad's layouts --}}
  @if ($locale === 'ar')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
  @else
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
  @endif

  <link href="{{ asset('css/coop.css') }}" rel="stylesheet">
  <link href="{{ asset('css/app.css') }}" rel="stylesheet">
</head>
<body>

<div class="d-flex flex-wrap min-vh-100">

  <aside class="sidebar">
    {{-- Same logo block as the dashboard and auth services --}}
    <div class="d-flex align-items-center gap-2 px-2 pb-4">
      <img src="{{ asset('images/logo-mark-light.png') }}" alt="" width="40" height="40">
      <span class="fw-bold" style="font-size: 17px;">Coop Tracker</span>
    </div>

    @php
      $role  = session('user.role');
      $token = urlencode(session('token') ?? '');
      $auth  = config('services.auth_service.url');        // Jana (8001)
      $att   = config('services.attendance_service.url');  // Lojin (8002)
      $dash  = config('services.dashboard_service.url');   // Shahad (8000)
    @endphp

    <nav aria-label="Main">
      @if ($role)
        {{-- Teammates' pages: same hand-off pattern as Lojin's sidebar.
             ?lang= tells the other service which language the user chose here --}}
        <a href="{{ $dash }}/auth/callback?token={{ $token }}&lang={{ $locale }}">{{ __('reports.dashboard') }}</a>

        @if ($role === 'coordinator')
          <a href="{{ $auth }}/companies?lang={{ $locale }}">{{ __('reports.companies') }}</a>
          <a href="{{ $auth }}/placements?lang={{ $locale }}">{{ __('reports.placements') }}</a>
          <a href="{{ $auth }}/students?lang={{ $locale }}">{{ __('reports.students') }}</a>
          <a href="{{ $auth }}/supervisors?lang={{ $locale }}">{{ __('reports.supervisors') }}</a>
        @elseif ($role === 'supervisor')
          <a href="{{ $auth }}/placements?lang={{ $locale }}">{{ __('reports.my_students') }}</a>
          <a href="{{ $att }}/auth/callback?token={{ $token }}&lang={{ $locale }}">{{ __('reports.attendance') }}</a>
        @else
          <a href="{{ $auth }}/placements?lang={{ $locale }}">{{ __('reports.my_placement') }}</a>
          <a href="{{ $att }}/auth/callback?token={{ $token }}&lang={{ $locale }}">{{ __('reports.attendance') }}</a>
        @endif
      @endif

      {{-- My pages --}}
      <a href="/reports" class="{{ ($page ?? '') == 'reports' ? 'active' : '' }}">{{ __('reports.weekly_reports') }}</a>
      <a href="/evaluations" class="{{ ($page ?? '') == 'evaluations' ? 'active' : '' }}">{{ __('reports.evaluations') }}</a>
    </nav>
  </aside>

  <main class="main">
    {{-- Header like the other services: role · name and title on one side,
         page actions, language switcher and logout on the other --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
      <div>
        <p class="eyebrow mb-1">
          @yield('eyebrow')
          @if (session('user'))
            · {{ session('user.name') }}
          @endif
        </p>
        <h1 class="fw-bold mb-0" style="font-size: 28px;">@yield('title')</h1>
      </div>

      <div class="d-flex gap-2 align-items-center">
        @yield('actions')

        <a class="btn-quiet px-3 text-decoration-none d-inline-flex align-items-center"
           href="/lang/{{ $locale === 'ar' ? 'en' : 'ar' }}">{{ $locale === 'ar' ? 'EN' : 'العربية' }}</a>

        @if (session('user'))
          {{-- Logout must be a POST form with a CSRF token --}}
          <form method="POST" action="/logout" class="m-0">
            @csrf
            <button type="submit" class="btn-quiet px-3">{{ __('reports.logout') }}</button>
          </form>
        @endif
      </div>
    </div>

    @yield('content')
  </main>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
