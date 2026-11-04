@extends('layouts.app')
@section('title', 'Attendance Sheet')

@section('content')
<div class="page-head fade-up">
    <div><h1>Monthly Attendance Sheet</h1>
        <div class="sub">{{ \Carbon\Carbon::parse($month.'-01')->format('F Y') }} &middot; {{ count($rows) }} employees</div></div>
    <form method="GET"><input type="month" name="month" value="{{ $month }}" class="form-control" onchange="this.form.submit()"></form>
</div>

<div class="d-flex flex-wrap gap-3 small mb-3" data-aos="fade-up">
    <span><span class="cell cell-P">P</span> Present</span>
    <span><span class="cell cell-L">L</span> Late</span>
    <span><span class="cell cell-H">H</span> Half day</span>
    <span><span class="cell cell-A">A</span> Absent</span>
    <span><span class="cell cell-W">W</span> Weekend</span>
</div>

<div class="card" data-aos="fade-up">
    <div class="sheet-wrap">
        <table class="sheet w-100">
            <thead>
                <tr>
                    <th class="name-col">Employee</th>
                    @for($d = 1; $d <= $daysInMonth; $d++)<th class="{{ $weekendDays[$d] ? 'weekend' : '' }}">{{ $d }}</th>@endfor
                    <th>P</th><th>L</th><th>A</th><th>OT hrs</th>
                </tr>
            </thead>
            <tbody>
            @forelse($rows as $row)
                @php $s = $row['summary']; @endphp
                <tr>
                    <td class="name-col">
                        <div class="user-cell">@include('partials.avatar', ['user' => $row['employee'], 'size' => 30])
                            <div><div class="n">{{ $row['employee']->name }}</div></div></div>
                    </td>
                    @for($d = 1; $d <= $daysInMonth; $d++)
                        @php $code = $s['cells'][$d] ?? ''; @endphp
                        <td class="{{ $weekendDays[$d] ? 'weekend' : '' }}">
                            @if($code === '-')<span class="cell cell-dash">-</span>
                            @elseif($code !== '')<span class="cell cell-{{ $code }}">{{ $code }}</span>@endif
                        </td>
                    @endfor
                    <td class="fw-bold text-success">{{ $s['present_days'] + 0 }}</td>
                    <td class="fw-bold text-warning">{{ $s['late_days'] }}</td>
                    <td class="fw-bold text-danger">{{ $s['absent_days'] + 0 }}</td>
                    <td class="fw-bold">{{ $s['overtime_hours'] }}</td>
                </tr>
            @empty
                <tr><td colspan="{{ $daysInMonth + 5 }}"><div class="empty-state"><i class="bi bi-people"></i>No employees to show</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
