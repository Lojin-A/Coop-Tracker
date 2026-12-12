<a href="{{ url('/supervisor') }}" class="active">{{ __('dash.nav_dashboard') }}</a>

<a href="{{ config('services.attendance.url') }}/attendance">
    {{ __('dash.nav_attendance') }}
</a>

<a href="{{ config('services.reports.url') }}/reports"
   class="d-flex justify-content-between align-items-center">
    {{ __('dash.nav_weekly_reports') }}
    <span class="badge-count">2</span>
</a>