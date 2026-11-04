@extends('layouts.app')
@section('title', $employee->name)

@section('content')
@php $isAdmin = auth()->user()->isAdmin(); @endphp
<div class="page-head fade-up">
    <div><h1>Employee profile</h1><div class="sub">{{ $employee->employee_code }}</div></div>
    <div class="d-flex gap-2">
        @if($isAdmin)<a href="{{ route('employees.edit', $employee) }}" class="btn btn-primary"><i class="bi bi-pencil me-1"></i> Edit</a>@endif
        <a href="{{ route('employees.index') }}" class="btn btn-soft"><i class="bi bi-arrow-left me-1"></i> Back</a>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card mb-3" data-aos="fade-up">
            <div class="profile-cover"></div>
            <div class="card-body text-center pt-0">
                <div class="profile-photo avatar-wrap d-inline-block rounded-circle">@include('partials.avatar', ['user' => $employee, 'size' => 104])</div>
                <h5 class="fw-bold mt-2 mb-0">{{ $employee->name }}</h5>
                <div class="text-muted">{{ $employee->designation ?? ucfirst($employee->role) }}</div>
                <div class="mt-2">
                    <span class="badge bg-primary-subtle text-primary-emphasis">{{ ucfirst($employee->role) }}</span>
                    <span class="badge {{ $employee->status === 'active' ? 'bg-success-subtle text-success-emphasis' : 'bg-danger-subtle text-danger-emphasis' }}">{{ ucfirst($employee->status) }}</span>
                </div>
                <div class="text-start mt-4">
                    <div class="info-row"><span class="k">Email</span><span class="v">{{ $employee->email }}</span></div>
                    <div class="info-row"><span class="k">Phone</span><span class="v">{{ $employee->phone ?? '-' }}</span></div>
                    <div class="info-row"><span class="k">Department</span><span class="v">{{ $employee->department->name ?? '-' }}</span></div>
                    <div class="info-row"><span class="k">Reports to</span><span class="v">{{ $employee->manager->name ?? '-' }}</span></div>
                    <div class="info-row"><span class="k">Gender</span><span class="v">{{ $employee->gender ?? '-' }}</span></div>
                    <div class="info-row"><span class="k">Date of birth</span><span class="v">{{ $employee->date_of_birth?->format('d M Y') ?? '-' }}</span></div>
                    <div class="info-row"><span class="k">Joined</span><span class="v">{{ $employee->joining_date?->format('d M Y') }}</span></div>
                    <div class="info-row"><span class="k">Address</span><span class="v">{{ $employee->address ?? '-' }}</span></div>
                </div>
            </div>
        </div>

        @if($isAdmin)
        <div class="card" data-aos="fade-up">
            <div class="card-header">Salary package</div>
            <div class="card-body">
                <div class="info-row"><span class="k">Monthly salary</span><span class="v">{{ config('worktrack.currency') }} {{ number_format($employee->base_salary) }}</span></div>
                <div class="info-row"><span class="k">Overtime rate / hour</span><span class="v">{{ config('worktrack.currency') }} {{ number_format($employee->overtime_rate) }}</span></div>
                <div class="info-row"><span class="k">Yearly package</span><span class="v">{{ config('worktrack.currency') }} {{ number_format($employee->base_salary * 12) }}</span></div>
            </div>
        </div>
        @endif
    </div>

    <div class="col-lg-8">
        <div class="row g-3 mb-3">
            @foreach([['Pending', 'tone-orange', 'bi-hourglass-split'], ['In Progress', 'tone-blue', 'bi-lightning-charge-fill'], ['Waiting for Approval', 'tone-purple', 'bi-patch-check-fill'], ['Completed', 'tone-green', 'bi-check-circle-fill']] as $i => [$s, $tone, $icon])
                <div class="col-6 col-md-3" data-aos="fade-up" data-aos-delay="{{ $i * 60 }}">
                    <div class="card stat-card {{ $tone }}">
                        <div class="icon"><i class="bi {{ $icon }}"></i></div>
                        <div class="value" data-count="{{ $taskStats[$s] }}">0</div>
                        <div class="label">{{ $s }}</div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="card mb-3" data-aos="fade-up">
            <div class="card-header">Attendance - {{ now()->format('F Y') }}</div>
            <div class="card-body">
                <div class="row text-center g-3">
                    <div class="col-3"><div class="fs-4 fw-bold text-success">{{ $summary['present_days'] + 0 }}</div><div class="small text-muted">Present</div></div>
                    <div class="col-3"><div class="fs-4 fw-bold text-warning">{{ $summary['late_days'] }}</div><div class="small text-muted">Late</div></div>
                    <div class="col-3"><div class="fs-4 fw-bold text-danger">{{ $summary['absent_days'] + 0 }}</div><div class="small text-muted">Absent</div></div>
                    <div class="col-3"><div class="fs-4 fw-bold text-primary">{{ $summary['overtime_hours'] }}</div><div class="small text-muted">Overtime hrs</div></div>
                </div>
            </div>
        </div>

        <div class="card mb-3" data-aos="fade-up">
            <div class="card-header">Recent tasks</div>
            <div class="table-responsive"><table class="table table-hover align-middle">
                <thead><tr><th>Task</th><th>Priority</th><th>Status</th><th>Deadline</th></tr></thead>
                <tbody>
                @forelse($recentTasks as $t)
                    <tr>
                        <td><a class="fw-semibold text-body" href="{{ route('tasks.show', $t->id) }}">{{ $t->title }}</a></td>
                        <td><span class="badge {{ $t->priority_class }}">{{ $t->priority }}</span></td>
                        <td><span class="badge {{ $t->status_class }}">{{ $t->status }}</span></td>
                        <td>{{ $t->deadline->format('d M, h:i A') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4"><div class="empty-state">No tasks yet</div></td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>

        @if($isAdmin)
        <div class="card" data-aos="fade-up">
            <div class="card-header">Salary history</div>
            <div class="table-responsive"><table class="table align-middle">
                <thead><tr><th>Month</th><th>Deductions</th><th>Overtime</th><th>Final</th><th>Status</th></tr></thead>
                <tbody>
                @forelse($salaries as $s)
                    <tr>
                        <td>{{ $s->month_label }}</td>
                        <td>{{ number_format($s->deductions) }}</td>
                        <td>{{ number_format($s->overtime_pay) }}</td>
                        <td class="fw-bold">{{ config('worktrack.currency') }} {{ number_format($s->final_amount) }}</td>
                        <td><span class="badge {{ $s->status === 'Paid' ? 'bg-success-subtle text-success-emphasis' : 'bg-warning-subtle text-warning-emphasis' }}">{{ $s->status }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="empty-state">No salary generated yet</div></td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
        @endif
    </div>
</div>
@endsection
