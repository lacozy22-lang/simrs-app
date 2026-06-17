@extends('layouts.app')
@section('title', '403 — Forbidden')
@section('content')
<div class="d-flex align-items-center justify-content-center" style="min-height:60vh">
    <div class="text-center">
        <div style="font-size:72px;line-height:1;color:#e2e8f0;font-weight:800">403</div>
        <i class="bi bi-shield-exclamation text-danger" style="font-size:48px"></i>
        <h4 class="fw-bold mt-3 mb-2">Access Denied</h4>
        <p class="text-muted mb-4">You don't have permission to access this page.<br>Contact your administrator if you believe this is a mistake.</p>
        <a href="{{ route('dashboard') }}" class="btn btn-primary">
            <i class="bi bi-house me-1"></i> Back to Dashboard
        </a>
    </div>
</div>
@endsection
