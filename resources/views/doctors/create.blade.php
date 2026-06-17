@extends('layouts.app')
@section('title', 'Add Doctor')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('doctors.index') }}">Doctors</a></li>
    <li class="breadcrumb-item active">Add Doctor</li>
@endsection

@section('content')

<x-page-header title="Add New Doctor" subtitle="Link a user account to a doctor profile">
    <x-slot:actions>
        <a href="{{ route('doctors.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back
        </a>
    </x-slot:actions>
</x-page-header>

<form action="{{ route('doctors.store') }}" method="POST" data-loading>
@csrf
<div class="row g-4">
    <div class="col-lg-8">
        <div class="form-card">
            <p class="form-section-title"><i class="bi bi-person-badge me-1"></i> Doctor Profile</p>

            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label">User Account <span class="text-danger">*</span></label>
                    <select name="user_id" class="form-select @error('user_id') is-invalid @enderror" required>
                        <option value="">— Select user account —</option>
                        @forelse($availableUsers as $user)
                            <option value="{{ $user->id }}" @selected(old('user_id') == $user->id)>
                                {{ $user->name }} ({{ $user->email }})
                            </option>
                        @empty
                            <option disabled>No available users with Doctor role</option>
                        @endforelse
                    </select>
                    <div class="form-text">
                        Only users with the <strong>Doctor</strong> role and no existing profile are shown.
                        <a href="{{ route('users.create') }}">Create a new user account</a> if needed.
                    </div>
                    <x-form-error field="user_id" />
                </div>

                <div class="col-md-6">
                    <label class="form-label">Polyclinic <span class="text-danger">*</span></label>
                    <select name="polyclinic_id" class="form-select @error('polyclinic_id') is-invalid @enderror" required>
                        <option value="">— Select polyclinic —</option>
                        @foreach($polyclinics as $poly)
                            <option value="{{ $poly->id }}" @selected(old('polyclinic_id') == $poly->id)>
                                [{{ $poly->code }}] {{ $poly->name }}
                            </option>
                        @endforeach
                    </select>
                    <x-form-error field="polyclinic_id" />
                </div>

                <div class="col-md-6">
                    <label class="form-label">Specialization <span class="text-danger">*</span></label>
                    <select name="specialization_id" class="form-select @error('specialization_id') is-invalid @enderror" required>
                        <option value="">— Select specialization —</option>
                        @foreach($specializations as $spec)
                            <option value="{{ $spec->id }}" @selected(old('specialization_id') == $spec->id)>
                                {{ $spec->name }}
                            </option>
                        @endforeach
                    </select>
                    <x-form-error field="specialization_id" />
                </div>

                <div class="col-md-6">
                    <label class="form-label">Employee Number <span class="text-danger">*</span></label>
                    <input type="text" name="employee_number"
                           class="form-control font-monospace @error('employee_number') is-invalid @enderror"
                           value="{{ old('employee_number') }}" placeholder="e.g. EMP-001" required>
                    <x-form-error field="employee_number" />
                </div>

                <div class="col-md-6">
                    <label class="form-label">
                        STR Number
                        <span class="badge bg-warning-subtle text-warning ms-1" style="font-size:10px">Important</span>
                    </label>
                    <input type="text" name="str_number"
                           class="form-control font-monospace @error('str_number') is-invalid @enderror"
                           value="{{ old('str_number') }}" placeholder="Surat Tanda Registrasi">
                    <div class="form-text text-warning">
                        <i class="bi bi-exclamation-triangle me-1"></i>
                        STR is a legal requirement. Fill this as soon as available.
                    </div>
                    <x-form-error field="str_number" />
                </div>

                <div class="col-md-6">
                    <label class="form-label">Phone</label>
                    <input type="text" name="phone"
                           class="form-control @error('phone') is-invalid @enderror"
                           value="{{ old('phone') }}" placeholder="Direct phone number">
                    <x-form-error field="phone" />
                </div>

                <div class="col-12">
                    <label class="form-label">Professional Bio</label>
                    <textarea name="bio" rows="3"
                              class="form-control @error('bio') is-invalid @enderror"
                              placeholder="Brief professional background, years of experience, subspecialties…">{{ old('bio') }}</textarea>
                    <x-form-error field="bio" />
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 bg-info-subtle p-3" style="border-radius:10px">
            <h6 class="fw-bold mb-2" style="font-size:13px;color:#0c4a6e">
                <i class="bi bi-info-circle me-1"></i> Next Steps
            </h6>
            <ul class="mb-0 ps-3" style="font-size:12px;color:#0c4a6e;line-height:1.9">
                <li>After creating the profile, set up the doctor's weekly schedule</li>
                <li>At least one active schedule is needed before queues can be generated</li>
                <li>The linked user account will be used to log in to the doctor portal</li>
            </ul>
        </div>
    </div>
</div>

<div class="d-flex gap-2 mt-4">
    <button type="submit" class="btn btn-primary px-4">
        <i class="bi bi-check-lg me-1"></i> Create Doctor Profile
    </button>
    <a href="{{ route('doctors.index') }}" class="btn btn-outline-secondary px-4">Cancel</a>
</div>
</form>
@endsection
