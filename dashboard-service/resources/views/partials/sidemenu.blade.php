@php
    $auth    = config('services.auth.url');
    $reports = config('services.reports.url');
    $lang    = app()->getLocale();
@endphp

<a href="{{ url('/') }}" class="active">{{ __('dash.nav_dashboard') }}</a>
<a href="{{ $auth }}/companies?lang={{ $lang }}">{{ __('dash.nav_companies') }}</a>
<a href="{{ $auth }}/placements?lang={{ $lang }}">{{ __('dash.nav_placements') }}</a>
<a href="{{ $auth }}/students?lang={{ $lang }}">{{ __('dash.nav_my_students') }}</a>
<a href="{{ $auth }}/supervisors?lang={{ $lang }}">{{ __('dash.nav_supervisors') }}</a>
<a href="{{ $reports }}/reports?lang={{ $lang }}">{{ __('dash.nav_weekly_reports') }}</a>
<a href="{{ $reports }}/evaluations?lang={{ $lang }}">{{ __('dash.nav_evaluations') }}</a>