<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <title>Sign-in problem · Coop Tracker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap{{ app()->getLocale() == 'ar' ? '.rtl' : '' }}.min.css" rel="stylesheet">
    <link href="{{ asset('css/coop.css') }}" rel="stylesheet">
    <style>
        .btn-primary {
            --bs-btn-bg: var(--accent);
            --bs-btn-border-color: var(--accent);
            --bs-btn-hover-bg: var(--navy);
            --bs-btn-hover-border-color: var(--navy);
        }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center vh-100">
    <div class="text-center" style="max-width: 420px;">
        <h4 class="mb-3">Couldn't sign you in</h4>
        <p class="text-muted mb-4">
            We weren't able to verify your login with the Auth service.
            It might be offline or unreachable right now.
        </p>
        <a href="{{ route('login.retry') }}" class="btn btn-primary">Try again</a>
    </div>
</body>
</html>
