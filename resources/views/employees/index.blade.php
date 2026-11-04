@extends('layouts.app')
@section('title', auth()->user()->isAdmin() ? 'Employees' : 'My Team')

@section('content')
@php $isAdmin = auth()->user()->isAdmin(); @endphp
<div class="page-head fade-up">
    <div>
        <h1>{{ $isAdmin ? 'Employees' : 'My Team' }}</h1>
        <div class="sub">{{ $employees->count() }} people</div>
    </div>
    @if($isAdmin)
        <a href="{{ route('employees.create') }}" class="btn btn-primary"><i class="bi bi-person-plus-fill me-1"></i> Add Employee</a>
    @endif
</div>

<div class="card" data-aos="fade-up">
    <div class="table-responsive">
        <table class="table table-hover align-middle data-table" id="employeesTable">
            <thead>
                <tr>
                    <th>Employee</th><th>Email</th><th>Role</th><th>Department</th><th>Job title</th><th>Joined</th>
                    @if($isAdmin)<th>Salary</th>@endif
                    <th>Status</th><th class="no-sort text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            @foreach($employees as $e)
                <tr>
                    <td>
                        <div class="user-cell">
                            @include('partials.avatar', ['user' => $e, 'size' => 40])
                            <div><div class="n">{{ $e->name }}</div><div class="s">{{ $e->employee_code }}</div></div>
                        </div>
                    </td>
                    <td>{{ $e->email }}</td>
                    <td>
                        <span class="badge {{ ['admin' => 'bg-danger-subtle text-danger-emphasis', 'manager' => 'bg-primary-subtle text-primary-emphasis', 'employee' => 'bg-secondary-subtle text-secondary-emphasis'][$e->role] }}">{{ ucfirst($e->role) }}</span>
                    </td>
                    <td>{{ $e->department->name ?? '-' }}</td>
                    <td>{{ $e->designation ?? '-' }}</td>
                    <td data-order="{{ $e->joining_date?->format('Y-m-d') }}">{{ $e->joining_date?->format('d M Y') }}</td>
                    @if($isAdmin)<td data-order="{{ $e->base_salary }}">{{ config('worktrack.currency') }} {{ number_format($e->base_salary) }}</td>@endif
                    <td><span class="badge {{ $e->status === 'active' ? 'bg-success-subtle text-success-emphasis' : 'bg-danger-subtle text-danger-emphasis' }}">{{ ucfirst($e->status) }}</span></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('employees.show', $e) }}" class="btn btn-soft btn-icon" title="View"><i class="bi bi-eye"></i></a>
                        @if($isAdmin)
                            <a href="{{ route('employees.edit', $e) }}" class="btn btn-soft btn-icon" title="Edit"><i class="bi bi-pencil"></i></a>
                            @if($e->id !== auth()->id())
                            <form method="POST" action="{{ route('employees.destroy', $e) }}" class="d-inline js-confirm"
                                  data-title="Delete {{ $e->name }}?" data-text="All tasks, attendance and salary records of this employee will also be deleted." data-confirm="Yes, delete">
                                @csrf @method('DELETE')
                                <button class="btn btn-soft btn-icon text-danger no-lock" title="Delete"><i class="bi bi-trash"></i></button>
                            </form>
                            @endif
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
