@php
    $attendance = config('services.attendance.url');
    $reports    = config('services.reports.url');
    $lang       = app()->getLocale();
@endphp

<a href="{{ url('/student') }}" class="active">{{ __('dash.nav_dashboard') }}</a>
<a href="{{ $attendance }}/attendance/student?lang={{ $lang }}">{{ __('dash.nav_my_attendance') }}</a>
<a href="{{ $reports }}/reports?lang={{ $lang }}">{{ __('dash.nav_weekly_reports') }}</a>
<a href="{{ $reports }}/evaluations?lang={{ $lang }}">{{ __('dash.nav_evaluations') }}</a>