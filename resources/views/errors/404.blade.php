@extends('layouts.guest')
@section('title', 'Page not found')
@section('content')
<div class="error-page">
    <div>
        <div class="error-code">404</div>
        <h3 class="fw-bold mt-3">Page not found</h3>
        <p class="text-muted mb-4">The page you are looking for does not exist or was moved.</p>
        <a href="{{ url('/') }}" class="btn btn-primary px-4"><i class="bi bi-house-door me-1"></i> Back to Worktrack</a>
    </div>
</div>
@endsection
