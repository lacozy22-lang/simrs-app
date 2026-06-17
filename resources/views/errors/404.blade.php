@extends('layouts.app')
@section('title', '404 — Not Found')
@section('content')
<div class="d-flex align-items-center justify-content-center" style="min-height:60vh">
    <div class="text-center">
        <div style="font-size:72px;line-height:1;color:#e2e8f0;font-weight:800">404</div>
        <i class="bi bi-search text-warning" style="font-size:48px"></i>
        <h4 class="fw-bold mt-3 mb-2">Page Not Found</h4>
        <p class="text-muted mb-4">The page you're looking for doesn't exist or has been moved.</p>
        <a href="{{ route('dashboard') }}" class="btn btn-primary">
            <i class="bi bi-house me-1"></i> Back to Dashboard
        </a>
    </div>
</div>
@endsection
