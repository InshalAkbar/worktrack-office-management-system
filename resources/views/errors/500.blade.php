@extends('layouts.guest')
@section('title', 'Server error')
@section('content')
<div class="error-page">
    <div>
        <div class="error-code">500</div>
        <h3 class="fw-bold mt-3">Server error</h3>
        <p class="text-muted mb-4">Something went wrong on our side. Please try again in a moment.</p>
        <a href="{{ url('/') }}" class="btn btn-primary px-4"><i class="bi bi-house-door me-1"></i> Back to Worktrack</a>
    </div>
</div>
@endsection
