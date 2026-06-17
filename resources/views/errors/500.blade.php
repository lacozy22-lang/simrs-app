@extends('layouts.app')
@section('title', '500 — Server Error')
@section('content')
<div class="d-flex align-items-center justify-content-center" style="min-height:60vh">
    <div class="text-center">
        <div style="font-size:72px;line-height:1;color:#e2e8f0;font-weight:800">500</div>
        <i class="bi bi-exclamation-triangle-fill text-danger" style="font-size:48px"></i>
        <h4 class="fw-bold mt-3 mb-2">Server Error</h4>
        <p class="text-muted mb-4">Something went wrong on our end. Please try again or contact the administrator.</p>
        <a href="{{ route('dashboard') }}" class="btn btn-primary">
            <i class="bi bi-house me-1"></i> Back to Dashboard
        </a>
    </div>
</div>
@endsection
