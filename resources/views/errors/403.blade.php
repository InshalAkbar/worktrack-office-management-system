@extends('layouts.guest')
@section('title', 'Access denied')
@section('content')
<div class="error-page">
    <div>
        <div class="error-code">403</div>
        <h3 class="fw-bold mt-3">Access denied</h3>
        <p class="text-muted mb-4">You do not have permission to open this page.</p>
        <a href="{{ url('/') }}" class="btn btn-primary px-4"><i class="bi bi-house-door me-1"></i> Back to Worktrack</a>
    </div>
</div>
@endsection
