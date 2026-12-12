@php
    $auth = config('services.auth.url');
@endphp

<a href="{{ url('/') }}" class="active">{{ __('dash.nav_dashboard') }}</a>
<a href="{{ $auth }}/companies">{{ __('dash.nav_companies') }}</a>
<a href="{{ $auth }}/placements">{{ __('dash.nav_placements') }}</a>
<a href="{{ $auth }}/students">{{ __('dash.nav_my_students') }}</a>
<a href="{{ $auth }}/supervisors">{{ __('dash.nav_supervisors') }}</a>