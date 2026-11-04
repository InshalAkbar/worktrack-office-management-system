@extends('layouts.app')
@section('title', 'Manager Dashboard')

@section('content')
<div class="page-head fade-up">
    <div>
        <h1 data-greeting="{{ auth()->user()->name }}">Welcome</h1>
        <div class="sub">Track your team's work and approve finished tasks.</div>
    </div>
    <a href="{{ route('tasks.create') }}" class="btn btn-primary"><i class="bi bi-plus-circle-fill me-1"></i> Assign Task</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3" data-aos="fade-up">
        <div class="card stat-card tone-green hover-lift">
            <div class="icon"><i class="bi bi-list-check"></i></div>
            <div class="label">My Team Tasks</div>
            <div class="value" data-count="{{ $stats['team_tasks'] }}">0</div>
            <div class="hint">{{ $stats['team_size'] }} team member(s)</div>
        </div>
    </div>
    <div class="col-6 col-xl-3" data-aos="fade-up" data-aos-delay="80">
        <div class="card stat-card tone-red hover-lift">
            <div class="icon"><i class="bi bi-alarm-fill"></i></div>
            <div class="label">Overdue Tasks</div>
            <div class="value" data-count="{{ $stats['overdue'] }}">0</div>
            <div class="hint">Deadline passed, not completed</div>
        </div>
    </div>
    <div class="col-6 col-xl-3" data-aos="fade-up" data-aos-delay="160">
        <div class="card stat-card tone-orange hover-lift">
            <div class="icon"><i class="bi bi-patch-check-fill"></i></div>
            <div class="label">Waiting for Approval</div>
            <div class="value" data-count="{{ $stats['waiting'] }}">0</div>
            <div class="hint">Needs your review</div>
        </div>
    </div>
    <div class="col-6 col-xl-3" data-aos="fade-up" data-aos-delay="240">
        <div class="card stat-card tone-blue hover-lift">
            <div class="icon"><i class="bi bi-calendar-check-fill"></i></div>
            <div class="label">Team Present Today</div>
            <div class="value"><span data-count="{{ $stats['team_present'] }}">0</span><small class="fs-6 text-muted"> / {{ $stats['team_size'] }}</small></div>
            <div class="hint"><a href="{{ route('attendance.sheet') }}">Open attendance sheet</a></div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-4" data-aos="fade-up">
        <div class="card h-100"><div class="card-header">Team tasks by status</div>
            <div class="card-body"><canvas id="taskChart" height="240"></canvas></div></div>
    </div>
    <div class="col-lg-8">
        <div class="card mb-3" data-aos="fade-up">
            <div class="card-header">Waiting for your approval</div>
            <div class="card-body">
                @forelse($approvalList as $task)
                    <div class="d-flex align-items-center gap-3 py-2 border-bottom">
                        @include('partials.avatar', ['user' => $task->assignee, 'size' => 38])
                        <div class="flex-grow-1">
                            <div class="fw-semibold">{{ $task->title }}</div>
                            <div class="small text-muted">by {{ $task->assignee->name }}</div>
                        </div>
                        <a href="{{ route('tasks.show', $task->id) }}" class="btn btn-sm btn-primary">Review</a>
                    </div>
                @empty
                    <div class="empty-state"><i class="bi bi-check2-all"></i>Nothing is waiting. You are all caught up!</div>
                @endforelse
            </div>
        </div>
        <div class="card" data-aos="fade-up" data-aos-delay="100">
            <div class="card-header">Nearest deadlines</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead><tr><th>Task</th><th>Employee</th><th>Priority</th><th>Time left</th></tr></thead>
                    <tbody>
                    @forelse($upcoming as $task)
                        <tr>
                            <td><a class="fw-semibold text-body" href="{{ route('tasks.show', $task->id) }}">{{ \Illuminate\Support\Str::limit($task->title, 30) }}</a></td>
                            <td>{{ $task->assignee->name }}</td>
                            <td><span class="badge {{ $task->priority_class }}">{{ $task->priority }}</span></td>
                            <td><span class="countdown" data-deadline="{{ $task->deadline->toIso8601String() }}" data-done="0"></span></td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><div class="empty-state">No open tasks</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    WT.doughnut('taskChart', @json(array_keys($taskChart)), @json(array_values($taskChart)), ['#94a3b8', '#2563eb', '#f59e0b', '#008060']);
</script>
@endpush
