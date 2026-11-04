@extends('layouts.app')
@section('title', 'My Dashboard')

@section('content')
<div class="page-head fade-up">
    <div>
        <h1 data-greeting="{{ auth()->user()->name }}">Welcome</h1>
        <div class="sub">{{ auth()->user()->designation }} &middot; {{ auth()->user()->department->name ?? '' }}</div>
    </div>
</div>

<div class="row g-3 mb-4">
    {{-- Check in / out card --}}
    <div class="col-lg-5" data-aos="fade-up">
        @include('partials.clock-card', ['todayRecord' => $todayRecord])
    </div>

    {{-- My attendance this month --}}
    <div class="col-lg-7" data-aos="fade-up" data-aos-delay="100">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between">My attendance - {{ now()->format('F Y') }}
                <a href="{{ route('attendance.my') }}" class="small fw-semibold">Details</a></div>
            <div class="card-body">
                <div class="row text-center g-3">
                    <div class="col-3"><div class="fs-3 fw-bold text-success" data-count="{{ $summary['present_days'] }}" data-decimals="{{ fmod($summary['present_days'], 1) ? 1 : 0 }}">0</div><div class="small text-muted">Present</div></div>
                    <div class="col-3"><div class="fs-3 fw-bold text-warning" data-count="{{ $summary['late_days'] }}">0</div><div class="small text-muted">Late</div></div>
                    <div class="col-3"><div class="fs-3 fw-bold text-danger" data-count="{{ $summary['absent_days'] }}" data-decimals="{{ fmod($summary['absent_days'], 1) ? 1 : 0 }}">0</div><div class="small text-muted">Absent</div></div>
                    <div class="col-3"><div class="fs-3 fw-bold text-primary" data-count="{{ $summary['overtime_hours'] }}" data-decimals="1">0</div><div class="small text-muted">Overtime hrs</div></div>
                </div>
                @php $pct = $summary['working_days'] ? min(100, round($summary['present_days'] / $summary['working_days'] * 100)) : 0; @endphp
                <div class="mt-4">
                    <div class="d-flex justify-content-between small mb-1"><span>Month progress ({{ $summary['working_days'] }} working days)</span><b>{{ $pct }}%</b></div>
                    <div class="progress"><div class="progress-bar" style="width: {{ $pct }}%"></div></div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- My tasks --}}
<div class="row g-3 mb-4">
    @php
        $cards = [
            ['Pending', 'bi-hourglass-split', 'tone-orange'],
            ['In Progress', 'bi-lightning-charge-fill', 'tone-blue'],
            ['Waiting for Approval', 'bi-patch-check-fill', 'tone-purple'],
            ['Completed', 'bi-check-circle-fill', 'tone-green'],
        ];
    @endphp
    @foreach($cards as $i => [$status, $icon, $tone])
        <div class="col-6 col-xl-3" data-aos="fade-up" data-aos-delay="{{ $i * 80 }}">
            <div class="card stat-card {{ $tone }} hover-lift">
                <div class="icon"><i class="bi {{ $icon }}"></i></div>
                <div class="label">{{ $status }}</div>
                <div class="value" data-count="{{ $taskCounts[$status] }}">0</div>
                <div class="hint">{{ $status === 'Pending' && $overdue ? $overdue.' overdue' : 'My tasks' }}</div>
            </div>
        </div>
    @endforeach
</div>

<div class="card" data-aos="fade-up">
    <div class="card-header d-flex justify-content-between">My open tasks <a href="{{ route('tasks.index') }}" class="small fw-semibold">See all</a></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>Task</th><th>Given by</th><th>Priority</th><th>Status</th><th>Time left</th></tr></thead>
            <tbody>
            @forelse($myTasks as $task)
                <tr>
                    <td><a class="fw-semibold text-body" href="{{ route('tasks.show', $task->id) }}">{{ \Illuminate\Support\Str::limit($task->title, 36) }}</a></td>
                    <td>{{ $task->creator->name }}</td>
                    <td><span class="badge {{ $task->priority_class }}">{{ $task->priority }}</span></td>
                    <td><span class="badge {{ $task->status_class }}">{{ $task->status }}</span></td>
                    <td><span class="countdown" data-deadline="{{ $task->deadline->toIso8601String() }}" data-done="0"></span></td>
                </tr>
            @empty
                <tr><td colspan="5"><div class="empty-state"><i class="bi bi-emoji-smile"></i>No open tasks. Enjoy your day!</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
