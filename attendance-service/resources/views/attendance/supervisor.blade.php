@extends('layouts.app')

@section('title', __('attendance.approvals_title'))

@section('eyebrow', __('attendance.role_' . session('user.role')) . (session('user.company_name') ? ' · ' . session('user.company_name') : ''))

@section('sidebar-links')
    <li class="nav-item"><a class="nav-link" href="{{ config('services.auth_placements.url') }}/placements?lang={{ app()->getLocale() }}">{{ __('attendance.sidebar_my_students') }}</a></li>
    <li class="nav-item"><a class="nav-link active" href="#">{{ __('attendance.sidebar_attendance') }}</a></li>
    <li class="nav-item"><a class="nav-link" href="{{ config('services.reports_evaluation.url') }}/auth/callback?token={{ session('token') }}&lang={{ app()->getLocale() }}">{{ __('attendance.sidebar_weekly_reports') }}</a></li>
    <li class="nav-item"><a class="nav-link" href="{{ config('services.reports_evaluation.url') }}/auth/callback?token={{ session('token') }}&lang={{ app()->getLocale() }}">{{ __('attendance.sidebar_evaluations') }}</a></li>
@endsection

@section('content')
    @php
        // Carried on every tab link so switching tabs doesn't drop the
        // student/week filters chosen below.
        $filterQuery = http_build_query(array_filter([
            'student' => $selectedPlacement ?? null,
            'week' => $week ?? null,
        ]));
    @endphp

    <ul class="nav nav-tabs mb-3">
        <li class="nav-item">
            <a class="nav-link {{ $activeStatus === 'pending' ? 'active' : '' }}" href="/attendance/supervisor?status=pending&{{ $filterQuery }}">{{ __('attendance.tab_pending') }} · {{ $pendingCount ?? 0 }}</a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $activeStatus === 'approved' ? 'active' : '' }}" href="/attendance/supervisor?status=approved&{{ $filterQuery }}">{{ __('attendance.tab_approved') }} · {{ $approvedCount ?? 0 }}</a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $activeStatus === 'absent' ? 'active' : '' }}" href="/attendance/supervisor?status=absent&{{ $filterQuery }}">{{ __('attendance.tab_absent') }} · {{ $absentCount ?? 0 }}</a>
        </li>
    </ul>

    <div class="card">
        <div class="card-body">
            <div class="d-flex justify-content-between mb-3">
                <form method="GET" action="/attendance/supervisor" class="d-flex gap-2">
                    <input type="hidden" name="status" value="{{ $activeStatus }}">

                    <select name="student" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">{{ __('attendance.all_my_students') }}</option>
                        @foreach($studentNames ?? [] as $placementId => $name)
                            <option value="{{ $placementId }}" @selected(($selectedPlacement ?? null) == $placementId)>{{ $name }}</option>
                        @endforeach
                    </select>

                    <select name="week" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">{{ __('attendance.all_weeks') }}</option>
                        <option value="this" @selected(($week ?? null) === 'this')>{{ __('attendance.this_week') }}</option>
                        <option value="last" @selected(($week ?? null) === 'last')>{{ __('attendance.last_week') }}</option>
                    </select>
                </form>
            </div>

            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>{{ __('attendance.col_student') }}</th>
                        <th>{{ __('attendance.col_date') }}</th>
                        <th>{{ __('attendance.col_check_in') }}</th>
                        <th>{{ __('attendance.col_check_out') }}</th>
                        <th>{{ __('attendance.col_hours') }}</th>
                        <th>{{ __('attendance.col_decision') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($attendances ?? [] as $attendance)
                        <tr>
                            <td>{{ $studentNames[$attendance->placement_id] ?? '#' . $attendance->placement_id }}</td>
                            <td>{{ $attendance->date }}</td>
                            <td>{{ $attendance->check_in }}</td>
                            <td>{{ $attendance->check_out }}</td>
                            <td>{{ $attendance->hours }}</td>
                            <td>
                                @if($attendance->status === 'pending')
                                    <form action="/attendance/{{ $attendance->id }}/status?status={{ $activeStatus }}" method="POST" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="status" value="approved">
                                                        <button type="submit" class="btn btn-sm btn-primary">{{ __('attendance.btn_approve') }}</button>
                                    </form>
                                    <form action="/attendance/{{ $attendance->id }}/status?status={{ $activeStatus }}" method="POST" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="status" value="absent">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('attendance.btn_mark_absent') }}</button>
                                    </form>
                                @elseif((int) $editId === $attendance->id)
                                    <form action="/attendance/{{ $attendance->id }}/status?status={{ $activeStatus }}" method="POST" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="status" value="approved">
                                                        <button type="submit" class="btn btn-sm btn-primary">{{ __('attendance.btn_approve') }}</button>
                                    </form>
                                    <form action="/attendance/{{ $attendance->id }}/status?status={{ $activeStatus }}" method="POST" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="status" value="absent">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('attendance.btn_mark_absent') }}</button>
                                    </form>
                                    <a href="/attendance/supervisor?status={{ $activeStatus }}" class="btn btn-sm btn-link">{{ __('attendance.btn_cancel') }}</a>
                                @else
                                    <span class="badge {{ $attendance->status === 'approved' ? 'text-bg-success' : 'text-bg-danger' }}">
                                        {{ __('attendance.status_' . $attendance->status) }}
                                    </span>
                                    <a href="/attendance/supervisor?status={{ $activeStatus }}&edit={{ $attendance->id }}" class="btn btn-sm btn-link">{{ __('attendance.btn_edit') }}</a>
                                @endif

                                @if($attendance->status === 'absent' && $attendance->excuse)
                                    <div class="small text-muted mt-1">
                                        {{ __('attendance.excuse_label') }}: {{ $attendance->excuse }}
                                        @if($attendance->excuse_file)
                                            — <a href="{{ asset('storage/' . $attendance->excuse_file) }}" target="_blank">{{ __('attendance.excuse_file_label') }}</a>
                                        @endif
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">{{ __('attendance.no_records') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
