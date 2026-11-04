@extends('layouts.app')
@section('title', 'My Profile')

@section('content')
<div class="page-head fade-up"><div><h1>My Profile</h1><div class="sub">Your details and password</div></div></div>

@include('partials.alerts')

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card" data-aos="fade-up">
            <div class="profile-cover"></div>
            <div class="card-body text-center pt-0">
                <div class="profile-photo d-inline-block rounded-circle">@include('partials.avatar', ['user' => $user, 'size' => 104])</div>
                <h5 class="fw-bold mt-2 mb-0">{{ $user->name }}</h5>
                <div class="text-muted">{{ $user->designation ?? ucfirst($user->role) }}</div>
                <span class="badge bg-primary-subtle text-primary-emphasis mt-2">{{ ucfirst($user->role) }}</span>
                <div class="text-start mt-4">
                    <div class="info-row"><span class="k">Employee code</span><span class="v">{{ $user->employee_code }}</span></div>
                    <div class="info-row"><span class="k">Email</span><span class="v">{{ $user->email }}</span></div>
                    <div class="info-row"><span class="k">Department</span><span class="v">{{ $user->department->name ?? '-' }}</span></div>
                    <div class="info-row"><span class="k">Reports to</span><span class="v">{{ $user->manager->name ?? '-' }}</span></div>
                    <div class="info-row"><span class="k">Joined</span><span class="v">{{ $user->joining_date?->format('d M Y') }}</span></div>
                    <div class="info-row"><span class="k">Salary package</span><span class="v">{{ config('worktrack.currency') }} {{ number_format($user->base_salary) }}</span></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card mb-3" data-aos="fade-up"><div class="card-body">
            <div class="form-section-title"><i class="bi bi-person-lines-fill"></i> Personal details</div>
            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
                @csrf @method('PUT')
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Full name</label><input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required></div>
                    <div class="col-md-6"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control" value="{{ old('phone', $user->phone) }}"></div>
                    <div class="col-12"><label class="form-label">Address</label><textarea name="address" rows="2" class="form-control">{{ old('address', $user->address) }}</textarea></div>
                    <div class="col-12"><label class="form-label">Profile photo</label>
                        <div class="d-flex align-items-center gap-3">
                            <img id="photoPreview" class="avatar d-none" style="width:56px;height:56px" alt="">
                            <input type="file" name="photo" class="form-control" accept="image/*" data-preview="#photoPreview">
                        </div></div>
                </div>
                <button class="btn btn-primary mt-3">Save changes</button>
                <div class="small text-muted mt-2">Email, role and salary can be changed by the Admin only.</div>
            </form>
        </div></div>

        <div class="card" data-aos="fade-up"><div class="card-body">
            <div class="form-section-title"><i class="bi bi-shield-lock"></i> Change password</div>
            <form method="POST" action="{{ route('profile.password') }}">
                @csrf @method('PUT')
                <div class="row g-3">
                    <div class="col-md-4"><label class="form-label">Current password</label><input type="password" name="current_password" class="form-control" required></div>
                    <div class="col-md-4"><label class="form-label">New password</label><input type="password" name="password" data-strength class="form-control" minlength="8" required></div>
                    <div class="col-md-4"><label class="form-label">Confirm new password</label><input type="password" name="password_confirmation" class="form-control" required></div>
                </div>
                <button class="btn btn-primary mt-3">Update password</button>
            </form>
        </div></div>
    </div>
</div>
@endsection
