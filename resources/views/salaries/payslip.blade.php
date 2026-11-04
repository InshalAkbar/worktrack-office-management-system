<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Payslip - {{ $salary->employee->name }} - {{ $salary->month_label }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/worktrack.css') }}" rel="stylesheet">
</head>
<body class="py-4">
@php $cur = config('worktrack.currency'); @endphp
<div class="container" style="max-width:760px">
    <div class="no-print text-end mb-3"><button class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer me-1"></i> Print / Save as PDF</button></div>
    <div class="card"><div class="card-body p-4 p-md-5">
        <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-4">
            <div><div class="fs-3 fw-bold text-success"><i class="bi bi-diagram-3-fill"></i> Worktrack</div><div class="text-muted">Salary slip</div></div>
            <div class="text-end"><div class="fw-bold fs-5">{{ $salary->month_label }}</div>
                <span class="badge {{ $salary->status === 'Paid' ? 'bg-success' : 'bg-warning text-body' }}">{{ $salary->status }}</span></div>
        </div>
        <div class="row mb-4">
            <div class="col-6"><div class="text-muted small">Employee</div><div class="fw-bold">{{ $salary->employee->name }}</div>
                <div class="small">{{ $salary->employee->designation }} &middot; {{ $salary->employee->department->name ?? '' }}</div></div>
            <div class="col-6 text-end"><div class="text-muted small">Employee code</div><div class="fw-bold">{{ $salary->employee->employee_code }}</div>
                @if($salary->paid_at)<div class="small">Paid on {{ $salary->paid_at->format('d M Y') }}</div>@endif</div>
        </div>
        <table class="table">
            <tbody>
                <tr><td>Base salary</td><td class="text-end">{{ $cur }} {{ number_format($salary->base_salary, 2) }}</td></tr>
                <tr><td>Working days / Present days</td><td class="text-end">{{ $salary->working_days }} / {{ $salary->present_days + 0 }}</td></tr>
                <tr><td>Absent days</td><td class="text-end">{{ $salary->absent_days + 0 }}</td></tr>
                <tr class="text-danger"><td>Deductions (absence)</td><td class="text-end">- {{ $cur }} {{ number_format($salary->deductions, 2) }}</td></tr>
                <tr class="text-success"><td>Overtime ({{ $salary->overtime_hours + 0 }} hours)</td><td class="text-end">+ {{ $cur }} {{ number_format($salary->overtime_pay, 2) }}</td></tr>
                <tr class="table-light fw-bold fs-5"><td>Net salary</td><td class="text-end">{{ $cur }} {{ number_format($salary->final_amount, 2) }}</td></tr>
            </tbody>
        </table>
        <div class="text-muted small mt-4">This is a computer generated slip. No signature required.</div>
    </div></div>
</div>
</body>
</html>
