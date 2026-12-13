@extends('layouts.app')

@section('role', __('dash.coordinator'))
@section('title', __('dash.training_overview'))

@section('sidebar')
    @include('partials.sidemenu')
@endsection

@section('actions')
    <button type="button" class="btn-accent px-3">{{ __('dash.new_placement') }}</button>
@endsection

@section('content')
    @if (session('ok'))
        <div class="alert alert-success py-2">{{ session('ok') }}</div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger py-2">{{ session('error') }}</div>
    @endif

    <p class="mb-3 d-flex flex-wrap gap-3" style="font-size: 13px;">
        @foreach ($stats['services'] as $service)
            <span>
                <span class="{{ $service['live'] ? 'badge-ok' : 'badge-pending' }}">
                    ● {{ $service['live'] ? __('dash.live') : __('dash.offline') }}
                </span>
                <span class="text-muted-2">{{ $service['name'] }}</span>
            </span>
        @endforeach
    </p>

    {{-- KPI cards --}}
    <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-3 mb-4">
        @foreach ($stats['kpis'] as $kpi)
            <div class="col">
                <div class="card h-100">
                    <div class="card-body">
                        <p class="kpi-label mb-1">{{ $kpi['label'] }}</p>
                        <p class="kpi-value mb-1">{{ $kpi['value'] }}</p>
                        <p class="kpi-note mb-0 {{ $kpi['class'] }}">{{ $kpi['note'] }}</p>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Charts --}}
    <div class="row g-3 mb-4">

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="mb-3">{{ __('dash.students_per_company') }}</h2>

                    @foreach ($stats['companies'] as $company)
                        <div class="d-flex align-items-center gap-2 mb-2" style="font-size: 14px;">
                            <span style="width: 120px;">{{ $company['name'] }}</span>
                            <span class="flex-fill bar-track">
                                <span class="d-block bar-fill" style="width: {{ $company['width'] }};"></span>
                            </span>
                            <span class="num text-end" style="width: 32px;">{{ $company['count'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="mb-3">{{ __('dash.avg_hours_per_week') }}</h2>

                    <svg viewBox="0 0 560 220" role="img" dir="ltr"
                         aria-label="{{ __('dash.avg_hours_per_week') }}"
                         style="width: 100%; height: auto;">

                        <line x1="40" y1="190" x2="540" y2="190" stroke="#CBD5E0" stroke-width="1"></line>
                        <line x1="40" y1="115" x2="540" y2="115" stroke="#EDF2F7" stroke-width="1"></line>
                        <line x1="40" y1="40"  x2="540" y2="40"  stroke="#EDF2F7" stroke-width="1"></line>

                        <text x="32" y="194" font-size="12" fill="#718096" text-anchor="end">28</text>
                        <text x="32" y="119" font-size="12" fill="#718096" text-anchor="end">35</text>
                        <text x="32" y="44"  font-size="12" fill="#718096" text-anchor="end">42</text>

                        <polyline points="{{ $stats['line_points'] }}" fill="none"
                                  stroke="#35B8A6" stroke-width="3" stroke-linejoin="round"></polyline>

                        @foreach ($stats['weeks'] as $week)
                            <circle cx="{{ $week['x'] }}" cy="{{ $week['y'] }}" r="4"
                                    fill="#FFFFFF" stroke="#35B8A6" stroke-width="2"></circle>
                            <text x="{{ $week['x'] }}" y="212" font-size="12"
                                  fill="#718096" text-anchor="middle">{{ $week['label'] }}</text>
                        @endforeach
                    </svg>
                </div>
            </div>
        </div>

    </div>

    {{-- Late reports --}}
    <div class="card">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="mb-0">{{ __('dash.late_weekly_reports') }}</h2>
                <a href="{{ config('services.reports.url') }}/reports?lang={{ app()->getLocale() }}" class="fw-semibold text-decoration-none" style="font-size: 14px;">
                    {{ __('dash.view_all_reports') }}
            </div>

            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>{{ __('dash.student') }}</th>
                            <th>{{ __('dash.company') }}</th>
                            <th>{{ __('dash.week') }}</th>
                            <th>{{ __('dash.days_late') }}</th>
                            <th>{{ __('dash.action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($stats['late'] as $row)
                            <tr>
                                <td>{{ $row['student'] }}</td>
                                <td>{{ $row['company'] }}</td>
                                <td>{{ $row['week'] }}</td>
                                <td><span class="badge-late">{{ $row['days'] }}</span></td>
                                <td>
                                                                       <div class="d-flex gap-1">
                                        @if (! empty($row['chat_id']))
                                            <form method="POST" action="{{ route('reminders.send') }}">
                                                @csrf
                                                <input type="hidden" name="student" value="{{ $row['student'] }}">
                                                <input type="hidden" name="week" value="{{ $row['week'] }}">
                                                <input type="hidden" name="days" value="{{ $row['days'] }}">
                                                <input type="hidden" name="chat_id" value="{{ $row['chat_id'] }}">
                                                <button type="submit" class="btn btn-sm btn-outline-secondary">Telegram</button>
                                            </form>
                                        @endif

                                        @if (! empty($row['phone']))
                                            <a class="btn btn-sm btn-outline-secondary"
                                               target="_blank" rel="noopener"
                                               href="https://wa.me/{{ $row['phone'] }}?text={{ urlencode('Coop Tracker — ' . $row['student'] . ': ' . $row['week'] . ' · ' . $row['days'] . '. Please submit your weekly report.') }}">
                                                WhatsApp
                                            </a>
                                        @endif

                                        @if (empty($row['chat_id']) && empty($row['phone']))
                                            <span class="text-muted-2" style="font-size: 13px;">{{ __('dash.no_contact') }}</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-muted-2">{{ __('dash.no_late_reports') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

@endsection