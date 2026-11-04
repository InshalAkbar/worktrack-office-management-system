@extends('layouts.guest')
@section('title', 'Login')

@section('content')
<div class="login-page">
    {{-- floating background circles (CSS animation) --}}
    <span class="shape s1"></span><span class="shape s2"></span><span class="shape s3"></span><span class="shape s4"></span>

    <div class="login-card">
        <div class="text-center mb-4">
            <div class="logo-box"><i class="bi bi-diagram-3-fill"></i></div>
            <h3 class="fw-bold mb-1">Worktrack</h3>
            <div class="text-muted">Sign in to manage your office</div>
        </div>

        @if($errors->any())
            <div class="alert alert-danger py-2 border-0 small"><i class="bi bi-exclamation-circle me-1"></i>{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('login') }}">
            @csrf
            <div class="mb-3">
                <label class="form-label">Email address</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-envelope"></i></span>
                    <input type="email" name="email" id="email" class="form-control" value="{{ old('email') }}" placeholder="you@company.com" required autofocus>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-lock"></i></span>
                    <input type="password" name="password" id="password" class="form-control" placeholder="Your password" required>
                    <button class="btn btn-soft toggle-password no-lock" type="button" data-target="#password"><i class="bi bi-eye"></i></button>
                </div>
            </div>
            <div class="form-check mb-4">
                <input class="form-check-input" type="checkbox" name="remember" id="remember">
                <label class="form-check-label small" for="remember">Remember me</label>
            </div>
            <button class="btn btn-primary w-100 py-2" type="submit">Sign in <i class="bi bi-arrow-right ms-1"></i></button>
        </form>

        {{-- Demo accounts: click one to fill the form (small JS below) --}}
        <div class="mt-4">
            <div class="small text-muted text-center mb-2">Demo accounts (password: <b>password</b>)</div>
            <div class="d-flex flex-wrap gap-2 justify-content-center">
                <span class="demo-pill" data-email="admin@worktrack.com"><i class="bi bi-shield-lock"></i> Admin / CEO</span>
                <span class="demo-pill" data-email="manager@worktrack.com"><i class="bi bi-person-gear"></i> Manager</span>
                <span class="demo-pill" data-email="employee@worktrack.com"><i class="bi bi-person"></i> Employee</span>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Show / hide password
    $('.toggle-password').on('click', function () {
        const $input = $($(this).data('target'));
        const show = $input.attr('type') === 'password';
        $input.attr('type', show ? 'text' : 'password');
        $(this).find('i').toggleClass('bi-eye bi-eye-slash');
    });
    // Click a demo pill -> fill email and password
    $('.demo-pill').on('click', function () {
        $('#email').val($(this).data('email'));
        $('#password').val('password');
    });
</script>
@endpush
