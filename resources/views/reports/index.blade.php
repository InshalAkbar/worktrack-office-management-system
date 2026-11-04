@extends('layouts.app')
@section('title', 'Reports')

@section('content')
<div class="page-head fade-up">
    <div><h1>Reports</h1><div class="sub">Task performance, attendance and department cost</div></div>
    <form method="GET"><input type="month" name="month" value="{{ $month }}" class="form-control" onchange="this.form.submit()"></form>
</div>

<div class="card mb-4" data-aos="fade-up">
    <div class="card-header">Task performance (all time)</div>
    <div class="table-responsive"><table class="table table-hover align-middle data-table" id="taskReport">
        <thead><tr><th>Employee</th><th>Total tasks</th><th>Completed</th><th>Overdue (open)</th><th style="min-width:180px">Completion</th></tr></thead>
        <tbody>
        @foreach($taskReport as $u)
            @php $rate = $u->tasks_count ? round($u->done_count / $u->tasks_count * 100) : 0; @endphp
            <tr>
                <td><div class="user-cell">@include('partials.avatar', ['user' => $u, 'size' => 34])<div><div class="n">{{ $u->name }}</div><div class="s">{{ $u->designation }}</div></div></div></td>
                <td>{{ $u->tasks_count }}</td><td class="text-success fw-semibold">{{ $u->done_count }}</td>
                <td class="{{ $u->overdue_count ? 'text-danger fw-semibold' : '' }}">{{ $u->overdue_count }}</td>
                <td data-order="{{ $rate }}"><div class="d-flex align-items-center gap-2"><div class="progress flex-grow-1"><div class="progress-bar" style="width:{{ $rate }}%"></div></div><small class="fw-semibold">{{ $rate }}%</small></div></td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
</div>

<div class="card mb-4" data-aos="fade-up">
    <div class="card-header">Attendance summary - {{ \Carbon\Carbon::parse($month.'-01')->format('F Y') }}</div>
    <div class="table-responsive"><table class="table table-hover align-middle data-table" id="attReport">
        <thead><tr><th>Employee</th><th>Working days</th><th>Present</th><th>Late</th><th>Half days</th><th>Absent</th><th>Overtime hrs</th></tr></thead>
        <tbody>
        @foreach($attendanceReport as $row)
            @php $s = $row['summary']; @endphp
            <tr>
                <td class="fw-semibold">{{ $row['employee']->name }}</td>
                <td>{{ $s['working_days'] }}</td><td class="text-success fw-semibold">{{ $s['present_days'] + 0 }}</td>
                <td>{{ $s['late_days'] }}</td><td>{{ $s['half_days'] }}</td>
                <td class="{{ $s['absent_days'] ? 'text-danger fw-semibold' : '' }}">{{ $s['absent_days'] + 0 }}</td><td>{{ $s['overtime_hours'] }}</td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
</div>

<div class="card" data-aos="fade-up">
    <div class="card-header">Departments - headcount and monthly salary cost</div>
    <div class="table-responsive"><table class="table table-hover align-middle data-table" id="depReport">
        <thead><tr><th>Department</th><th>Employees</th><th>Monthly salary cost</th></tr></thead>
        <tbody>
        @foreach($departments as $d)
            <tr><td class="fw-semibold">{{ $d->name }}</td><td>{{ $d->users_count }}</td>
                <td data-order="{{ $d->users_sum_base_salary ?? 0 }}">{{ config('worktrack.currency') }} {{ number_format($d->users_sum_base_salary ?? 0) }}</td></tr>
        @endforeach
        </tbody>
    </table></div>
</div>
@endsection
