@extends('layouts.app')
@php $editing = $task->exists; @endphp
@section('title', $editing ? 'Edit Task' : 'Assign Task')

@section('content')
<div class="page-head fade-up">
    <div><h1>{{ $editing ? 'Edit task' : 'Assign a new task' }}</h1>
        <div class="sub">{{ $editing ? 'Change the task details.' : 'You can pick one or many employees. Each person gets their own copy of the task.' }}</div></div>
    <a href="{{ $editing ? route('tasks.show', $task->id) : route('tasks.index') }}" class="btn btn-soft"><i class="bi bi-arrow-left me-1"></i> Back</a>
</div>

@include('partials.alerts')

<form method="POST" action="{{ $editing ? route('tasks.update', $task->id) : route('tasks.store') }}">
    @csrf
    @if($editing) @method('PUT') @endif

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card" data-aos="fade-up"><div class="card-body">
                <div class="mb-3"><label class="form-label">Task title *</label>
                    <input type="text" name="title" class="form-control" maxlength="255" value="{{ old('title', $task->title) }}" required></div>
                <div class="mb-3"><label class="form-label">Description</label>
                    <textarea name="description" rows="5" class="form-control" id="descBox" maxlength="5000">{{ old('description', $task->description) }}</textarea>
                    <div class="small text-muted text-end mt-1"><span id="descCount">0</span> / 5000</div></div>
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Deadline *</label>
                        <input type="datetime-local" name="deadline" id="deadline" class="form-control" value="{{ old('deadline', $task->deadline?->format('Y-m-d\TH:i')) }}" required>
                        <div class="small mt-1">Time left: <span id="deadlineHint" class="fw-semibold text-muted">-</span></div></div>
                    <div class="col-md-6"><label class="form-label">Priority *</label>
                        <div class="btn-group w-100" role="group">
                            @foreach(['Low' => 'secondary', 'Medium' => 'info', 'High' => 'danger'] as $p => $color)
                                <input type="radio" class="btn-check" name="priority" id="p{{ $p }}" value="{{ $p }}" @checked(old('priority', $task->priority) === $p)>
                                <label class="btn btn-outline-{{ $color }}" for="p{{ $p }}">{{ $p }}</label>
                            @endforeach
                        </div></div>
                </div>
            </div></div>
        </div>

        <div class="col-lg-5">
            <div class="card" data-aos="fade-up" data-aos-delay="100"><div class="card-body">
                @if($editing)
                    <div class="form-section-title"><i class="bi bi-person-check"></i> Assigned to</div>
                    <div class="user-cell">@include('partials.avatar', ['user' => $task->assignee, 'size' => 44])
                        <div><div class="n">{{ $task->assignee->name }}</div><div class="s">{{ $task->assignee->designation }}</div></div></div>
                @else
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="form-section-title mb-0"><i class="bi bi-people"></i> Assign to *</div>
                        <div><span class="badge bg-primary-subtle text-primary-emphasis me-1" id="pickCount">0 selected</span>
                            <button type="button" class="btn btn-soft btn-sm no-lock" id="pickAll">Select all</button></div>
                    </div>
                    @if($users->isEmpty())
                        <div class="alert alert-warning border-0">You have no team members yet. Ask the Admin to set you as the manager of some employees.</div>
                    @endif
                    <input type="text" id="pickSearch" class="form-control mb-3" placeholder="Search employee...">
                    <div class="d-grid gap-2" style="max-height:380px;overflow:auto" id="pickList">
                        @foreach($users as $u)
                            <label class="employee-pick" data-name="{{ strtolower($u->name) }}">
                                <input type="checkbox" name="assigned_to[]" value="{{ $u->id }}" class="d-none" @checked(in_array($u->id, old('assigned_to', [])))>
                                @include('partials.avatar', ['user' => $u, 'size' => 38])
                                <div class="flex-grow-1"><div class="fw-semibold">{{ $u->name }}</div><div class="small text-muted">{{ $u->designation ?? ucfirst($u->role) }}</div></div>
                                <i class="bi bi-check-circle-fill text-success tick" style="opacity:0"></i>
                            </label>
                        @endforeach
                    </div>
                @endif
            </div></div>
            <button class="btn btn-primary w-100 py-2 mt-3"><i class="bi bi-send-fill me-1"></i> {{ $editing ? 'Update task' : 'Assign task' }}</button>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
    // 1) Character counter for the description
    function countDesc() { $('#descCount').text($('#descBox').val().length); }
    $('#descBox').on('input', countDesc); countDesc();

    // 2) Live "time left" under the deadline field
    function deadlineHint() {
        const v = $('#deadline').val();
        if (!v) return $('#deadlineHint').text('-');
        const diff = new Date(v).getTime() - Date.now();
        if (diff <= 0) return $('#deadlineHint').text('This time is in the past').attr('class', 'fw-semibold text-danger');
        const d = Math.floor(diff / 86400000), h = Math.floor(diff % 86400000 / 3600000);
        $('#deadlineHint').text(d + ' day(s) ' + h + ' hour(s)').attr('class', 'fw-semibold text-success');
    }
    $('#deadline').on('input change', deadlineHint); deadlineHint();

    // 3) Employee picker cards: click to select, select all, search, counter
    function refreshPicks() {
        let n = 0;
        $('.employee-pick').each(function () {
            const on = $(this).find('input').prop('checked');
            $(this).toggleClass('selected', on).find('.tick').css('opacity', on ? 1 : 0);
            if (on) n++;
        });
        $('#pickCount').text(n + ' selected');
        const visible = $('.employee-pick:visible');
        $('#pickAll').text(visible.length && visible.find('input:checked').length === visible.length ? 'Clear all' : 'Select all');
    }
    $(document).on('change', '.employee-pick input', refreshPicks);
    $('#pickAll').on('click', function () {
        const visible = $('.employee-pick:visible input');
        const allOn = visible.filter(':checked').length === visible.length;
        visible.prop('checked', !allOn);
        refreshPicks();
    });
    $('#pickSearch').on('input', function () {
        const q = this.value.toLowerCase();
        $('.employee-pick').each(function () { $(this).toggle(String($(this).data('name')).includes(q)); });
        refreshPicks();
    });
    refreshPicks();

    // 4) Do not submit without choosing an employee
    $('form').on('submit', function (e) {
        if ($('.employee-pick').length && !$('.employee-pick input:checked').length) {
            e.preventDefault();
            Swal.fire({ icon: 'info', title: 'Choose an employee', text: 'Please select at least one employee.', confirmButtonColor: '#008060' });
            $(this).find('button[type=submit]').prop('disabled', false);
        }
    });
</script>
@endpush
