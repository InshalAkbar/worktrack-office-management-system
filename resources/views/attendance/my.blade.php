@extends('layouts.app')
@section('title', 'My Attendance')

@section('content')
<div class="page-head fade-up">
    <div><h1>My Attendance</h1><div class="sub">Check in when you arrive, check out when you leave.</div></div>
    <form method="GET" class="d-flex gap-2">
        <input type="month" name="month" value="{{ $month }}" class="form-control" max="{{ now()->format('Y-m') }}" onchange="this.form.submit()">
    </form>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-4" data-aos="fade-up">@include('partials.clock-card', ['todayRecord' => $todayRecord])</div>
    <div class="col-lg-8">
        <div class="row g-3">
            @foreach([
                ['Present days', $summary['present_days'], 'tone-green', 'bi-check-circle-fill'],
                ['Late', $summary['late_days'], 'tone-orange', 'bi-alarm-fill'],
                ['Absent days', $summary['absent_days'], 'tone-red', 'bi-x-circle-fill'],
                ['Overtime hours', $summary['overtime_hours'], 'tone-blue', 'bi-lightning-charge-fill'],
            ] as $i => [$label, $value, $tone, $icon])
                <div class="col-6 col-md-3" data-aos="fade-up" data-aos-delay="{{ $i * 70 }}">
                    <div class="card stat-card {{ $tone }}">
                        <div class="icon"><i class="bi {{ $icon }}"></i></div>
                        <div class="value" data-count="{{ $value }}" data-decimals="{{ fmod($value, 1) ? 1 : 0 }}">0</div>
                        <div class="label">{{ $label }}</div>
                    </div>
                </div>
            @endforeach
            <div class="col-12" data-aos="fade-up">
                <div class="card"><div class="card-body">
                    <div class="small fw-semibold mb-2">{{ \Carbon\Carbon::parse($month.'-01')->format('F Y') }} at a glance</div>
                    <div class="d-flex flex-wrap gap-1">
                        @foreach($summary['cells'] as $day => $code)
                            @if($code !== '')
                                <span class="cell cell-{{ $code === '-' ? 'dash' : $code }}" title="Day {{ $day }}">{{ $code }}</span>
                            @else
                                <span class="cell cell-W" title="Day {{ $day }}">&middot;</span>
                            @endif
                        @endforeach
                    </div>
                    <div class="small text-muted mt-2">P = present, L = late, H = half day, A = absent, W = weekend</div>
                </div></div>
            </div>
        </div>
    </div>
</div>

<div class="card" data-aos="fade-up">
    <div class="card-header">Attendance history</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle data-table" id="myAttendance" data-order-col="0" data-order-dir="desc">
            <thead><tr><th>Date</th><th>Day</th><th>Check in</th><th>Check out</th><th>Hours</th><th>Overtime</th><th>Status</th></tr></thead>
            <tbody>
            @foreach($records as $r)
                <tr>
                    <td data-order="{{ $r->date->format('Y-m-d') }}">{{ $r->date->format('d M Y') }}</td>
                    <td>{{ $r->date->format('l') }}</td>
                    <td>{{ $r->check_in ? \Carbon\Carbon::parse($r->check_in)->format('h:i A') : '-' }}</td>
                    <td>{{ $r->check_out ? \Carbon\Carbon::parse($r->check_out)->format('h:i A') : '-' }}</td>
                    <td>{{ number_format($r->working_hours, 2) }}</td>
                    <td>{{ $r->overtime_hours > 0 ? number_format($r->overtime_hours, 2) : '-' }}</td>
                    <td><span class="badge {{ $r->status_class }}">{{ $r->status }}</span></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
