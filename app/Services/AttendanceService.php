<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;

// Keeps all "how do we count attendance?" rules in one place.
// The monthly sheet, the reports and the salary calculation all use this class.
class AttendanceService
{
    // Make sure the month string is valid ("2026-11"). If not, use the current month.
    public function normalizeMonth(?string $month): string
    {
        try {
            if ($month && preg_match('/^\d{4}-\d{2}$/', $month)) {
                return Carbon::parse($month.'-01')->format('Y-m');
            }
        } catch (\Throwable $e) {
            // fall through to the default below
        }

        return now()->format('Y-m');
    }

    public function isWeekend(Carbon $date): bool
    {
        return in_array($date->dayOfWeek, config('worktrack.weekend_days'), true);
    }

    /**
     * Build the attendance summary of ONE employee for ONE month.
     *
     * Rules:
     *  - Weekends are off days.
     *  - A working day in the past with no record = Absent.
     *  - Today without a record is NOT absent yet (the day is not finished).
     *  - Half Day counts as 0.5 present and 0.5 absent.
     *  - Days before the joining date are ignored.
     */
    public function monthSummary(User $user, string $month, $records = null): array
    {
        $start = Carbon::parse($month.'-01')->startOfDay();
        $daysInMonth = $start->daysInMonth;
        $today = now()->startOfDay();
        $joined = $user->joining_date ? $user->joining_date->copy()->startOfDay() : null;

        // Load this month's attendance rows (keyed by date) if the caller did not give them
        if ($records === null) {
            $records = Attendance::where('employee_id', $user->id)
                ->whereBetween('date', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()])
                ->get()
                ->keyBy(fn ($row) => $row->date->toDateString());
        }

        $monthWorkingDays = 0;   // working days in the whole month (used to find per-day salary)
        $present = 0.0;
        $late = 0;
        $half = 0;
        $absent = 0.0;
        $beforeJoin = 0;         // working days before the employee joined
        $overtime = 0.0;
        $cells = [];             // day number => code (P, L, H, A, W, -, or empty)

        for ($i = 0; $i < $daysInMonth; $i++) {
            $day = $start->copy()->addDays($i);
            $number = $day->day;
            $weekend = $this->isWeekend($day);
            $record = $records->get($day->toDateString());

            if (! $weekend) {
                $monthWorkingDays++;
            }

            // Day is before the employee joined
            if ($joined && $day->lt($joined)) {
                if (! $weekend) {
                    $beforeJoin++;
                }
                $cells[$number] = '';
                continue;
            }

            if ($record) {
                $overtime += (float) $record->overtime_hours;

                if ($weekend) {
                    $cells[$number] = 'P'; // worked on an off day, not counted in present days
                    continue;
                }

                if ($record->status === 'Half Day') {
                    $half++;
                    $present += 0.5;
                    $absent += 0.5;
                    $cells[$number] = 'H';
                } elseif ($record->status === 'Late') {
                    $late++;
                    $present += 1;
                    $cells[$number] = 'L';
                } else {
                    $present += 1;
                    $cells[$number] = 'P';
                }
            } elseif ($weekend) {
                $cells[$number] = 'W';
            } elseif ($day->gt($today)) {
                $cells[$number] = '';      // future day
            } elseif ($day->eq($today)) {
                $cells[$number] = '-';     // today, not checked in yet
            } else {
                $absent += 1;
                $cells[$number] = 'A';
            }
        }

        return [
            'working_days'   => $monthWorkingDays,
            'present_days'   => $present,
            'late_days'      => $late,
            'half_days'      => $half,
            'absent_days'    => $absent,
            'before_join'    => $beforeJoin,
            'overtime_hours' => round($overtime, 2),
            'cells'          => $cells,
        ];
    }
}
