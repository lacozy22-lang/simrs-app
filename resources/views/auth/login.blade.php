@extends('layouts.guest')

@section('title', 'Sign In')

@section('content')
<div class="auth-card">

    {{-- Header --}}
    <div class="auth-card-header">
        <div class="auth-logo">
            <i class="bi bi-hospital-fill"></i>
        </div>
        <h5 class="fw-bold mb-1">SIMRS</h5>
        <p class="mb-0 text-white-50" style="font-size:13px">Hospital Management Information System</p>
    </div>

    {{-- Body --}}
    <div class="auth-card-body">
        <h6 class="fw-bold mb-1">Sign in to your account</h6>
        <p class="text-muted mb-4" style="font-size:13px">Enter your credentials to access the system.</p>

        {{-- Session errors --}}
        @if($errors->any())
            <div class="alert alert-danger d-flex align-items-center gap-2 mb-3 py-2 px-3" style="font-size:13px">
                <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
                <div>{{ $errors->first() }}</div>
            </div>
        @endif

        @if(session('success'))
            <div class="alert alert-success d-flex align-items-center gap-2 mb-3 py-2 px-3" style="font-size:13px">
                <i class="bi bi-check-circle-fill flex-shrink-0"></i>
                <div>{{ session('success') }}</div>
            </div>
        @endif

        <form action="{{ route('login.post') }}" method="POST" data-loading>
            @csrf

            {{-- Email --}}
            <div class="auth-input-group">
                <i class="bi bi-envelope input-icon"></i>
                <input
                    type="email"
                    name="email"
                    id="email"
                    class="form-control @error('email') is-invalid @enderror"
                    placeholder="Email address"
                    value="{{ old('email') }}"
                    autocomplete="email"
                    autofocus
                    required
                >
            </div>

            {{-- Password --}}
            <div class="auth-input-group has-toggle">
                <i class="bi bi-lock input-icon"></i>
                <input
                    type="password"
                    name="password"
                    id="password"
                    class="form-control @error('password') is-invalid @enderror"
                    placeholder="Password"
                    autocomplete="current-password"
                    required
                >
                <button type="button" class="toggle-password" data-target="password" tabindex="-1">
                    <i class="bi bi-eye-slash"></i>
                </button>
            </div>

            {{-- Remember me --}}
            <div class="d-flex align-items-center justify-content-between mb-4">
                <div class="form-check mb-0">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember">
                    <label class="form-check-label text-muted" for="remember" style="font-size:13px">
                        Remember me
                    </label>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-auth w-100">
                <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
            </button>
        </form>

        {{-- Demo credentials hint (remove in production) --}}
        @if(app()->environment('local'))
        <div class="mt-4 p-3 rounded-3" style="background:#f8fafc;border:1px dashed #e2e8f0">
            <p class="fw-semibold mb-2" style="font-size:12px;color:#64748b">
                <i class="bi bi-info-circle me-1"></i>DEMO CREDENTIALS
            </p>
            <div style="font-size:12px;color:#475569;line-height:1.8">
                <div><strong>Admin:</strong> admin@simrs.test / Admin@12345</div>
                <div><strong>Doctor:</strong> dr.siti@simrs.test / Doctor@12345</div>
                <div><strong>Receptionist:</strong> receptionist@simrs.test / Staff@12345</div>
                <div><strong>Cashier:</strong> cashier@hospital.com / Cashier@12345</div>
                <div><strong>Nurse:</strong> nurse@hospital.com / Nurse@12345</div>
            </div>
        </div>
        @endif
    </div>

</div>

<p class="text-center text-white-50 mt-4" style="font-size:12px">
    &copy; {{ date('Y') }} SIMRS &mdash; Hospital Management Information System
</p>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const togglePassword = document.querySelector('.toggle-password');
    const passwordInput = document.querySelector('#password');

    if (togglePassword && passwordInput) {
        togglePassword.addEventListener('click', function() {
            // Toggle the type attribute
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            
            // Toggle the eye / eye-slash icon
            const icon = this.querySelector('i');
            icon.classList.toggle('bi-eye');
            icon.classList.toggle('bi-eye-slash');
        });
    }
});
</script>

@endsection
