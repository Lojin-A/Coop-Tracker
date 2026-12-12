@extends('layouts.app')

@section('role', __('dash.student_role') . ' · ' . $stats['company'])
@section('title', __('dash.welcome_back') . ' ' . $stats['name'])

@section('sidebar')
    @include('partials.sidemenu-student')
@endsection

@section('content')

    {{-- Progress + today --}}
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
            <div class="card-navy h-100">
                <div class="card-body d-flex flex-column justify-content-between h-100">
                    <div class="mb-3">
                        <h2 class="mb-1">{{ __('dash.today') }}</h2>
                        <p class="sub mb-0">{{ $stats['today'] }}</p>
                    </div>
                    <button type="button" class="btn-on-navy">{{ __('dash.check_out') }}</button>
                </div>
            </div>
        </div>

    </div>

    {{-- Chart + reports --}}
    <div class="row g-3">

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="mb-3">{{ __('dash.approved_hours_week') }}</h2>

                    <div class="chart-cols">
                        @foreach ($stats['weeks'] as $week)
                            <div class="chart-col">
                                <span class="num" style="font-size: 12px;">{{ $week['value'] }}</span>
                                <div class="chart-bar" style="height: {{ $week['height'] }};"></div>
                            </div>
                        @endforeach
                    </div>

                    <div class="d-flex gap-2 px-1 mt-1">
                        @foreach ($stats['weeks'] as $week)
                            <div class="flex-fill text-center text-muted-2" style="font-size: 12px;">{{ $week['label'] }}</div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="mb-0">{{ __('dash.my_weekly_reports') }}</h2>
                        <a href="#" class="fw-semibold text-decoration-none" style="font-size: 14px;">{{ __('dash.submit_week', ['n' => $stats['next_week']]) }}</a>
                    </div>

                    @foreach ($stats['reports'] as $report)
                        <div class="list-row d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-semibold">{{ $report['week'] }}</span>
                            <span class="{{ $report['pill'] }}">{{ $report['status'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

    </div>

@endsection