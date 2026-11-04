<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\User;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function __construct(private AttendanceService $service)
    {
    }

    // My attendance page: Check In / Check Out buttons + my monthly history
    public function my(Request $request)
    {
        $user = auth()->user();
        $month = $this->service->normalizeMonth($request->input('month'));
        $start = Carbon::parse($month.'-01');

        $records = Attendance::where('employee_id', $user->id)
            ->whereBetween('date', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()])
            ->orderByDesc('date')
            ->get();

        $todayRecord = Attendance::where('employee_id', $user->id)->whereDate('date', now()->toDateString())->first();
        $summary = $this->service->monthSummary($user, $month);

        return view('attendance.my', compact('records', 'todayRecord', 'summary', 'month'));
    }

    // Check In
    public function checkIn(): RedirectResponse
    {
        $user = auth()->user();
        $now = now();

        $already = Attendance::where('employee_id', $user->id)->whereDate('date', $now->toDateString())->exists();
        if ($already) {
            return back()->with('error', 'You have already checked in today.');
        }

        // After office start + grace minutes = Late
        $lateLimit = Carbon::parse($now->toDateString().' '.config('worktrack.office_start'))
            ->addMinutes(config('worktrack.late_after_minutes'));

        Attendance::create([
            'employee_id' => $user->id,
            'date'        => $now->toDateString(),
            'check_in'    => $now->format('H:i:s'),
            'status'      => $now->greaterThan($lateLimit) ? 'Late' : 'Present',
        ]);

        return back()->with('success', 'Checked in at '.$now->format('h:i A').'. Have a great day!');
    }

    // Check Out: calculate working hours and overtime
    public function checkOut(): RedirectResponse
    {
        $user = auth()->user();
        $now = now();

        $attendance = Attendance::where('employee_id', $user->id)->whereDate('date', $now->toDateString())->first();

        if (! $attendance) {
            return back()->with('error', 'Please check in first.');
        }
        if ($attendance->check_out) {
            return back()->with('error', 'You have already checked out today.');
        }

        $checkIn = Carbon::parse($attendance->date->toDateString().' '.$attendance->check_in);
        $hours = round(($now->timestamp - $checkIn->timestamp) / 3600, 2);   // seconds -> hours
        $overtime = max(0, round($hours - config('worktrack.standard_hours'), 2));

        $status = $attendance->status;
        if ($hours < config('worktrack.half_day_hours')) {
            $status = 'Half Day';   // worked too few hours
        }

        $attendance->update([
            'check_out'      => $now->format('H:i:s'),
            'working_hours'  => $hours,
            'overtime_hours' => $overtime,
            'status'         => $status,
        ]);

        return back()->with('success', 'Checked out. You worked '.number_format($hours, 2).' hours today.');
    }

    // Monthly attendance sheet for Admin (everyone) and Manager (his team)
    public function sheet(Request $request)
    {
        $viewer = auth()->user();
        $month = $this->service->normalizeMonth($request->input('month'));
        $start = Carbon::parse($month.'-01');

        $employees = $viewer->isAdmin()
            ? User::active()->orderBy('name')->get()
            : $viewer->teamMembers()->active()->orderBy('name')->get();

        // One query for the whole month, then group by employee
        $all = Attendance::whereIn('employee_id', $employees->pluck('id'))
            ->whereBetween('date', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()])
            ->get()
            ->groupBy('employee_id');

        $rows = [];
        foreach ($employees as $employee) {
            $mine = ($all->get($employee->id) ?? collect())->keyBy(fn ($r) => $r->date->toDateString());
            $rows[] = ['employee' => $employee, 'summary' => $this->service->monthSummary($employee, $month, $mine)];
        }

        $daysInMonth = $start->daysInMonth;
        $weekendDays = [];
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $weekendDays[$d] = $this->service->isWeekend($start->copy()->addDays($d - 1));
        }

        return view('attendance.sheet', compact('rows', 'month', 'daysInMonth', 'weekendDays'));
    }
}
