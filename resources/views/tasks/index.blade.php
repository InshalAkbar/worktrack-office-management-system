@extends('layouts.app')
@section('title', 'Tasks')

@section('content')
@php $me = auth()->user(); @endphp
<div class="page-head fade-up">
    <div><h1>{{ $me->isEmployee() ? 'My Tasks' : ($me->isAdmin() ? 'All Tasks' : 'Team Tasks') }}</h1><div class="sub">{{ $tasks->count() }} tasks</div></div>
    <div class="d-flex gap-2">
        <div class="btn-group view-toggle">
            <button type="button" class="btn btn-soft" data-view-toggle="list"><i class="bi bi-table me-1"></i> List</button>
            <button type="button" class="btn btn-soft" data-view-toggle="board"><i class="bi bi-kanban me-1"></i> Board</button>
        </div>
        @unless($me->isEmployee())
            <a href="{{ route('tasks.create') }}" class="btn btn-primary"><i class="bi bi-plus-circle-fill me-1"></i> Assign Task</a>
        @endunless
    </div>
</div>

<div id="listView">

{{-- Quick status filter (works with DataTables, see worktrack.js) --}}
<div class="filter-group d-flex flex-wrap gap-2 mb-3" data-aos="fade-up">
    <button class="btn btn-primary btn-sm" data-filter-table="tasksTable" data-filter-col="5" data-filter-value="">All</button>
    @foreach(\App\Models\Task::STATUSES as $s)
        <button class="btn btn-soft btn-sm" data-filter-table="tasksTable" data-filter-col="5" data-filter-value="{{ $s }}">{{ $s }}</button>
    @endforeach
</div>

<div class="card" data-aos="fade-up">
    <div class="table-responsive">
        <table class="table table-hover align-middle data-table" id="tasksTable" data-order-col="4" data-order-dir="asc">
            <thead>
                <tr><th>Task</th><th>Assigned to</th><th>Assigned by</th><th>Priority</th><th>Deadline</th><th>Status</th><th>Time left</th><th class="no-sort text-end"></th></tr>
            </thead>
            <tbody>
            @foreach($tasks as $t)
                <tr>
                    <td style="min-width:200px">
                        <a href="{{ route('tasks.show', $t->id) }}" class="fw-semibold text-body">{{ $t->title }}</a>
                        @if($t->is_overdue)<span class="overdue-tag">OVERDUE</span>@endif
                    </td>
                    <td><div class="user-cell">@include('partials.avatar', ['user' => $t->assignee, 'size' => 30])<span>{{ $t->assignee->name }}</span></div></td>
                    <td>{{ $t->creator->name }}</td>
                    <td data-order="{{ array_search($t->priority, ['Low', 'Medium', 'High']) }}"><span class="badge {{ $t->priority_class }}">{{ $t->priority }}</span></td>
                    <td data-order="{{ $t->deadline->timestamp }}">{{ $t->deadline->format('d M Y, h:i A') }}</td>
                    <td><span class="badge {{ $t->status_class }}">{{ $t->status }}</span></td>
                    <td><span class="countdown" data-deadline="{{ $t->deadline->toIso8601String() }}" data-done="{{ $t->status === 'Completed' ? 1 : 0 }}"></span></td>
                    <td class="text-end"><a href="{{ route('tasks.show', $t->id) }}" class="btn btn-soft btn-icon"><i class="bi bi-eye"></i></a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
</div>{{-- end listView --}}

{{-- ================= KANBAN BOARD ================= --}}
<div id="boardView" class="d-none">
    <div class="small text-muted mb-3">
        <i class="bi bi-hand-index-thumb me-1"></i>
        @if($me->isEmployee())
            Drag your task cards between columns. Drop in <b>Waiting for Approval</b> when your work is finished.
        @else
            Drag a card from <b>Waiting for Approval</b> to <b>Completed</b> to approve it, or to <b>In Progress</b> to send it back.
        @endif
    </div>
    @php $columns = ['Pending' => '#94a3b8', 'In Progress' => '#2563eb', 'Waiting for Approval' => '#f59e0b', 'Completed' => '#008060']; @endphp
    <div class="kanban">
        @foreach($columns as $status => $color)
            <div class="kcol" data-status="{{ $status }}">
                <div class="kcol-head"><span><span class="dot" style="background:{{ $color }}"></span>{{ $status }}</span><span class="badge bg-body-secondary text-body kcount">0</span></div>
                <div class="kbody">
                    @foreach($tasks->where('status', $status) as $t)
                        @php
                            // Who may drag this card? member = the employee himself, review = manager/admin reviewing finished work
                            $can = '';
                            if ($t->status !== 'Completed' && (int) $t->assigned_to === $me->id) {
                                $can = 'member';
                            } elseif (! $me->isEmployee() && $t->status === 'Waiting for Approval' && (int) $t->assigned_to !== $me->id) {
                                $can = 'review';
                            }
                        @endphp
                        <div class="kcard" draggable="{{ $can ? 'true' : 'false' }}" data-id="{{ $t->id }}" data-status="{{ $t->status }}" data-can="{{ $can }}"
                             data-status-url="{{ route('tasks.status', $t->id) }}"
                             data-approve-url="{{ $me->isEmployee() ? '' : route('tasks.approve', $t->id) }}"
                             data-reject-url="{{ $me->isEmployee() ? '' : route('tasks.reject', $t->id) }}">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <a href="{{ route('tasks.show', $t->id) }}" class="ktitle">{{ $t->title }}</a>
                                <span class="badge {{ $t->priority_class }}">{{ $t->priority }}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="user-cell">@include('partials.avatar', ['user' => $t->assignee, 'size' => 26])<span class="small">{{ $t->assignee->name }}</span></div>
                                <span class="countdown" data-deadline="{{ $t->deadline->toIso8601String() }}" data-done="{{ $t->status === 'Completed' ? 1 : 0 }}"></span>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="kempty">Drop tasks here</div>
            </div>
        @endforeach
    </div>
</div>
@endsection