<?php

namespace App\Http\Controllers;

use App\Models\Salary;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\PayrollService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SalaryController extends Controller
{
    public function __construct(private AttendanceService $service, private PayrollService $payroll)
    {
    }

    // Admin: salary list of one month
    public function index(Request $request)
    {
        $month = $this->service->normalizeMonth($request->input('month'));

        $salaries = Salary::with('employee.department')->where('month', $month)->get();

        $totals = [
            'payable' => (float) $salaries->sum('final_amount'),
            'paid'    => (float) $salaries->where('status', 'Paid')->sum('final_amount'),
            'unpaid'  => (float) $salaries->where('status', 'Unpaid')->sum('final_amount'),
        ];

        return view('salaries.index', compact('salaries', 'month', 'totals'));
    }

    // Auto-calculate the salary of every active employee for a month.
    public function generate(Request $request): RedirectResponse
    {
        $month = $this->service->normalizeMonth($request->input('month'));
        $monthEnd = \Carbon\Carbon::parse($month.'-01')->endOfMonth();

        $created = 0;

        foreach (User::active()->where('base_salary', '>', 0)->get() as $employee) {
            // Skip people who joined after this month
            if ($employee->joining_date && $employee->joining_date->gt($monthEnd)) {
                continue;
            }

            // Never touch a salary that is already paid
            $existing = Salary::where('employee_id', $employee->id)->where('month', $month)->first();
            if ($existing && $existing->status === 'Paid') {
                continue;
            }

            // The formula is in PayrollService (see that file for the explanation)
            $figures = $this->payroll->calculate($employee, $month);

            Salary::updateOrCreate(
                ['employee_id' => $employee->id, 'month' => $month],
                $figures + ['status' => 'Unpaid']
            );
            $created++;
        }

        return redirect()->route('salaries.index', ['month' => $month])
            ->with('success', "Salary calculated for {$created} employee(s).");
    }

    // Mark one salary as paid
    public function pay(Salary $salary): RedirectResponse
    {
        $salary->update(['status' => 'Paid', 'paid_at' => now()]);

        return back()->with('success', 'Salary marked as Paid.');
    }

    // Employee: my own salary history
    public function mine()
    {
        $salaries = Salary::where('employee_id', auth()->id())->latest('month')->get();

        return view('salaries.mine', compact('salaries'));
    }

    // Printable payslip (Admin, or the owner of the salary)
    public function payslip(Salary $salary)
    {
        abort_unless(auth()->user()->isAdmin() || (int) $salary->employee_id === auth()->id(), 403);

        $salary->load('employee.department');

        return view('salaries.payslip', compact('salary'));
    }
}
