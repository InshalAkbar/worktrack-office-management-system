<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\User;
use App\Services\AttendanceService;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    // Admin reports: task performance, attendance summary, department cost
    public function index(Request $request, AttendanceService $service)
    {
        $month = $service->normalizeMonth($request->input('month'));

        // 1) Task performance of every employee
        $taskReport = User::active()
            ->withCount([
                'tasks',
                'tasks as done_count'    => fn ($q) => $q->where('status', 'Completed'),
                'tasks as overdue_count' => fn ($q) => $q->where('status', '!=', 'Completed')->where('deadline', '<', now()),
            ])
            ->orderBy('name')->get();

        // 2) Attendance summary of the selected month
        $attendanceReport = [];
        foreach (User::active()->orderBy('name')->get() as $employee) {
            $attendanceReport[] = ['employee' => $employee, 'summary' => $service->monthSummary($employee, $month)];
        }

        // 3) Department headcount and salary cost
        $departments = Department::withCount('users')->withSum('users', 'base_salary')->orderBy('name')->get();

        return view('reports.index', compact('month', 'taskReport', 'attendanceReport', 'departments'));
    }
}
