@extends('layouts.app')
@section('title', 'Admin Dashboard')

@section('content')
<div class="page-head fade-up">
    <div>
        <h1 data-greeting="{{ auth()->user()->name }}">Welcome</h1>
        <div class="sub">Here is what is happening in your office today.</div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('employees.create') }}" class="btn btn-primary"><i class="bi bi-person-plus-fill me-1"></i> Add Employee</a>
        <a href="{{ route('tasks.create') }}" class="btn btn-soft"><i class="bi bi-plus-circle me-1"></i> New Task</a>
    </div>
</div>

{{-- ===== 4 stat cards ===== --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3" data-aos="fade-up">
        <div class="card stat-card tone-green hover-lift">
            <div class="icon"><i class="bi bi-people-fill"></i></div>
            <div class="label">Total Employees</div>
            <div class="value" data-count="{{ $stats['employees'] }}">0</div>
            <div class="hint">Active people in the company</div>
        </div>
    </div>
    <div class="col-6 col-xl-3" data-aos="fade-up" data-aos-delay="80">
        <div class="card stat-card tone-orange hover-lift">
            <div class="icon"><i class="bi bi-hourglass-split"></i></div>
            <div class="label">Pending Tasks</div>
            <div class="value" data-count="{{ $stats['pending_tasks'] }}">0</div>
            <div class="hint text-danger">{{ $stats['overdue_tasks'] }} overdue right now</div>
        </div>
    </div>
    <div class="col-6 col-xl-3" data-aos="fade-up" data-aos-delay="160">
        <div class="card stat-card tone-blue hover-lift">
            <div class="icon"><i class="bi bi-calendar-check-fill"></i></div>
            <div class="label">Today's Attendance</div>
            <div class="value"><span data-count="{{ $stats['today_present'] }}">0</span><small class="fs-6 text-muted"> / {{ $stats['employees'] }}</small></div>
            <div class="hint">Checked in today</div>
        </div>
    </div>
    <div class="col-6 col-xl-3" data-aos="fade-up" data-aos-delay="240">
        <div class="card stat-card tone-purple hover-lift">
            <div class="icon"><i class="bi bi-cash-stack"></i></div>
            <div class="label">Total Salary Paid</div>
            <div class="value fs-3" data-count="{{ $stats['salary_paid'] }}" data-prefix="{{ config('worktrack.currency') }} ">0</div>
            <div class="hint">This month: {{ config('worktrack.currency') }} {{ number_format($stats['salary_paid_now']) }}</div>
        </div>
    </div>
</div>

{{-- ===== charts ===== --}}
<div class="row g-3 mb-4">
    <div class="col-lg-4" data-aos="fade-up">
        <div class="card h-100"><div class="card-header">Tasks by status</div>
            <div class="card-body"><canvas id="taskChart" height="230"></canvas></div></div>
    </div>
    <div class="col-lg-5" data-aos="fade-up" data-aos-delay="100">
        <div class="card h-100"><div class="card-header">Attendance - last 7 days</div>
            <div class="card-body"><canvas id="attChart" height="170"></canvas></div></div>
    </div>
    <div class="col-lg-3" data-aos="fade-up" data-aos-delay="200">
        <div class="card h-100"><div class="card-header">Departments</div>
            <div class="card-body"><canvas id="depChart" height="230"></canvas></div></div>
    </div>
</div>

{{-- ===== recent lists ===== --}}
<div class="row g-3">
    <div class="col-lg-7" data-aos="fade-up">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between">Recent tasks <a href="{{ route('tasks.index') }}" class="small fw-semibold">View all</a></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead><tr><th>Task</th><th>Assigned to</th><th>Status</th><th>Deadline</th></tr></thead>
                    <tbody>
                    @forelse($recentTasks as $task)
                        <tr>
                            <td><a href="{{ route('tasks.show', $task->id) }}" class="fw-semibold text-body">{{ \Illuminate\Support\Str::limit($task->title, 34) }}</a></td>
                            <td>{{ $task->assignee->name }}</td>
                            <td><span class="badge {{ $task->status_class }}">{{ $task->status }}</span></td>
                            <td><span class="countdown" data-deadline="{{ $task->deadline->toIso8601String() }}" data-done="{{ $task->status === 'Completed' ? 1 : 0 }}"></span></td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><div class="empty-state"><i class="bi bi-inbox"></i>No tasks yet</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5" data-aos="fade-up" data-aos-delay="100">
        <div class="card h-100">
            <div class="card-header">Newest team members</div>
            <div class="card-body">
                @foreach($newJoiners as $person)
                    <div class="user-cell mb-3">
                        @include('partials.avatar', ['user' => $person, 'size' => 42])
                        <div class="flex-grow-1">
                            <div class="n">{{ $person->name }}</div>
                            <div class="s">{{ $person->designation ?? ucfirst($person->role) }} &middot; {{ $person->department->name ?? 'No department' }}</div>
                        </div>
                        <span class="badge bg-light text-secondary">{{ $person->joining_date?->format('d M Y') }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Data comes from the controller as JSON; WT.doughnut / WT.bar are in worktrack.js
    WT.doughnut('taskChart', @json(array_keys($taskChart)), @json(array_values($taskChart)), ['#94a3b8', '#2563eb', '#f59e0b', '#008060']);
    WT.bar('attChart', @json(array_keys($attendanceChart)), @json(array_values($attendanceChart)), 'Present');
    WT.doughnut('depChart', @json($departmentChart->keys()), @json($departmentChart->values()));
</script>
@endpush
