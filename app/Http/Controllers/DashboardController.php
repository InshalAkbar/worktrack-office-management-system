<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Department;
use App\Models\Salary;
use App\Models\Task;
use App\Models\User;
use App\Services\AttendanceService;
use Illuminate\Http\RedirectResponse;

class DashboardController extends Controller
{
    // /dashboard just forwards the user to the dashboard of his role
    public function index(): RedirectResponse
    {
        return redirect()->route(auth()->user()->dashboardRoute());
    }

    // ---------------- ADMIN ----------------
    public function admin()
    {
        $today = now()->toDateString();
        $month = now()->format('Y-m');

        // The 4 stat cards
        $stats = [
            'employees'       => User::active()->count(),
            'pending_tasks'   => Task::where('status', 'Pending')->count(),
            'today_present'   => Attendance::whereDate('date', $today)->count(),
            'salary_paid'     => (float) Salary::where('status', 'Paid')->sum('final_amount'),
            'salary_paid_now' => (float) Salary::where('status', 'Paid')->where('month', $month)->sum('final_amount'),
            'overdue_tasks'   => Task::where('status', '!=', 'Completed')->where('deadline', '<', now())->count(),
        ];

        // Chart 1: tasks by status (make sure all 4 statuses exist, even with 0)
        $counted = Task::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $taskChart = [];
        foreach (Task::STATUSES as $status) {
            $taskChart[$status] = (int) ($counted[$status] ?? 0);
        }

        // Chart 2: attendance of the last 7 days
        $attendanceChart = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $attendanceChart[$day->format('D d')] = Attendance::whereDate('date', $day->toDateString())->count();
        }

        // Chart 3: employees per department
        $departmentChart = Department::withCount('users')->orderBy('name')->pluck('users_count', 'name');

        $recentTasks = Task::with('assignee')->latest()->take(6)->get();
        $newJoiners = User::with('department')->latest()->take(5)->get();

        return view('dashboards.admin', compact(
            'stats', 'taskChart', 'attendanceChart', 'departmentChart', 'recentTasks', 'newJoiners'
        ));
    }

    // ---------------- MANAGER ----------------
    public function manager()
    {
        $manager = auth()->user();
        $teamIds = $manager->teamMembers()->pluck('id');

        $teamTasks = Task::whereIn('assigned_to', $teamIds);

        $stats = [
            'team_size'     => $teamIds->count(),
            'team_tasks'    => (clone $teamTasks)->count(),
            'overdue'       => (clone $teamTasks)->where('status', '!=', 'Completed')->where('deadline', '<', now())->count(),
            'waiting'       => (clone $teamTasks)->where('status', 'Waiting for Approval')->count(),
            'team_present'  => Attendance::whereIn('employee_id', $teamIds)->whereDate('date', now()->toDateString())->count(),
        ];

        $counted = (clone $teamTasks)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $taskChart = [];
        foreach (Task::STATUSES as $status) {
            $taskChart[$status] = (int) ($counted[$status] ?? 0);
        }

        // Tasks waiting for this manager's approval
        $approvalList = Task::with('assignee')
            ->whereIn('assigned_to', $teamIds)
            ->where('status', 'Waiting for Approval')
            ->latest('updated_at')->take(6)->get();

        // Nearest deadlines of open tasks
        $upcoming = Task::with('assignee')
            ->whereIn('assigned_to', $teamIds)
            ->where('status', '!=', 'Completed')
            ->orderBy('deadline')->take(6)->get();

        return view('dashboards.manager', compact('stats', 'taskChart', 'approvalList', 'upcoming'));
    }

    // ---------------- EMPLOYEE ----------------
    public function employee(AttendanceService $attendanceService)
    {
        $user = auth()->user();

        $counted = Task::where('assigned_to', $user->id)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $taskCounts = [];
        foreach (Task::STATUSES as $status) {
            $taskCounts[$status] = (int) ($counted[$status] ?? 0);
        }

        $overdue = Task::where('assigned_to', $user->id)->where('status', '!=', 'Completed')->where('deadline', '<', now())->count();

        $myTasks = Task::with('creator')
            ->where('assigned_to', $user->id)
            ->where('status', '!=', 'Completed')
            ->orderBy('deadline')->take(6)->get();

        $todayRecord = Attendance::where('employee_id', $user->id)->whereDate('date', now()->toDateString())->first();
        $summary = $attendanceService->monthSummary($user, now()->format('Y-m'));

        return view('dashboards.employee', compact('taskCounts', 'overdue', 'myTasks', 'todayRecord', 'summary'));
    }
}
