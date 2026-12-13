@extends('layouts.app')

@section('role', __('dash.student_role') . ' · ' . $stats['company'])
@section('title', __('dash.welcome_back') . ' ' . $stats['name'])

@section('sidebar')
    @include('partials.sidemenu-student')
@endsection

@section('content')

    @if ($stats['live'])
        <p class="mb-3" style="font-size: 13px;">
            <span class="badge-ok">● {{ __('dash.live') }}</span>
            <span class="text-muted-2">{{ __('dash.connected_attendance') }}</span>
        </p>
    @else
        <p class="mb-3" style="font-size: 13px;">
            <span class="badge-pending">● {{ __('dash.offline') }}</span>
            <span class="text-muted-2">{{ __('dash.offline_attendance') }}</span>
        </p>
    @endif

    {{-- Placement details --}}
    <div class="card mb-4">
        <div class="card-body">
            <h2 class="mb-3">{{ __('dash.my_placement') }}</h2>

            <div class="row g-3">
                <div class="col-md-4">
                    <p class="kpi-label mb-1">{{ __('dash.company') }}</p>
                    <p class="fw-semibold mb-0">{{ $stats['company'] }}</p>
                </div>
                <div class="col-md-4">
                    <p class="kpi-label mb-1">{{ __('dash.supervisor') }}</p>
                    <p class="fw-semibold mb-0">{{ $stats['supervisor'] }}</p>
                </div>
                <div class="col-md-4">
                    <p class="kpi-label mb-1">{{ __('dash.period') }}</p>
                    <p class="fw-semibold mb-0">{{ $stats['start_date'] }} – {{ $stats['end_date'] }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Progress + attendance --}}
    <div class="row g-3 mb-4">

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="mb-3">{{ __('dash.training_progress') }}</h2>

                    <div class="d-flex align-items-baseline gap-2 mb-3">
                        <span class="num fw-bold" style="font-size: 44px;">{{ $stats['hours'] }}</span>
                        <span class="text-muted-2" style="font-size: 16px;">{{ __('dash.of_hours', ['n' => $stats['required']]) }}</span>
                    </div>

                    <div class="progress-track mb-2">
                        <div class="progress-fill" style="width: {{ $stats['percent'] }}%;"></div>
                    </div>

                    <div class="d-flex justify-content-between text-muted-2" style="font-size: 14px;">
                        <span>{{ __('dash.percent_complete', ['n' => $stats['percent']]) }}</span>
                        <span>{{ __('dash.ends') }} {{ $stats['end_date'] }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="mb-3">{{ __('dash.attendance_summary') }}</h2>

                    <div class="row g-3">
                        <div class="col-6">
                            <p class="kpi-label mb-1">{{ __('dash.approved_days') }}</p>
                            <p class="kpi-value mb-0">{{ $stats['approved_days'] }}</p>
                        </div>
                        <div class="col-6">
                            <p class="kpi-label mb-1">{{ __('dash.absent_days') }}</p>
                            <p class="kpi-value mb-0 text-warn">{{ $stats['absent_days'] }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    {{-- Weekly reports --}}
    <div class="card">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="mb-0">{{ __('dash.my_weekly_reports') }}</h2>
                <a href="{{ config('services.reports.url') }}/reports?lang={{ app()->getLocale() }}"
                   class="fw-semibold text-decoration-none" style="font-size: 14px;">
                    {{ __('dash.submit_week', ['n' => $stats['next_week']]) }}
                </a>
            </div>

            @forelse ($stats['reports'] as $report)
                <div class="list-row d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-semibold">{{ $report['week'] }}</span>
                    <span class="{{ $report['pill'] }}">{{ $report['status'] }}</span>
                </div>
            @empty
                <p class="text-muted-2 mb-0">{{ __('dash.no_reports') }}</p>
            @endforelse
        </div>
    </div>

@endsection