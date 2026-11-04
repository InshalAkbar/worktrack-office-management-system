<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    // List of tasks. Each role automatically sees only the tasks it is allowed to (see Task::visibleTo)
    public function index()
    {
        $tasks = Task::with(['assignee', 'creator'])
            ->visibleTo(auth()->user())
            ->latest()
            ->get();

        return view('tasks.index', compact('tasks'));
    }

    public function create()
    {
        return view('tasks.form', [
            'task'  => new Task(['priority' => 'Medium']),
            'users' => $this->assignableUsers(),
        ]);
    }

    // Save a task. One row is created for EACH selected employee.
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title'         => ['required', 'string', 'max:255'],
            'description'   => ['nullable', 'string', 'max:5000'],
            'assigned_to'   => ['required', 'array', 'min:1'],
            'assigned_to.*' => ['integer', 'exists:users,id'],
            'deadline'      => ['required', 'date', 'after:now'],
            'priority'      => ['required', Rule::in(Task::PRIORITIES)],
        ]);

        $allowedIds = $this->assignableUsers()->pluck('id')->all();

        foreach ($data['assigned_to'] as $userId) {
            // A manager can only give tasks to his own team
            abort_unless(in_array((int) $userId, $allowedIds, true), 403, 'You cannot assign a task to this employee.');

            Task::create([
                'title'       => $data['title'],
                'description' => $data['description'] ?? null,
                'assigned_to' => $userId,
                'assigned_by' => auth()->id(),
                'deadline'    => $data['deadline'],
                'priority'    => $data['priority'],
                'status'      => 'Pending',
            ]);
        }

        $count = count($data['assigned_to']);

        return redirect()->route('tasks.index')->with('success', "Task assigned to {$count} employee(s).");
    }

    // Task detail page with comments
    public function show(int $id)
    {
        $task = Task::with(['assignee', 'creator', 'approver', 'comments.user'])
            ->visibleTo(auth()->user())
            ->findOrFail($id);

        $user = auth()->user();

        $canUpdateStatus = (int) $task->assigned_to === $user->id && $task->status !== 'Completed';
        $canReview = ! $user->isEmployee()
            && $task->status === 'Waiting for Approval'
            && (int) $task->assigned_to !== $user->id; // you cannot approve your own work
        $canManage = $user->isAdmin() || (int) $task->assigned_by === $user->id;

        return view('tasks.show', compact('task', 'canUpdateStatus', 'canReview', 'canManage'));
    }

    public function edit(int $id)
    {
        $task = $this->findManageable($id);

        return view('tasks.form', [
            'task'  => $task,
            'users' => $this->assignableUsers(),
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $task = $this->findManageable($id);

        $data = $request->validate([
            'title'       => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'deadline'    => ['required', 'date'],
            'priority'    => ['required', Rule::in(Task::PRIORITIES)],
        ]);

        $task->update($data);

        return redirect()->route('tasks.show', $task->id)->with('success', 'Task updated.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->findManageable($id)->delete();

        return redirect()->route('tasks.index')->with('success', 'Task deleted.');
    }

    // Employee changes the status of HIS task.
    // "Completed" is NOT allowed here: only a manager can approve and complete.
    public function updateStatus(Request $request, int $id)
    {
        $task = Task::where('assigned_to', auth()->id())->findOrFail($id);

        if ($task->status === 'Completed') {
            abort_if($request->expectsJson(), 422, 'This task is already completed.');

            return back()->with('error', 'This task is already completed.');
        }

        $data = $request->validate([
            'status' => ['required', Rule::in(['Pending', 'In Progress', 'Waiting for Approval'])],
        ]);

        $task->update([
            'status'         => $data['status'],
            'rejection_note' => $data['status'] === 'Waiting for Approval' ? null : $task->rejection_note,
        ]);

        $message = $data['status'] === 'Waiting for Approval'
            ? 'Sent to your manager for approval.'
            : 'Status updated.';

        // The Kanban board calls this with AJAX and wants JSON. Normal forms get a redirect.
        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'status' => $task->status]);
        }

        return back()->with('success', $message);
    }

    // Manager approves the finished work -> task becomes Completed
    public function approve(Request $request, int $id)
    {
        $task = $this->findReviewable($id);

        $task->update([
            'status'         => 'Completed',
            'completed_at'   => now(),
            'approved_by'    => auth()->id(),
            'rejection_note' => null,
        ]);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Task approved and marked as Completed.']);
        }

        // "confetti" makes the page celebrate (see worktrack.js)
        return back()->with('success', 'Task approved and marked as Completed.')->with('confetti', true);
    }

    // Manager sends the task back with a note
    public function reject(Request $request, int $id)
    {
        $task = $this->findReviewable($id);

        $data = $request->validate([
            'rejection_note' => ['required', 'string', 'max:1000'],
        ]);

        $task->update(['status' => 'In Progress', 'rejection_note' => $data['rejection_note']]);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Task sent back to the employee.']);
        }

        return back()->with('success', 'Task sent back to the employee.');
    }

    // ---------- private helpers ----------

    // Who can the current user assign tasks to?
    private function assignableUsers()
    {
        $user = auth()->user();

        if ($user->isAdmin()) {
            return User::active()->where('id', '!=', $user->id)->orderBy('name')->get();
        }

        return $user->teamMembers()->active()->orderBy('name')->get();
    }

    // Task that the current user may edit/delete (creator or admin)
    private function findManageable(int $id): Task
    {
        $task = Task::visibleTo(auth()->user())->findOrFail($id);

        abort_unless(auth()->user()->isAdmin() || (int) $task->assigned_by === auth()->id(), 403);

        return $task;
    }

    // Task waiting for approval that the current user may review
    private function findReviewable(int $id): Task
    {
        $task = Task::visibleTo(auth()->user())->findOrFail($id);

        abort_unless($task->status === 'Waiting for Approval', 422, 'This task is not waiting for approval.');
        abort_if((int) $task->assigned_to === auth()->id(), 403, 'You cannot approve your own task.');

        return $task;
    }
}
