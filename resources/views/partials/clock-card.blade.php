{{-- Check In / Check Out card. Needs $todayRecord (Attendance or null) --}}
<div class="clock-card h-100">
    <div class="small text-white-50 position-relative" style="z-index:1">Today &middot; {{ now()->format('l, d M Y') }}</div>

    @if(! $todayRecord)
        {{-- 1) not checked in yet --}}
        <div class="big my-3" id="bigClock">--:--:--</div>
        <form method="POST" action="{{ route('attendance.checkin') }}" class="position-relative" style="z-index:1">
            @csrf
            <button class="btn btn-light btn-lg fw-bold px-5 btn-pulse"><i class="bi bi-box-arrow-in-right me-2"></i>Check In</button>
        </form>
        <div class="small text-white-50 mt-3 position-relative" style="z-index:1">Office starts at {{ \Carbon\Carbon::parse(config('worktrack.office_start'))->format('h:i A') }}</div>
    @elseif(! $todayRecord->check_out)
        {{-- 2) working now: running timer --}}
        <div class="small mt-2 position-relative" style="z-index:1">Checked in at <b>{{ \Carbon\Carbon::parse($todayRecord->check_in)->format('h:i A') }}</b>
            <span class="badge {{ $todayRecord->status_class }} ms-1">{{ $todayRecord->status }}</span></div>
        @php
            $startIso = \Carbon\Carbon::parse($todayRecord->date->toDateString().' '.$todayRecord->check_in)->toIso8601String();
            // money earned per second = monthly salary / 22 days / standard hours / 3600
            $perSecond = ((float) auth()->user()->base_salary) / 22 / config('worktrack.standard_hours') / 3600;
        @endphp
        <div class="big my-3" id="workTimer" data-start="{{ $startIso }}">00:00:00</div>
        @if($perSecond > 0)
            <div class="earn-box">Estimated earnings today (live)
                <b id="earnToday" data-start="{{ $startIso }}" data-rate="{{ $perSecond }}" data-currency="{{ config('worktrack.currency') }}">0.00</b></div><br>
        @endif
        <form method="POST" action="{{ route('attendance.checkout') }}" class="js-confirm position-relative" style="z-index:1"
              data-title="Check out now?" data-text="Your working hours will be saved." data-confirm="Yes, check out">
            @csrf
            <button class="btn btn-light btn-lg fw-bold px-5 btn-pulse"><i class="bi bi-box-arrow-right me-2"></i>Check Out</button>
        </form>
    @else
        {{-- 3) day finished --}}
        <div class="big my-3"><i class="bi bi-check-circle"></i> Done</div>
        <div class="position-relative" style="z-index:1">
            In <b>{{ \Carbon\Carbon::parse($todayRecord->check_in)->format('h:i A') }}</b> &middot;
            Out <b>{{ \Carbon\Carbon::parse($todayRecord->check_out)->format('h:i A') }}</b><br>
            Worked <b>{{ number_format($todayRecord->working_hours, 2) }}</b> hrs
            @if($todayRecord->overtime_hours > 0) &middot; Overtime <b>{{ number_format($todayRecord->overtime_hours, 2) }}</b> hrs @endif
        </div>
    @endif
</div>

@if(! $todayRecord)
@push('scripts')
<script>
    // Big live clock shown before check-in
    setInterval(function () { $('#bigClock').text(new Date().toLocaleTimeString('en-GB')); }, 1000);
    $('#bigClock').text(new Date().toLocaleTimeString('en-GB'));
</script>
@endpush
@endif
