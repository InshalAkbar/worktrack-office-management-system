<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TaskCommentController extends Controller
{
    // Add a comment and/or upload a file on a task
    public function store(Request $request, int $id): RedirectResponse
    {
        // Only people who can see the task can comment on it
        $task = Task::visibleTo(auth()->user())->findOrFail($id);

        $data = $request->validate([
            'comment' => ['required_without:file', 'nullable', 'string', 'max:2000'],
            'file'    => ['nullable', 'file', 'max:5120', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,png,jpg,jpeg,zip,txt'],
        ]);

        $path = null;
        $name = null;

        if ($request->hasFile('file')) {
            $name = $request->file('file')->getClientOriginalName();
            $path = $request->file('file')->store('task_files', 'public');
        }

        $task->comments()->create([
            'user_id'   => auth()->id(),
            'comment'   => $data['comment'] ?? null,
            'file_path' => $path,
            'file_name' => $name,
        ]);

        return back()->with('success', 'Comment added.');
    }
}
