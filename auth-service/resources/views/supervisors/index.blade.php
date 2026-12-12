@extends('layouts.panel')

@section('title', __('messages.supervisors'))

@section('actions')
    <a href="{{ route('supervisors.create') }}" class="btn-accent px-3 text-decoration-none d-inline-flex align-items-center">{{ __('messages.add_supervisor') }}</a>
@endsection

@section('content')
<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th scope="col">#</th>
                    <th scope="col">{{ __('messages.name') }}</th>
                    <th scope="col">{{ __('messages.email') }}</th>
                    <th scope="col">{{ __('messages.students') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($supervisors as $supervisor)
                    <tr>
                        <td class="num">{{ $loop->iteration }}</td>
                        <td>{{ $supervisor->name }}</td>
                        <td><bdi>{{ $supervisor->email }}</bdi></td>
                        <td class="num">{{ $supervisor->supervised_placements_count }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted-2 py-4">{{ __('messages.no_supervisors') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection