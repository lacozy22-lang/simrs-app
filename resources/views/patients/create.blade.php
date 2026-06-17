@extends('layouts.app')
@section('title', 'Register Patient')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('patients.index') }}">Patients</a></li>
    <li class="breadcrumb-item active">Register</li>
@endsection

@section('content')

<x-page-header title="Register New Patient" subtitle="Complete all required fields to register a new patient">
    <x-slot:actions>
        <a href="{{ route('patients.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back
        </a>
    </x-slot:actions>
</x-page-header>

<form action="{{ route('patients.store') }}" method="POST" id="patientForm" data-loading>
@csrf

<div class="row g-4">

    {{-- ── Column 1: Identity & Contact ───────────────────────────────────── --}}
    <div class="col-lg-8">

        {{-- Identity --}}
        <div class="form-card mb-4">
            <p class="form-section-title">
                <i class="bi bi-person-vcard me-1"></i> Patient Identity
            </p>
            <div class="row g-3">

                <div class="col-md-8">
                    <label class="form-label" for="name">Full Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" id="name"
                           class="form-control @error('name') is-invalid @enderror"
                           value="{{ old('name') }}" placeholder="As per national ID card"
                           autocomplete="off" required>
                    <x-form-error field="name" />
                </div>

                <div class="col-md-4">
                    <label class="form-label" for="gender">Gender <span class="text-danger">*</span></label>
                    <select name="gender" id="gender"
                            class="form-select @error('gender') is-invalid @enderror" required>
                        <option value="">Select…</option>
                        @foreach($genders as $g)
                            <option value="{{ $g->value }}" @selected(old('gender') === $g->value)>
                                {{ $g->label() }} / {{ $g->labelId() }}
                            </option>
                        @endforeach
                    </select>
                    <x-form-error field="gender" />
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="nik">
                        NIK (National ID) <span class="text-danger">*</span>
                        <i class="bi bi-info-circle text-muted ms-1"
                           data-bs-toggle="tooltip"
                           title="16-digit Nomor Induk Kependudukan from your KTP"></i>
                    </label>
                    <input type="text" name="nik" id="nik"
                           class="form-control font-monospace @error('nik') is-invalid @enderror"
                           value="{{ old('nik') }}" placeholder="16-digit NIK"
                           maxlength="16" pattern="\d{16}"
                           autocomplete="off" required>
                    <x-form-error field="nik" />
                </div>

                <div class="col-md-3">
                    <label class="form-label" for="date_of_birth">Date of Birth <span class="text-danger">*</span></label>
                    <input type="date" name="date_of_birth" id="date_of_birth"
                           class="form-control @error('date_of_birth') is-invalid @enderror"
                           value="{{ old('date_of_birth') }}"
                           max="{{ now()->subDay()->format('Y-m-d') }}" required>
                    <x-form-error field="date_of_birth" />
                </div>

                <div class="col-md-3">
                    <label class="form-label" for="blood_type">Blood Type</label>
                    <select name="blood_type" id="blood_type"
                            class="form-select @error('blood_type') is-invalid @enderror">
                        <option value="">Unknown</option>
                        @foreach($bloodTypes as $bt)
                            <option value="{{ $bt }}" @selected(old('blood_type') === $bt)>{{ $bt }}</option>
                        @endforeach
                    </select>
                    <x-form-error field="blood_type" />
                </div>

            </div>
        </div>

        {{-- Contact & Address --}}
        <div class="form-card mb-4">
            <p class="form-section-title">
                <i class="bi bi-geo-alt me-1"></i> Contact & Address
            </p>
            <div class="row g-3">

                <div class="col-md-6">
                    <label class="form-label" for="phone">Phone Number</label>
                    <input type="text" name="phone" id="phone"
                           class="form-control @error('phone') is-invalid @enderror"
                           value="{{ old('phone') }}" placeholder="08xxxxxxxxxx">
                    <x-form-error field="phone" />
                </div>

                <div class="col-12">
                    <label class="form-label" for="address">Full Address</label>
                    <textarea name="address" id="address" rows="2"
                              class="form-control @error('address') is-invalid @enderror"
                              placeholder="Street address, RT/RW, Kelurahan, Kecamatan">{{ old('address') }}</textarea>
                    <x-form-error field="address" />
                </div>

                <div class="col-md-5">
                    <label class="form-label" for="city">City / Kota</label>
                    <input type="text" name="city" id="city"
                           class="form-control @error('city') is-invalid @enderror"
                           value="{{ old('city') }}" placeholder="e.g. Bandung">
                    <x-form-error field="city" />
                </div>

                <div class="col-md-7">
                    <label class="form-label" for="province">Province</label>
                    <select name="province" id="province"
                            class="form-select @error('province') is-invalid @enderror">
                        <option value="">Select province…</option>
                        @foreach($provinces as $prov)
                            <option value="{{ $prov }}" @selected(old('province') === $prov)>{{ $prov }}</option>
                        @endforeach
                    </select>
                    <x-form-error field="province" />
                </div>

            </div>
        </div>

        {{-- Allergy Section --}}
        <div class="form-card">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <p class="form-section-title mb-0">
                    <i class="bi bi-exclamation-triangle me-1"></i> Known Allergies
                </p>
                <button type="button" id="addAllergyBtn" class="btn btn-sm btn-outline-warning">
                    <i class="bi bi-plus-lg me-1"></i> Add Allergy
                </button>
            </div>

            <div id="allergyContainer">
                @if(old('allergies'))
                    @foreach(old('allergies') as $i => $allergy)
                        @include('partials.allergy-row', ['index' => $i, 'allergy' => $allergy])
                    @endforeach
                @endif
            </div>

            <div id="noAllergyMsg" class="{{ old('allergies') ? 'd-none' : '' }} text-muted text-center py-3"
                 style="font-size:13px;border:1.5px dashed #e2e8f0;border-radius:8px">
                <i class="bi bi-check-circle text-success me-1"></i>
                No known allergies recorded. Click "Add Allergy" to add one.
            </div>
        </div>

    </div>

    {{-- ── Column 2: Insurance & Summary ───────────────────────────────────── --}}
    <div class="col-lg-4">

        {{-- Patient Type & Insurance --}}
        <div class="form-card mb-4">
            <p class="form-section-title">
                <i class="bi bi-shield-check me-1"></i> Coverage Type
            </p>

            <div class="mb-3">
                <label class="form-label">Patient Type <span class="text-danger">*</span></label>
                @foreach($patientTypes as $type)
                <label class="d-flex align-items-center gap-2 p-3 rounded-3 mb-2"
                       style="border:1.5px solid #e2e8f0;cursor:pointer">
                    <input type="radio" name="patient_type" value="{{ $type->value }}"
                           class="form-check-input mt-0"
                           @checked(old('patient_type', 'general') === $type->value)
                           onchange="toggleInsurance(this)">
                    <div>
                        <div class="fw-semibold" style="font-size:13px">{{ $type->label() }}</div>
                    </div>
                </label>
                @endforeach
                <x-form-error field="patient_type" />
            </div>

            <div id="insuranceField" style="display:{{ in_array(old('patient_type'), ['bpjs','insurance']) ? 'block' : 'none' }}">
                <label class="form-label" for="insurance_number">
                    BPJS / Insurance Number <span class="text-danger">*</span>
                </label>
                <input type="text" name="insurance_number" id="insurance_number"
                       class="form-control font-monospace @error('insurance_number') is-invalid @enderror"
                       value="{{ old('insurance_number') }}"
                       placeholder="Policy / BPJS number">
                <x-form-error field="insurance_number" />
            </div>
        </div>

        {{-- Help card --}}
        <div class="card border-0 bg-primary-subtle p-3" style="border-radius:10px">
            <h6 class="fw-bold mb-2" style="font-size:13px;color:#1d4ed8">
                <i class="bi bi-info-circle me-1"></i> Registration Notes
            </h6>
            <ul class="mb-0 ps-3" style="font-size:12px;color:#1d4ed8;line-height:1.8">
                <li>Medical Record Number (MRN) is auto-generated</li>
                <li>NIK must match the patient's ID card exactly</li>
                <li>BPJS/Insurance number required for non-general patients</li>
                <li>Allergy information is critical for prescriptions</li>
            </ul>
        </div>

    </div>
</div>

{{-- Action Buttons --}}
<div class="d-flex gap-2 mt-4">
    <button type="submit" class="btn btn-primary px-4">
        <i class="bi bi-person-check me-1"></i> Register Patient
    </button>
    <a href="{{ route('patients.index') }}" class="btn btn-outline-secondary px-4">Cancel</a>
</div>

</form>

{{-- Allergy row template (hidden, cloned by JS) --}}
<template id="allergyRowTemplate">
    @include('partials.allergy-row', ['index' => '__INDEX__', 'allergy' => []])
</template>

@endsection

@push('scripts')
<script>
let allergyIndex = {{ old('allergies') ? count(old('allergies')) : 0 }};

// Show/hide insurance number field based on patient type
function toggleInsurance(radio) {
    const field = document.getElementById('insuranceField');
    field.style.display = ['bpjs','insurance'].includes(radio.value) ? 'block' : 'none';
    document.getElementById('insurance_number').required = ['bpjs','insurance'].includes(radio.value);
}

// Add allergy row
document.getElementById('addAllergyBtn').addEventListener('click', function () {
    const template = document.getElementById('allergyRowTemplate').innerHTML;
    const html     = template.replace(/__INDEX__/g, allergyIndex++);
    const div      = document.createElement('div');
    div.innerHTML  = html;
    document.getElementById('allergyContainer').appendChild(div.firstElementChild);
    document.getElementById('noAllergyMsg').classList.add('d-none');
});

// Remove allergy row (delegated)
document.getElementById('allergyContainer').addEventListener('click', function (e) {
    const btn = e.target.closest('.remove-allergy-btn');
    if (!btn) return;
    btn.closest('.allergy-row').remove();
    if (document.querySelectorAll('.allergy-row').length === 0) {
        document.getElementById('noAllergyMsg').classList.remove('d-none');
    }
});

// NIK: allow only digits
document.getElementById('nik').addEventListener('input', function () {
    this.value = this.value.replace(/\D/g, '').slice(0, 16);
    this.setCustomValidity(this.value.length === 16 ? '' : 'NIK must be exactly 16 digits');
});
</script>
@endpush
