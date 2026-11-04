@extends('layouts.app')
@section('title', 'Task details')

@section('content')
<div class="page-head fade-up">
    <div>
        <h1>{{ $task->title }} @if($task->is_overdue)<span class="overdue-tag align-middle">OVERDUE</span>@endif</h1>
        <div class="sub">Task #{{ $task->id }} &middot; created {{ $task->created_at->diffForHumans() }}</div>
    </div>
    <div class="d-flex gap-2">
        @if($canManage)
            <a href="{{ route('tasks.edit', $task->id) }}" class="btn btn-soft"><i class="bi bi-pencil me-1"></i> Edit</a>
            <form method="POST" action="{{ route('tasks.destroy', $task->id) }}" class="js-confirm" data-title="Delete this task?" data-confirm="Yes, delete">
                @csrf @method('DELETE')<button class="btn btn-soft text-danger no-lock"><i class="bi bi-trash me-1"></i> Delete</button>
            </form>
        @endif
        <a href="{{ route('tasks.index') }}" class="btn btn-soft"><i class="bi bi-arrow-left me-1"></i> Back</a>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        {{-- Description --}}
        <div class="card mb-3" data-aos="fade-up">
            <div class="card-body">
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <span class="badge {{ $task->status_class }} fs-6">{{ $task->status }}</span>
                    <span class="badge {{ $task->priority_class }} fs-6">{{ $task->priority }} priority</span>
                </div>
                <p class="mb-0" style="white-space:pre-line">{{ $task->description ?: 'No description given.' }}</p>
            </div>
        </div>

        {{-- Rejected note --}}
        @if($task->rejection_note && $task->status !== 'Completed')
            <div class="alert alert-warning border-0 rounded-3" data-aos="fade-up">
                <b><i class="bi bi-arrow-counterclockwise me-1"></i> Sent back by manager:</b> {{ $task->rejection_note }}
            </div>
        @endif

        {{-- Comments + files --}}
        <div class="card" data-aos="fade-up">
            <div class="card-header">Comments &amp; files ({{ $task->comments->count() }})</div>
            <div class="card-body">
                <form method="POST" action="{{ route('tasks.comments.store', $task->id) }}" enctype="multipart/form-data" class="mb-4">
                    @csrf
                    <textarea name="comment" rows="2" class="form-control mb-2" placeholder="Write a comment..." maxlength="2000">{{ old('comment') }}</textarea>
                    @error('comment')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
                    <div class="d-flex flex-wrap gap-2 align-items-center">
                        <input type="file" name="file" class="form-control w-auto flex-grow-1" id="fileInput">
                        <button class="btn btn-primary"><i class="bi bi-send me-1"></i> Post</button>
                    </div>
                    @error('file')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    <div class="small text-muted mt-1">Allowed: pdf, office files, images, zip, txt (max 5 MB)</div>
                </form>

                @forelse($task->comments as $c)
                    <div class="d-flex gap-3 mb-3">
                        @include('partials.avatar', ['user' => $c->user, 'size' => 38])
                        <div class="comment-box flex-grow-1">
                            <div><b>{{ $c->user->name }}</b> <span class="small text-muted ms-1">{{ $c->created_at->diffForHumans() }}</span></div>
                            @if($c->comment)<div style="white-space:pre-line">{{ $c->comment }}</div>@endif
                            @if($c->file_path)
                                <a href="{{ $c->file_url }}" target="_blank" class="btn btn-soft btn-sm mt-1"><i class="bi bi-paperclip me-1"></i>{{ $c->file_name }}</a>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="empty-state"><i class="bi bi-chat-dots"></i>No comments yet</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        {{-- Deadline countdown --}}
        <div class="card mb-3 text-center" data-aos="fade-up"><div class="card-body">
            <div class="small text-muted">Deadline</div>
            <div class="fw-bold">{{ $task->deadline->format('d M Y, h:i A') }}</div>
            <div class="fs-4 mt-1"><span class="countdown" data-deadline="{{ $task->deadline->toIso8601String() }}" data-done="{{ $task->status === 'Completed' ? 1 : 0 }}"></span></div>
        </div></div>

        {{-- Employee: update status --}}
        @if($canUpdateStatus)
        <div class="card mb-3" data-aos="fade-up"><div class="card-body">
            <div class="form-section-title"><i class="bi bi-arrow-repeat"></i> Update my status</div>
            @if($task->status === 'Waiting for Approval')
                <div class="alert alert-info border-0 small mb-3">Waiting for your manager to review.</div>
            @endif
            <form method="POST" action="{{ route('tasks.status', $task->id) }}">
                @csrf @method('PATCH')
                <select name="status" class="form-select mb-2">
                    @foreach(['Pending', 'In Progress', 'Waiting for Approval'] as $s)
                        <option value="{{ $s }}" @selected($task->status === $s)>{{ $s === 'Waiting for Approval' ? 'Completed - send for approval' : $s }}</option>
                    @endforeach
                </select>
                <button class="btn btn-primary w-100">Save status</button>
            </form>
        </div></div>
        @endif

        {{-- Manager: approve / reject --}}
        @if($canReview)
        <div class="card mb-3 border-warning" data-aos="fade-up"><div class="card-body">
            <div class="form-section-title"><i class="bi bi-patch-check"></i> Review this work</div>
            <form method="POST" action="{{ route('tasks.approve', $task->id) }}" class="mb-2">
                @csrf <button class="btn btn-success w-100"><i class="bi bi-check2-circle me-1"></i> Approve &amp; complete</button>
            </form>
            <button class="btn btn-outline-danger w-100" data-bs-toggle="modal" data-bs-target="#rejectModal"><i class="bi bi-x-circle me-1"></i> Send back</button>
        </div></div>
        @endif

        {{-- Details --}}
        <div class="card" data-aos="fade-up"><div class="card-body">
            <div class="user-cell mb-3">@include('partials.avatar', ['user' => $task->assignee, 'size' => 44])
                <div><div class="small text-muted">Assigned to</div><div class="n">{{ $task->assignee->name }}</div></div></div>
            <div class="user-cell mb-3">@include('partials.avatar', ['user' => $task->creator, 'size' => 44])
                <div><div class="small text-muted">Assigned by</div><div class="n">{{ $task->creator->name }}</div></div></div>
            @if($task->status === 'Completed')
                <div class="info-row"><span class="k">Completed</span><span class="v">{{ $task->completed_at?->format('d M Y, h:i A') }}</span></div>
                <div class="info-row"><span class="k">Approved by</span><span class="v">{{ $task->approver->name ?? '-' }}</span></div>
            @endif
        </div></div>
    </div>
</div>

@if($canReview)
<div class="modal fade" id="rejectModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('tasks.reject', $task->id) }}" class="modal-content border-0 rounded-4">
            @csrf
            <div class="modal-header border-0"><h5 class="modal-title fw-bold">Send task back</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <label class="form-label">What should be fixed? *</label>
                <textarea name="rejection_note" rows="4" class="form-control" required maxlength="1000"></textarea>
            </div>
            <div class="modal-footer border-0"><button type="button" class="btn btn-soft no-lock" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger">Send back</button></div>
        </form>
    </div>
</div>
@endif
@endsection
