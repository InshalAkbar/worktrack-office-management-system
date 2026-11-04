<?php

namespace App\Services;

use App\Models\User;

// Salary calculation lives here, so the controller and the seeder use the SAME formula.
class PayrollService
{
    public function __construct(private AttendanceService $attendance)
    {
    }

    /*
     *   per day salary = base salary / working days of the month
     *   deductions     = per day salary x (absent days + days before joining)
     *   overtime pay   = overtime hours x overtime rate
     *   final amount   = base salary - deductions + overtime pay
     */
    public function calculate(User $employee, string $month): array
    {
        $summary = $this->attendance->monthSummary($employee, $month);

        $base = (float) $employee->base_salary;
        $perDay = $summary['working_days'] > 0 ? $base / $summary['working_days'] : 0;
        $deductions = round($perDay * ($summary['absent_days'] + $summary['before_join']), 2);
        $overtimePay = round($summary['overtime_hours'] * (float) $employee->overtime_rate, 2);

        return [
            'base_salary'    => $base,
            'working_days'   => $summary['working_days'],
            'present_days'   => $summary['present_days'],
            'absent_days'    => $summary['absent_days'],
            'overtime_hours' => $summary['overtime_hours'],
            'overtime_pay'   => $overtimePay,
            'deductions'     => $deductions,
            'final_amount'   => max(0, round($base - $deductions + $overtimePay, 2)),
        ];
    }
}
