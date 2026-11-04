@extends('layouts.app')
@section('title', 'Departments')

@section('content')
<div class="page-head fade-up">
    <div><h1>Departments</h1><div class="sub">{{ $departments->count() }} departments</div></div>
    <button class="btn btn-primary" id="addDept" data-bs-toggle="modal" data-bs-target="#deptModal"><i class="bi bi-plus-lg me-1"></i> Add Department</button>
</div>

@include('partials.alerts')

<div class="card" data-aos="fade-up">
    <div class="table-responsive">
        <table class="table table-hover align-middle data-table" id="deptTable">
            <thead><tr><th>#</th><th>Name</th><th>Description</th><th>Employees</th><th class="no-sort text-end">Actions</th></tr></thead>
            <tbody>
            @foreach($departments as $d)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td class="fw-semibold">{{ $d->name }}</td>
                    <td class="text-muted">{{ $d->description ?? '-' }}</td>
                    <td><span class="badge bg-primary-subtle text-primary-emphasis">{{ $d->users_count }}</span></td>
                    <td class="text-end text-nowrap">
                        <button class="btn btn-soft btn-icon edit-dept" data-bs-toggle="modal" data-bs-target="#deptModal"
                                data-url="{{ route('departments.update', $d) }}" data-name="{{ $d->name }}" data-description="{{ $d->description }}"><i class="bi bi-pencil"></i></button>
                        <form method="POST" action="{{ route('departments.destroy', $d) }}" class="d-inline js-confirm" data-title="Delete {{ $d->name }}?" data-confirm="Yes, delete">
                            @csrf @method('DELETE')
                            <button class="btn btn-soft btn-icon text-danger no-lock"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- One modal used for both Add and Edit --}}
<div class="modal fade" id="deptModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="deptForm" action="{{ route('departments.store') }}" class="modal-content border-0 rounded-4">
            @csrf
            <input type="hidden" name="_method" id="deptMethod" value="POST">
            <div class="modal-header border-0"><h5 class="modal-title fw-bold" id="deptTitle">Add department</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label">Name *</label><input type="text" name="name" id="deptName" class="form-control" required maxlength="100"></div>
                <div><label class="form-label">Description</label><textarea name="description" id="deptDesc" rows="3" class="form-control" maxlength="500"></textarea></div>
            </div>
            <div class="modal-footer border-0"><button type="button" class="btn btn-soft no-lock" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save</button></div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // "Add" button: reset the modal to create mode
    $('#addDept').on('click', function () {
        $('#deptForm').attr('action', '{{ route('departments.store') }}');
        $('#deptMethod').val('POST');
        $('#deptTitle').text('Add department');
        $('#deptName, #deptDesc').val('');
    });
    // "Edit" button: fill the modal from data-* attributes and switch to PUT (update) mode
    $(document).on('click', '.edit-dept', function () {
        $('#deptForm').attr('action', $(this).data('url'));
        $('#deptMethod').val('PUT');
        $('#deptTitle').text('Edit department');
        $('#deptName').val($(this).data('name'));
        $('#deptDesc').val($(this).data('description'));
    });
</script>
@endpush
