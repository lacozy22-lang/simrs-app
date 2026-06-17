@extends('layouts.app')

@section('title', 'Create User')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('users.index') }}">Users</a></li>
    <li class="breadcrumb-item active">Create</li>
@endsection

@section('content')

<x-page-header title="Create New User" subtitle="Add a new staff account to the system">
    <x-slot:actions>
        <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back
        </a>
    </x-slot:actions>
</x-page-header>

<form action="{{ route('users.store') }}" method="POST" data-loading>
@csrf

<div class="row g-4">

    {{-- Left column: account info --}}
    <div class="col-lg-8">
        <div class="form-card">

            <p class="form-section-title">Account Information</p>

            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label" for="name">Full Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" id="name"
                           class="form-control @error('name') is-invalid @enderror"
                           value="{{ old('name') }}" placeholder="e.g. Siti Aminah" required>
                    <x-form-error field="name" />
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="email">Email Address <span class="text-danger">*</span></label>
                    <input type="email" name="email" id="email"
                           class="form-control @error('email') is-invalid @enderror"
                           value="{{ old('email') }}" placeholder="user@hospital.com" required>
                    <x-form-error field="email" />
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="status">Account Status <span class="text-danger">*</span></label>
                    <select name="status" id="status"
                            class="form-select @error('status') is-invalid @enderror" required>
                        @foreach($statuses as $s)
                            <option value="{{ $s->value }}" @selected(old('status', 'active') === $s->value)>
                                {{ $s->label() }}
                            </option>
                        @endforeach
                    </select>
                    <x-form-error field="status" />
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="password">
                        Password <span class="text-danger">*</span>
                    </label>
                    <div class="input-group">
                        <input type="password" name="password" id="password"
                               class="form-control @error('password') is-invalid @enderror"
                               placeholder="Min 8 chars, mixed case, numbers, symbols" required>
                        <button type="button" class="btn btn-outline-secondary toggle-password" data-target="password">
                            <i class="bi bi-eye-slash"></i>
                        </button>
                    </div>
                    <x-form-error field="password" />
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="password_confirmation">
                        Confirm Password <span class="text-danger">*</span>
                    </label>
                    <div class="input-group">
                        <input type="password" name="password_confirmation" id="password_confirmation"
                               class="form-control"
                               placeholder="Repeat password" required>
                        <button type="button" class="btn btn-outline-secondary toggle-password" data-target="password_confirmation">
                            <i class="bi bi-eye-slash"></i>
                        </button>
                    </div>
                </div>
            </div>

        </div>
    </div>

    {{-- Right column: role assignment --}}
    <div class="col-lg-4">
        <div class="form-card h-100">
            <p class="form-section-title">Role Assignment</p>
            <p class="text-muted mb-3" style="font-size:12.5px">
                Assign one or more roles. Permissions are inherited from the role.
            </p>

            @error('roles')
                <div class="alert alert-danger py-2 px-3 mb-3" style="font-size:13px">{{ $message }}</div>
            @enderror

            <div class="d-flex flex-column gap-2">
                @foreach($roles as $role)
                <label class="d-flex align-items-start gap-3 p-3 rounded-3 cursor-pointer role-option"
                       style="border:1.5px solid #e2e8f0;cursor:pointer;transition:.15s">
                    <input type="checkbox"
                           name="roles[]"
                           value="{{ $role->id }}"
                           class="form-check-input mt-0 flex-shrink-0"
                           @checked(in_array($role->id, old('roles', [])))>
                    <div>
                        <div class="fw-semibold" style="font-size:13.5px">{{ $role->label }}</div>
                        <small class="text-muted">{{ $role->permissions->count() }} permissions</small>
                    </div>
                </label>
                @endforeach
            </div>
        </div>
    </div>

</div>

{{-- Submit --}}
<div class="d-flex gap-2 mt-4">
    <button type="submit" class="btn btn-primary px-4">
        <i class="bi bi-check-lg me-1"></i> Create User
    </button>
    <a href="{{ route('users.index') }}" class="btn btn-outline-secondary px-4">Cancel</a>
</div>

</form>
@endsection
