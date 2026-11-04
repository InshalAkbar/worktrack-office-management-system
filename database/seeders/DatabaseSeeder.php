<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Department;
use App\Models\Salary;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;
use App\Services\PayrollService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

// Creates demo data so the system looks "alive" on the first run.
// Every demo account has the password:  password
class DatabaseSeeder extends Seeder
{
    public function run(PayrollService $payroll): void
    {
        mt_srand(42); // same random numbers every time

        // ---------- Departments ----------
        $dep = [];
        foreach ([
            'Management'        => 'CEO office and top management',
            'Human Resources'   => 'Hiring, salaries and employee welfare',
            'Engineering'       => 'Software development, QA and design',
            'Sales & Marketing' => 'Clients, sales and promotions',
            'Finance'           => 'Accounts, billing and payments',
        ] as $name => $description) {
            $dep[$name] = Department::create(['name' => $name, 'description' => $description]);
        }

        // ---------- Users ----------
        // make(): small helper to create a user quickly
        $make = function (array $data) {
            $user = User::create($data + ['password' => 'password', 'status' => 'active']);
            $user->update(['employee_code' => 'WT-'.str_pad($user->id, 4, '0', STR_PAD_LEFT)]);
            return $user;
        };

        $ceo = $make([
            'name' => 'Hamza Qureshi', 'email' => 'admin@worktrack.com', 'role' => 'admin',
            'designation' => 'CEO', 'department_id' => $dep['Management']->id, 'phone' => '0300-1110001',
            'gender' => 'Male', 'joining_date' => '2022-01-10', 'date_of_birth' => '1985-04-12',
            'base_salary' => 400000, 'overtime_rate' => 0, 'address' => 'DHA Phase 6, Karachi',
        ]);

        $hr = $make([
            'name' => 'Sana Malik', 'email' => 'hr@worktrack.com', 'role' => 'admin',
            'designation' => 'HR Head', 'department_id' => $dep['Human Resources']->id, 'manager_id' => $ceo->id,
            'phone' => '0300-1110002', 'gender' => 'Female', 'joining_date' => '2022-03-01',
            'base_salary' => 150000, 'overtime_rate' => 0, 'address' => 'Gulshan-e-Iqbal, Karachi',
        ]);

        $techManager = $make([
            'name' => 'Bilal Ahmed', 'email' => 'manager@worktrack.com', 'role' => 'manager',
            'designation' => 'Engineering Manager', 'department_id' => $dep['Engineering']->id, 'manager_id' => $ceo->id,
            'phone' => '0300-1110003', 'gender' => 'Male', 'joining_date' => '2022-06-15',
            'base_salary' => 220000, 'overtime_rate' => 800, 'address' => 'Clifton, Karachi',
        ]);

        $salesManager = $make([
            'name' => 'Farah Siddiqui', 'email' => 'sales.manager@worktrack.com', 'role' => 'manager',
            'designation' => 'Sales Manager', 'department_id' => $dep['Sales & Marketing']->id, 'manager_id' => $ceo->id,
            'phone' => '0300-1110004', 'gender' => 'Female', 'joining_date' => '2023-02-01',
            'base_salary' => 180000, 'overtime_rate' => 700, 'address' => 'North Nazimabad, Karachi',
        ]);

        $ali = $make([
            'name' => 'Ali Raza', 'email' => 'employee@worktrack.com', 'role' => 'employee',
            'designation' => 'Laravel Developer', 'department_id' => $dep['Engineering']->id, 'manager_id' => $techManager->id,
            'phone' => '0300-2220001', 'gender' => 'Male', 'joining_date' => '2024-01-08',
            'base_salary' => 120000, 'overtime_rate' => 500, 'address' => 'Gulistan-e-Jauhar, Karachi',
        ]);

        $zainab = $make([
            'name' => 'Zainab Noor', 'email' => 'zainab@worktrack.com', 'role' => 'employee',
            'designation' => 'UI/UX Designer', 'department_id' => $dep['Engineering']->id, 'manager_id' => $techManager->id,
            'phone' => '0300-2220002', 'gender' => 'Female', 'joining_date' => '2024-05-20',
            'base_salary' => 95000, 'overtime_rate' => 400, 'address' => 'Bahadurabad, Karachi',
        ]);

        $usman = $make([
            'name' => 'Usman Tariq', 'email' => 'usman@worktrack.com', 'role' => 'employee',
            'designation' => 'QA Engineer', 'department_id' => $dep['Engineering']->id, 'manager_id' => $techManager->id,
            'phone' => '0300-2220003', 'gender' => 'Male', 'joining_date' => '2025-02-03',
            'base_salary' => 85000, 'overtime_rate' => 350, 'address' => 'Malir, Karachi',
        ]);

        $hassan = $make([
            'name' => 'Hassan Sheikh', 'email' => 'hassan@worktrack.com', 'role' => 'employee',
            'designation' => 'Sales Executive', 'department_id' => $dep['Sales & Marketing']->id, 'manager_id' => $salesManager->id,
            'phone' => '0300-2220004', 'gender' => 'Male', 'joining_date' => '2024-09-02',
            'base_salary' => 70000, 'overtime_rate' => 300, 'address' => 'Saddar, Karachi',
        ]);

        $mariam = $make([
            'name' => 'Mariam Khan', 'email' => 'mariam@worktrack.com', 'role' => 'employee',
            'designation' => 'Marketing Executive', 'department_id' => $dep['Sales & Marketing']->id, 'manager_id' => $salesManager->id,
            'phone' => '0300-2220005', 'gender' => 'Female', 'joining_date' => '2025-06-16',
            'base_salary' => 75000, 'overtime_rate' => 300, 'address' => 'PECHS, Karachi',
        ]);

        $imran = $make([
            'name' => 'Imran Shah', 'email' => 'imran@worktrack.com', 'role' => 'employee',
            'designation' => 'Accountant', 'department_id' => $dep['Finance']->id, 'manager_id' => $hr->id,
            'phone' => '0300-2220006', 'gender' => 'Male', 'joining_date' => '2023-11-01',
            'base_salary' => 90000, 'overtime_rate' => 350, 'address' => 'Korangi, Karachi',
        ]);

        $everyone = [$ceo, $hr, $techManager, $salesManager, $ali, $zainab, $usman, $hassan, $mariam, $imran];

        // ---------- Attendance: last month + this month until yesterday ----------
        $today = now()->startOfDay();
        $from = $today->copy()->subMonthNoOverflow()->startOfMonth();
        $days = (int) round(($today->timestamp - $from->timestamp) / 86400);

        for ($i = 0; $i < $days; $i++) {
            $date = $from->copy()->addDays($i);

            if (in_array($date->dayOfWeek, config('worktrack.weekend_days'), true)) {
                continue;
            }

            foreach ($everyone as $user) {
                $roll = mt_rand(1, 100);
                if ($roll <= 5) {
                    continue; // absent: no row
                }

                $checkIn = Carbon::parse($date->toDateString().' 09:00:00')->addMinutes(mt_rand(-10, 40));
                $hours = $roll <= 10 ? mt_rand(30, 38) / 10 : mt_rand(78, 110) / 10; // 3-3.8 hrs or 7.8-11 hrs
                $checkOut = $checkIn->copy()->addMinutes((int) round($hours * 60));

                $isLate = $checkIn->gt(Carbon::parse($date->toDateString().' 09:15:00'));
                $status = $hours < config('worktrack.half_day_hours') ? 'Half Day' : ($isLate ? 'Late' : 'Present');

                Attendance::create([
                    'employee_id'    => $user->id,
                    'date'           => $date->toDateString(),
                    'check_in'       => $checkIn->format('H:i:s'),
                    'check_out'      => $checkOut->format('H:i:s'),
                    'status'         => $status,
                    'working_hours'  => $hours,
                    'overtime_hours' => max(0, round($hours - config('worktrack.standard_hours'), 2)),
                ]);
            }
        }

        // Today: everyone except Ali already checked in (so you can test Check In with Ali)
        foreach ($everyone as $user) {
            if ($user->id === $ali->id || in_array($today->dayOfWeek, config('worktrack.weekend_days'), true)) {
                continue;
            }
            Attendance::create([
                'employee_id' => $user->id,
                'date'        => $today->toDateString(),
                'check_in'    => sprintf('09:%02d:00', mt_rand(0, 12)),
                'status'      => 'Present',
            ]);
        }

        // ---------- Salaries of last month (first 6 paid, rest unpaid) ----------
        $lastMonth = $today->copy()->subMonthNoOverflow()->format('Y-m');
        foreach ($everyone as $index => $user) {
            Salary::create($payroll->calculate($user, $lastMonth) + [
                'employee_id' => $user->id,
                'month'       => $lastMonth,
                'status'      => $index < 6 ? 'Paid' : 'Unpaid',
                'paid_at'     => $index < 6 ? now()->startOfMonth()->addDays(2) : null,
            ]);
        }

        // ---------- Tasks ----------
        $tasks = [
            // title, description, assignee, creator, deadline, priority, status
            ['Build employee login page', 'Create login with role-based redirect.', $ali, $techManager, now()->addDays(3), 'High', 'In Progress'],
            ['Fix attendance report bug', 'Late status is not showing for 9:20 check-in.', $ali, $techManager, now()->subDays(1), 'High', 'Pending'],
            ['Prepare API documentation', 'Document all task and attendance endpoints.', $ali, $techManager, now()->addDays(6), 'Medium', 'Waiting for Approval'],
            ['Design dashboard mockups', 'Figma screens for admin and manager dashboards.', $zainab, $techManager, now()->addDays(2), 'High', 'In Progress'],
            ['Create app icon set', 'Simple icon set for the sidebar.', $zainab, $techManager, now()->subDays(3), 'Low', 'Completed'],
            ['Test salary calculation', 'Check deductions with 3 absent days.', $usman, $techManager, now()->addDays(4), 'Medium', 'Pending'],
            ['Write regression test cases', 'Cover login, tasks and attendance.', $usman, $techManager, now()->addHours(20), 'High', 'Waiting for Approval'],
            ['Call 10 new clients', 'Follow up with last week leads.', $hassan, $salesManager, now()->addDays(1), 'High', 'In Progress'],
            ['Monthly sales report', 'Prepare the sales report for the CEO.', $hassan, $salesManager, now()->addDays(8), 'Medium', 'Pending'],
            ['Social media campaign', 'Plan 2 weeks of posts for the new launch.', $mariam, $salesManager, now()->addDays(5), 'Medium', 'In Progress'],
            ['Newsletter draft', 'Write the November newsletter.', $mariam, $salesManager, now()->subDays(2), 'Low', 'Pending'],
            ['Reconcile vendor invoices', 'Match invoices with bank statements.', $imran, $hr, now()->addDays(7), 'Medium', 'Pending'],
            ['Review team performance', 'Monthly review of the engineering team.', $techManager, $ceo, now()->addDays(10), 'High', 'Pending'],
        ];

        foreach ($tasks as [$title, $description, $assignee, $creator, $deadline, $priority, $status]) {
            $task = Task::create([
                'title'        => $title,
                'description'  => $description,
                'assigned_to'  => $assignee->id,
                'assigned_by'  => $creator->id,
                'deadline'     => $deadline,
                'priority'     => $priority,
                'status'       => $status,
                'completed_at' => $status === 'Completed' ? now()->subDays(1) : null,
                'approved_by'  => $status === 'Completed' ? $creator->id : null,
            ]);

            if ($status === 'Waiting for Approval') {
                TaskComment::create([
                    'task_id' => $task->id,
                    'user_id' => $assignee->id,
                    'comment' => 'Work is finished, please review and approve.',
                ]);
            }
        }
    }
}
