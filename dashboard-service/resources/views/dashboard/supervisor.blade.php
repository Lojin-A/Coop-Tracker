@extends('layouts.app')

@section('role', __('dash.supervisor'))
@section('title', __('dash.my_trainees'))

@section('sidebar')
    @include('partials.sidemenu-supervisor')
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

    <div class="row g-3">

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="mb-3">{{ __('dash.hours_per_student') }}</h2>

                    @foreach ($stats['students'] as $student)
                        <div class="d-flex align-items-center gap-2 mb-2" style="font-size: 14px;">
                            <span style="width: 130px;">{{ $student['name'] }}</span>
                            <span class="flex-fill bar-track">
                                <span class="d-block bar-fill" style="width: {{ $student['width'] }};"></span>
                            </span>
                            <span class="num text-end" style="width: 44px;">{{ $student['count'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="mb-0">{{ __('dash.weekly_reports_review') }}</h2>
                        <a href="{{ config('services.reports.url') }}/reports?lang={{ app()->getLocale() }}"
                           class="fw-semibold text-decoration-none" style="font-size: 14px;">
                            {{ __('dash.view_all_reports') }}
                        </a>
                    </div>

                    @forelse ($stats['reports'] as $report)
                        <div class="list-row d-flex justify-content-between align-items-center gap-2 mb-2 {{ $report['is_new'] ? 'is-new' : '' }}">
                            <div class="d-flex align-items-center gap-2">
                                @if ($report['is_new'])
                                    <span class="dot-new"></span>
                                @else
                                    <span style="width: 10px;"></span>
                                @endif
                                <div>
                                    <div class="d-flex align-items-center gap-2 {{ $report['is_new'] ? 'fw-bold' : 'fw-semibold' }}">
                                        {{ $report['student'] }} · {{ $report['week'] }}
                                        @if ($report['is_new'])
                                            <span class="badge-new">{{ __('dash.new') }}</span>
                                        @endif
                                    </div>
                                    <div class="text-muted-2" style="font-size: 13px;">{{ __('dash.submitted') }} {{ $report['date'] }}</div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <p class="text-muted-2 mb-0">{{ __('dash.no_reports_wait') }}</p>
                    @endforelse
                </div>
            </div>
        </div>

    </div>

@endsection