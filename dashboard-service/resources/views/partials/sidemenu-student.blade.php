@php
    $auth = config('services.auth.url');
    $lang = app()->getLocale();
@endphp

<a href="{{ url('/') }}" class="active">{{ __('dash.nav_dashboard') }}</a>
<a href="{{ $auth }}/companies?lang={{ $lang }}">{{ __('dash.nav_companies') }}</a>
<a href="{{ $auth }}/placements?lang={{ $lang }}">{{ __('dash.nav_placements') }}</a>
<a href="{{ $auth }}/students?lang={{ $lang }}">{{ __('dash.nav_my_students') }}</a>
<a href="{{ $auth }}/supervisors?lang={{ $lang }}">{{ __('dash.nav_supervisors') }}</a>