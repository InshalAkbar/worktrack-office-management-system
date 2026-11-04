@extends('layouts.guest')
@section('title', 'Page expired')
@section('content')
<div class="error-page">
    <div>
        <div class="error-code">419</div>
        <h3 class="fw-bold mt-3">Page expired</h3>
        <p class="text-muted mb-4">Your session ended. Please go back, refresh the page and try again.</p>
        <a href="{{ url('/') }}" class="btn btn-primary px-4"><i class="bi bi-house-door me-1"></i> Back to Worktrack</a>
    </div>
</div>
@endsection
