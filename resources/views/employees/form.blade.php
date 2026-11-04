@extends('layouts.app')
@php $editing = $employee->exists; @endphp
@section('title', $editing ? 'Edit Employee' : 'Add Employee')

@section('content')
<div class="page-head fade-up">
    <div>
        <h1>{{ $editing ? 'Edit '.$employee->name : 'Add new employee' }}</h1>
        <div class="sub">Fill in the employee details. Fields with * are required.</div>
    </div>
    <a href="{{ route('employees.index') }}" class="btn btn-soft"><i class="bi bi-arrow-left me-1"></i> Back</a>
</div>

@include('partials.alerts')

<form method="POST" enctype="multipart/form-data"
      action="{{ $editing ? route('employees.update', $employee) : route('employees.store') }}">
    @csrf
    @if($editing) @method('PUT') @endif

    <div class="row g-3">
        <div class="col-lg-8">
            {{-- Personal --}}
            <div class="card mb-3" data-aos="fade-up">
                <div class="card-body">
                    <div class="form-section-title"><i class="bi bi-person-vcard"></i> Personal details</div>
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">Full name *</label>
                            <input type="text" name="name" class="form-control" value="{{ old('name', $employee->name) }}" required></div>
                        <div class="col-md-6"><label class="form-label">Phone</label>
                            <input type="text" name="phone" class="form-control" value="{{ old('phone', $employee->phone) }}" placeholder="0300-1234567"></div>
                        <div class="col-md-4"><label class="form-label">Gender</label>
                            <select name="gender" class="form-select">
                                <option value="">Select</option>
                                @foreach(['Male', 'Female', 'Other'] as $g)
                                    <option value="{{ $g }}" @selected(old('gender', $employee->gender) === $g)>{{ $g }}</option>
                                @endforeach
                            </select></div>
                        <div class="col-md-4"><label class="form-label">Date of birth</label>
                            <input type="date" name="date_of_birth" class="form-control" value="{{ old('date_of_birth', $employee->date_of_birth?->format('Y-m-d')) }}"></div>
                        <div class="col-md-4"><label class="form-label">Joining date *</label>
                            <input type="date" name="joining_date" class="form-control" value="{{ old('joining_date', $employee->joining_date?->format('Y-m-d')) }}" required></div>
                        <div class="col-12"><label class="form-label">Address</label>
                            <textarea name="address" rows="2" class="form-control">{{ old('address', $employee->address) }}</textarea></div>
                    </div>
                </div>
            </div>

            {{-- Job --}}
            <div class="card mb-3" data-aos="fade-up">
                <div class="card-body">
                    <div class="form-section-title"><i class="bi bi-briefcase"></i> Job details</div>
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">Job title (designation)</label>
                            <input type="text" name="designation" class="form-control" value="{{ old('designation', $employee->designation) }}" placeholder="e.g. CEO, Developer, Accountant"></div>
                        <div class="col-md-6"><label class="form-label">Role (system access) *</label>
                            <select name="role" class="form-select" required>
                                @foreach(['admin' => 'Admin (CEO / HR)', 'manager' => 'Manager', 'employee' => 'Employee'] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('role', $employee->role) === $value)>{{ $label }}</option>
                                @endforeach
                            </select></div>
                        <div class="col-md-6"><label class="form-label">Department</label>
                            <select name="department_id" class="form-select">
                                <option value="">No department</option>
                                @foreach($departments as $d)
                                    <option value="{{ $d->id }}" @selected((string) old('department_id', $employee->department_id) === (string) $d->id)>{{ $d->name }}</option>
                                @endforeach
                            </select></div>
                        <div class="col-md-6"><label class="form-label">Reports to (manager)</label>
                            <select name="manager_id" class="form-select">
                                <option value="">Nobody</option>
                                @foreach($managers as $m)
                                    <option value="{{ $m->id }}" @selected((string) old('manager_id', $employee->manager_id) === (string) $m->id)>{{ $m->name }} ({{ $m->designation ?? $m->role }})</option>
                                @endforeach
                            </select></div>
                    </div>
                </div>
            </div>

            {{-- Salary package --}}
            <div class="card mb-3" data-aos="fade-up">
                <div class="card-body">
                    <div class="form-section-title"><i class="bi bi-cash-coin"></i> Salary package</div>
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">Monthly base salary ({{ config('worktrack.currency') }}) *</label>
                            <input type="number" step="0.01" min="0" name="base_salary" id="baseSalary" class="form-control" value="{{ old('base_salary', $employee->base_salary ?? 0) }}" required></div>
                        <div class="col-md-6"><label class="form-label">Overtime rate per hour ({{ config('worktrack.currency') }})</label>
                            <div class="input-group">
                                <input type="number" step="0.01" min="0" name="overtime_rate" id="overtimeRate" class="form-control" value="{{ old('overtime_rate', $employee->overtime_rate ?? 0) }}">
                                <button class="btn btn-soft no-lock" type="button" id="suggestOt" title="1.5 x normal hourly rate">Suggest</button>
                            </div></div>
                        <div class="col-12">
                            <div class="p-3 rounded-3" style="background:#f4f9f7">
                                <div class="row text-center">
                                    <div class="col-4"><div class="small text-muted">Per day</div><div class="fw-bold" id="perDay">0</div></div>
                                    <div class="col-4"><div class="small text-muted">Per hour</div><div class="fw-bold" id="perHour">0</div></div>
                                    <div class="col-4"><div class="small text-muted">Yearly package</div><div class="fw-bold" id="perYear">0</div></div>
                                </div>
                                <div class="small text-muted text-center mt-2">Quick estimate using 22 working days and {{ config('worktrack.standard_hours') }} hours a day.</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            {{-- Photo --}}
            <div class="card mb-3" data-aos="fade-up">
                <div class="card-body text-center">
                    <div class="form-section-title justify-content-center"><i class="bi bi-camera"></i> Photo</div>
                    <img id="photoPreview" src="{{ $employee->photo_url }}" class="avatar mb-3 {{ $employee->photo_url ? '' : 'd-none' }}" style="width:110px;height:110px" alt="">
                    @unless($employee->photo_url)
                        <div class="mb-3 text-muted" id="photoHint"><i class="bi bi-person-circle" style="font-size:4rem"></i></div>
                    @endunless
                    <input type="file" name="photo" class="form-control" accept="image/*" data-preview="#photoPreview">
                    <div class="small text-muted mt-1">JPG or PNG, max 2 MB</div>
                </div>
            </div>

            {{-- Login account --}}
            <div class="card mb-3" data-aos="fade-up" data-aos-delay="100">
                <div class="card-body">
                    <div class="form-section-title"><i class="bi bi-key"></i> Login account</div>
                    <div class="mb-3"><label class="form-label">Email *</label>
                        <input type="email" name="email" class="form-control" value="{{ old('email', $employee->email) }}" required></div>
                    <div class="mb-3"><label class="form-label">Password {{ $editing ? '(leave empty to keep)' : '*' }}</label>
                        <div class="input-group">
                            <input type="password" name="password" id="pwd" data-strength class="form-control" minlength="8" {{ $editing ? '' : 'required' }}>
                            <button class="btn btn-soft toggle-password no-lock" type="button" data-target="#pwd"><i class="bi bi-eye"></i></button>
                        </div>
                        <div class="small text-muted mt-1">Passwords are stored encrypted (hashed), so nobody can read them later.</div>
                    </div>
                    <div><label class="form-label">Account status *</label>
                        <select name="status" class="form-select">
                            <option value="active" @selected(old('status', $employee->status) === 'active')>Active</option>
                            <option value="inactive" @selected(old('status', $employee->status) === 'inactive')>Inactive (cannot login)</option>
                        </select></div>
                </div>
            </div>

            <button class="btn btn-primary w-100 py-2"><i class="bi bi-check2-circle me-1"></i> {{ $editing ? 'Update employee' : 'Save employee' }}</button>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
    // Live salary calculator: runs every time the salary field changes
    const hoursPerDay = {{ (int) config('worktrack.standard_hours') }};
    const money = (n) => '{{ config('worktrack.currency') }} ' + Math.round(n).toLocaleString('en-US');

    function updateSalaryPreview() {
        const base = parseFloat($('#baseSalary').val()) || 0;
        const perDay = base / 22;
        $('#perDay').text(money(perDay));
        $('#perHour').text(money(perDay / hoursPerDay));
        $('#perYear').text(money(base * 12));
    }
    $('#baseSalary').on('input', updateSalaryPreview);
    updateSalaryPreview();

    // "Suggest" button: overtime = 1.5 x normal hourly rate
    $('#suggestOt').on('click', function () {
        const base = parseFloat($('#baseSalary').val()) || 0;
        $('#overtimeRate').val(Math.round(base / 22 / hoursPerDay * 1.5));
    });

    // Hide the placeholder icon when a photo is chosen
    $('input[name=photo]').on('change', () => $('#photoHint').hide());
</script>
@endpush
