<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Task;
use App\Models\User;
use App\Services\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    // List: Admin sees everybody, Manager sees only his team
    public function index()
    {
        $user = auth()->user();

        $employees = $user->isAdmin()
            ? User::with(['department', 'manager'])->orderBy('name')->get()
            : $user->teamMembers()->with(['department', 'manager'])->orderBy('name')->get();

        return view('employees.index', compact('employees'));
    }

    public function create()
    {
        return view('employees.form', [
            'employee'    => new User(['status' => 'active', 'role' => 'employee', 'joining_date' => now()]),
            'departments' => Department::orderBy('name')->get(),
            'managers'    => User::whereIn('role', ['admin', 'manager'])->active()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules());

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('photos', 'public');
        }

        $data['overtime_rate'] = $data['overtime_rate'] ?? 0;

        $employee = User::create($data); // password is hashed by the model cast

        // Employee code like WT-0007, made from the id
        $employee->update(['employee_code' => 'WT-'.str_pad($employee->id, 4, '0', STR_PAD_LEFT)]);

        return redirect()->route('employees.index')->with('success', 'Employee created successfully.');
    }

    // Employee detail page
    public function show(User $employee, AttendanceService $attendanceService)
    {
        $viewer = auth()->user();

        // A manager may only open the profile of his own team members
        if ($viewer->isManager() && (int) $employee->manager_id !== $viewer->id && $employee->id !== $viewer->id) {
            abort(403, 'This employee is not in your team.');
        }

        $employee->load(['department', 'manager']);

        $taskStats = [];
        foreach (Task::STATUSES as $status) {
            $taskStats[$status] = Task::where('assigned_to', $employee->id)->where('status', $status)->count();
        }

        $summary = $attendanceService->monthSummary($employee, now()->format('Y-m'));
        $recentTasks = Task::where('assigned_to', $employee->id)->latest()->take(5)->get();
        $salaries = $viewer->isAdmin() ? $employee->salaries()->latest('month')->take(6)->get() : collect();

        return view('employees.show', compact('employee', 'taskStats', 'summary', 'recentTasks', 'salaries'));
    }

    public function edit(User $employee)
    {
        return view('employees.form', [
            'employee'    => $employee,
            'departments' => Department::orderBy('name')->get(),
            'managers'    => User::whereIn('role', ['admin', 'manager'])->active()->where('id', '!=', $employee->id)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, User $employee): RedirectResponse
    {
        $data = $request->validate($this->rules($employee));

        // Empty password box = keep the old password
        if (empty($data['password'])) {
            unset($data['password']);
        }

        if ($request->hasFile('photo')) {
            if ($employee->photo) {
                Storage::disk('public')->delete($employee->photo);
            }
            $data['photo'] = $request->file('photo')->store('photos', 'public');
        }

        $data['overtime_rate'] = $data['overtime_rate'] ?? 0;

        // Safety: an admin must not lock himself out
        if ((int) $employee->id === auth()->id()) {
            $data['role'] = 'admin';
            $data['status'] = 'active';
        }

        $employee->update($data);

        return redirect()->route('employees.index')->with('success', 'Employee updated successfully.');
    }

    public function destroy(User $employee): RedirectResponse
    {
        if ((int) $employee->id === auth()->id()) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        if ($employee->photo) {
            Storage::disk('public')->delete($employee->photo);
        }

        $employee->delete();

        return redirect()->route('employees.index')->with('success', 'Employee deleted successfully.');
    }

    // Validation rules for both create and update
    private function rules(?User $employee = null): array
    {
        return [
            'name'          => ['required', 'string', 'max:255'],
            'email'         => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($employee?->id)],
            'password'      => [$employee ? 'nullable' : 'required', 'string', 'min:8'],
            'role'          => ['required', Rule::in(['admin', 'manager', 'employee'])],
            'department_id' => ['nullable', 'exists:departments,id'],
            'manager_id'    => ['nullable', 'exists:users,id'],
            'designation'   => ['nullable', 'string', 'max:100'],
            'phone'         => ['nullable', 'string', 'max:30'],
            'address'       => ['nullable', 'string', 'max:500'],
            'gender'        => ['nullable', Rule::in(['Male', 'Female', 'Other'])],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'joining_date'  => ['required', 'date'],
            'base_salary'   => ['required', 'numeric', 'min:0'],
            'overtime_rate' => ['nullable', 'numeric', 'min:0'],
            'status'        => ['required', Rule::in(['active', 'inactive'])],
            'photo'         => ['nullable', 'image', 'max:2048'],
        ];
    }
}
