@php
    $locale = app()->getLocale();
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · Coop Tracker</title>

    @if ($locale === 'ar')
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
        <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    @else
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    @endif

    <link href="{{ asset('css/coop.css') }}" rel="stylesheet">
</head>
<body>

    <div class="d-flex flex-wrap min-vh-100">

        <nav class="sidebar" aria-label="Main">

            <div class="d-flex align-items-center gap-2 px-2 pb-4">
                <img src="{{ asset('images/logo-mark-light.png') }}" alt="" width="40" height="40">
                <span class="fw-bold" style="font-size: 17px;">Coop Tracker</span>
            </div>

            @yield('sidebar')
        </nav>

        <main class="main">

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div>
                    <p class="eyebrow mb-1">
                        @yield('role')
                        @if (session('user'))
                            · {{ session('user')['name'] }}
                        @endif
                    </p>
                    <h1 class="fw-bold mb-0" style="font-size: 28px;">@yield('title')</h1>
                </div>

                <div class="d-flex gap-2 align-items-center">
                    @yield('actions')

                    <a class="btn-quiet px-3 text-decoration-none d-inline-flex align-items-center"
                       href="{{ url('/lang/' . ($locale === 'ar' ? 'en' : 'ar')) }}">
                        {{ $locale === 'ar' ? 'EN' : 'العربية' }}
                    </a>

                    <a class="btn-quiet px-3 text-decoration-none d-inline-flex align-items-center"
                       href="{{ url('/logout') }}">{{ __('dash.logout') }}</a>
                </div>
            </div>

            @yield('content')
        </main>

    </div>

</body>
</html>