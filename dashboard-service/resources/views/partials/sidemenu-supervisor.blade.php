@php
    $auth       = config('services.auth.url');
    $attendance = config('services.attendance.url');
    $reports    = config('services.reports.url');
    $lang       = app()->getLocale();
@endphp

<a href="{{ url('/supervisor') }}" class="active">{{ __('dash.nav_dashboard') }}</a>
<a href="{{ $auth }}/students?lang={{ $lang }}">{{ __('dash.nav_my_students') }}</a>
<a href="{{ $attendance }}/attendance/supervisor?lang={{ $lang }}">{{ __('dash.nav_attendance') }}</a>
<a href="{{ $reports }}/reports?lang={{ $lang }}">{{ __('dash.nav_weekly_reports') }}</a>
<a href="{{ $reports }}/evaluations?lang={{ $lang }}">{{ __('dash.nav_evaluations') }}</a>