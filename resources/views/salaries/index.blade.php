@extends('layouts.app')
@section('title', 'Salaries')

@section('content')
@php $cur = config('worktrack.currency'); @endphp
<div class="page-head fade-up">
    <div><h1>Salaries</h1><div class="sub">{{ \Carbon\Carbon::parse($month.'-01')->format('F Y') }}</div></div>
    <div class="d-flex flex-wrap gap-2">
        <form method="GET"><input type="month" name="month" value="{{ $month }}" class="form-control" onchange="this.form.submit()"></form>
        <form method="POST" action="{{ route('salaries.generate') }}" class="js-confirm" data-title="Calculate salaries?"
              data-text="Salaries of unpaid employees will be calculated again from attendance. Paid ones are not changed." data-confirm="Calculate">
            @csrf <input type="hidden" name="month" value="{{ $month }}">
            <button class="btn btn-primary no-lock"><i class="bi bi-calculator me-1"></i> Calculate salaries</button>
        </form>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4" data-aos="fade-up"><div class="card stat-card tone-blue"><div class="icon"><i class="bi bi-wallet2"></i></div>
        <div class="label">Total payable</div><div class="value fs-3" data-count="{{ $totals['payable'] }}" data-prefix="{{ $cur }} ">0</div></div></div>
    <div class="col-md-4" data-aos="fade-up" data-aos-delay="80"><div class="card stat-card tone-green"><div class="icon"><i class="bi bi-check-circle-fill"></i></div>
        <div class="label">Paid</div><div class="value fs-3" data-count="{{ $totals['paid'] }}" data-prefix="{{ $cur }} ">0</div></div></div>
    <div class="col-md-4" data-aos="fade-up" data-aos-delay="160"><div class="card stat-card tone-orange"><div class="icon"><i class="bi bi-clock-history"></i></div>
        <div class="label">Unpaid</div><div class="value fs-3" data-count="{{ $totals['unpaid'] }}" data-prefix="{{ $cur }} ">0</div></div></div>
</div>

<div class="card" data-aos="fade-up">
    <div class="table-responsive">
        <table class="table table-hover align-middle data-table" id="salaryTable">
            <thead><tr>
                <th>Employee</th><th>Base salary</th><th>Present</th><th>Absent</th><th>Deductions</th><th>Overtime</th><th>Final amount</th><th>Status</th><th class="no-sort text-end">Actions</th>
            </tr></thead>
            <tbody>
            @foreach($salaries as $s)
                <tr>
                    <td><div class="user-cell">@include('partials.avatar', ['user' => $s->employee, 'size' => 36])
                        <div><div class="n">{{ $s->employee->name }}</div><div class="s">{{ $s->employee->department->name ?? '' }}</div></div></div></td>
                    <td data-order="{{ $s->base_salary }}">{{ number_format($s->base_salary) }}</td>
                    <td>{{ $s->present_days + 0 }} / {{ $s->working_days }}</td>
                    <td class="text-danger">{{ $s->absent_days + 0 }}</td>
                    <td class="text-danger" data-order="{{ $s->deductions }}">- {{ number_format($s->deductions) }}</td>
                    <td class="text-success" data-order="{{ $s->overtime_pay }}">+ {{ number_format($s->overtime_pay) }} <span class="small text-muted">({{ $s->overtime_hours + 0 }}h)</span></td>
                    <td class="fw-bold" data-order="{{ $s->final_amount }}">{{ $cur }} {{ number_format($s->final_amount) }}</td>
                    <td><span class="badge {{ $s->status === 'Paid' ? 'bg-success-subtle text-success-emphasis' : 'bg-warning-subtle text-warning-emphasis' }}">{{ $s->status }}</span></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('salaries.payslip', $s) }}" target="_blank" class="btn btn-soft btn-icon" title="Payslip"><i class="bi bi-printer"></i></a>
                        @if($s->status === 'Unpaid')
                            <form method="POST" action="{{ route('salaries.pay', $s) }}" class="d-inline js-confirm"
                                  data-title="Pay {{ $s->employee->name }}?" data-text="Mark {{ $cur }} {{ number_format($s->final_amount) }} as paid." data-confirm="Mark as paid">
                                @csrf <button class="btn btn-sm btn-primary no-lock">Pay</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        @if($salaries->isEmpty())
            <div class="empty-state"><i class="bi bi-calculator"></i>No salary calculated for this month yet. Click "Calculate salaries".</div>
        @endif
    </div>
</div>
@endsection
