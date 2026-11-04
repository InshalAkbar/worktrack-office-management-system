@extends('layouts.app')
@section('title', 'My Salary')

@section('content')
@php $cur = config('worktrack.currency'); @endphp
<div class="page-head fade-up"><div><h1>My Salary</h1><div class="sub">Your monthly salary slips</div></div></div>

<div class="card mb-4" data-aos="fade-up"><div class="card-body d-flex flex-wrap justify-content-between gap-3">
    <div><div class="small text-muted">Monthly salary package</div><div class="fs-4 fw-bold">{{ $cur }} {{ number_format(auth()->user()->base_salary) }}</div></div>
    <div><div class="small text-muted">Overtime rate</div><div class="fs-4 fw-bold">{{ $cur }} {{ number_format(auth()->user()->overtime_rate) }} / hour</div></div>
</div></div>

<div class="card" data-aos="fade-up">
    <div class="table-responsive">
        <table class="table table-hover align-middle data-table" id="mySalary">
            <thead><tr><th>Month</th><th>Base</th><th>Deductions</th><th>Overtime</th><th>Final amount</th><th>Status</th><th class="no-sort text-end">Slip</th></tr></thead>
            <tbody>
            @foreach($salaries as $s)
                <tr>
                    <td data-order="{{ $s->month }}" class="fw-semibold">{{ $s->month_label }}</td>
                    <td>{{ number_format($s->base_salary) }}</td>
                    <td class="text-danger">- {{ number_format($s->deductions) }}</td>
                    <td class="text-success">+ {{ number_format($s->overtime_pay) }}</td>
                    <td class="fw-bold">{{ $cur }} {{ number_format($s->final_amount) }}</td>
                    <td><span class="badge {{ $s->status === 'Paid' ? 'bg-success-subtle text-success-emphasis' : 'bg-warning-subtle text-warning-emphasis' }}">{{ $s->status }}</span></td>
                    <td class="text-end"><a href="{{ route('salaries.payslip', $s) }}" target="_blank" class="btn btn-soft btn-icon"><i class="bi bi-printer"></i></a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
        @if($salaries->isEmpty())<div class="empty-state"><i class="bi bi-wallet2"></i>No salary slip yet</div>@endif
    </div>
</div>
@endsection
