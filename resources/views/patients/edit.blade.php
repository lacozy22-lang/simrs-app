@extends('layouts.app')
@section('title', 'Edit Patient')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('patients.index') }}">Patients</a></li>
    <li class="breadcrumb-item"><a href="{{ route('patients.show', $patient) }}">{{ $patient->name }}</a></li>
    <li class="breadcrumb-item active">Edit</li>
@endsection

@section('content')

<x-page-header title="Edit Patient Record" :subtitle="'MRN: ' . $patient->medical_record_number">
    <x-slot:actions>
        <a href="{{ route('patients.show', $patient) }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back
        </a>
    </x-slot:actions>
</x-page-header>

<form action="{{ route('patients.update', $patient) }}" method="POST" id="patientForm" data-loading>
@csrf
@method('PUT')

<div class="row g-4">
    <div class="col-lg-8">

        {{-- Identity --}}
        <div class="form-card mb-4">
            <p class="form-section-title"><i class="bi bi-person-vcard me-1"></i> Patient Identity</p>
            <div class="row g-3">

                <div class="col-md-8">
                    <label class="form-label" for="name">Full Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" id="name"
                           class="form-control @error('name') is-invalid @enderror"
                           value="{{ old('name', $patient->name) }}" required>
                    <x-form-error field="name" />
                </div>

                <div class="col-md-4">
                    <label class="form-label">Gender <span class="text-danger">*</span></label>
                    <select name="gender" class="form-select @error('gender') is-invalid @enderror" required>
                        @foreach($genders as $g)
                            <option value="{{ $g->value }}"
                                @selected(old('gender', $patient->gender->value) === $g->value)>
                                {{ $g->label() }}
                            </option>
                        @endforeach
                    </select>
                    <x-form-error field="gender" />
                </div>

                <div class="col-md-6">
                    <label class="form-label">NIK <span class="text-danger">*</span></label>
                    <input type="text" name="nik"
                           class="form-control font-monospace @error('nik') is-invalid @enderror"
                           value="{{ old('nik', $patient->nik) }}"
                           maxlength="16" pattern="\d{16}" required>
                    <x-form-error field="nik" />
                </div>

                <div class="col-md-3">
                    <label class="form-label">Date of Birth <span class="text-danger">*</span></label>
                    <input type="date" name="date_of_birth"
                           class="form-control @error('date_of_birth') is-invalid @enderror"
                           value="{{ old('date_of_birth', $patient->date_of_birth->format('Y-m-d')) }}"
                           max="{{ now()->subDay()->format('Y-m-d') }}" required>
                    <x-form-error field="date_of_birth" />
                </div>

                <div class="col-md-3">
                    <label class="form-label">Blood Type</label>
                    <select name="blood_type" class="form-select @error('blood_type') is-invalid @enderror">
                        <option value="">Unknown</option>
                        @foreach($bloodTypes as $bt)
                            <option value="{{ $bt }}"
                                @selected(old('blood_type', $patient->blood_type) === $bt)>
                                {{ $bt }}
                            </option>
                        @endforeach
                    </select>
                </div>

            </div>
        </div>

        {{-- Contact --}}
        <div class="form-card mb-4">
            <p class="form-section-title"><i class="bi bi-geo-alt me-1"></i> Contact & Address</p>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Phone Number</label>
                    <input type="text" name="phone"
                           class="form-control @error('phone') is-invalid @enderror"
                           value="{{ old('phone', $patient->phone) }}">
                    <x-form-error field="phone" />
                </div>
                <div class="col-12">
                    <label class="form-label">Address</label>
                    <textarea name="address" rows="2"
                              class="form-control @error('address') is-invalid @enderror">{{ old('address', $patient->address) }}</textarea>
                </div>
                <div class="col-md-5">
                    <label class="form-label">City</label>
                    <input type="text" name="city"
                           class="form-control @error('city') is-invalid @enderror"
                           value="{{ old('city', $patient->city) }}">
                </div>
                <div class="col-md-7">
                    <label class="form-label">Province</label>
                    <select name="province" class="form-select">
                        <option value="">Select province…</option>
                        @foreach($provinces as $prov)
                            <option value="{{ $prov }}"
                                @selected(old('province', $patient->province) === $prov)>
                                {{ $prov }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        {{-- Allergies --}}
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
                @forelse($patient->allergies as $i => $allergy)
                    <div class="allergy-row border rounded-3 p-3 mb-2 bg-warning-subtle" style="position:relative">
                        <button type="button" class="remove-allergy-btn btn btn-sm btn-icon btn-outline-danger"
                                style="position:absolute;top:10px;right:10px">
                            <i class="bi bi-x-lg"></i>
                        </button>
                        <div class="row g-2">
                            <div class="col-md-5">
                                <label class="form-label mb-1" style="font-size:12px;font-weight:600">Allergen *</label>
                                <input type="text" name="allergies[{{ $i }}][allergen]"
                                       class="form-control form-control-sm"
                                       value="{{ old('allergies.' . $i . '.allergen', $allergy->allergen) }}" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label mb-1" style="font-size:12px;font-weight:600">Reaction</label>
                                <input type="text" name="allergies[{{ $i }}][reaction]"
                                       class="form-control form-control-sm"
                                       value="{{ old('allergies.' . $i . '.reaction', $allergy->reaction) }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label mb-1" style="font-size:12px;font-weight:600">Severity *</label>
                                <select name="allergies[{{ $i }}][severity]" class="form-select form-select-sm" required>
                                    @foreach($severities as $s)
                                        <option value="{{ $s->value }}"
                                            @selected(old('allergies.' . $i . '.severity', $allergy->severity->value) === $s->value)>
                                            {{ $s->label() }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                @empty
                @endforelse
            </div>

            <div id="noAllergyMsg" class="{{ $patient->allergies->count() > 0 ? 'd-none' : '' }} text-muted text-center py-3"
                 style="font-size:13px;border:1.5px dashed #e2e8f0;border-radius:8px">
                <i class="bi bi-check-circle text-success me-1"></i> No known allergies recorded.
            </div>
        </div>

    </div>

    {{-- Coverage --}}
    <div class="col-lg-4">
        <div class="form-card mb-4">
            <p class="form-section-title"><i class="bi bi-shield-check me-1"></i> Coverage Type</p>
            @foreach($patientTypes as $type)
            <label class="d-flex align-items-center gap-2 p-3 rounded-3 mb-2"
                   style="border:1.5px solid #e2e8f0;cursor:pointer">
                <input type="radio" name="patient_type" value="{{ $type->value }}"
                       class="form-check-input mt-0"
                       @checked(old('patient_type', $patient->patient_type->value) === $type->value)
                       onchange="toggleInsurance(this)">
                <span class="fw-semibold" style="font-size:13px">{{ $type->label() }}</span>
            </label>
            @endforeach
            <x-form-error field="patient_type" />

            <div id="insuranceField" style="display:{{ in_array($patient->patient_type->value, ['bpjs','insurance']) ? 'block' : 'none' }}">
                <label class="form-label mt-2">BPJS / Insurance Number</label>
                <input type="text" name="insurance_number"
                       class="form-control font-monospace @error('insurance_number') is-invalid @enderror"
                       value="{{ old('insurance_number', $patient->insurance_number) }}">
                <x-form-error field="insurance_number" />
            </div>
        </div>

        {{-- Read-only info --}}
        <div class="card border-0 bg-secondary-subtle p-3" style="border-radius:10px">
            <h6 class="fw-bold mb-2" style="font-size:12px">Record Information</h6>
            <div style="font-size:12px;line-height:2">
                <div><span class="text-muted">MRN:</span> <strong class="font-monospace">{{ $patient->medical_record_number }}</strong></div>
                <div><span class="text-muted">Registered:</span> {{ $patient->created_at->format('d M Y') }}</div>
                <div><span class="text-muted">Total Visits:</span> {{ $patient->visits()->count() }}</div>
            </div>
        </div>
    </div>
</div>

<div class="d-flex gap-2 mt-4">
    <button type="submit" class="btn btn-primary px-4">
        <i class="bi bi-check-lg me-1"></i> Save Changes
    </button>
    <a href="{{ route('patients.show', $patient) }}" class="btn btn-outline-secondary px-4">Cancel</a>
</div>

</form>

<template id="allergyRowTemplate">
    @include('partials.allergy-row', ['index' => '__INDEX__', 'allergy' => []])
</template>

@endsection

@push('scripts')
<script>
let allergyIndex = {{ $patient->allergies->count() }};

function toggleInsurance(radio) {
    const field = document.getElementById('insuranceField');
    field.style.display = ['bpjs','insurance'].includes(radio.value) ? 'block' : 'none';
}

document.getElementById('addAllergyBtn').addEventListener('click', function () {
    const template = document.getElementById('allergyRowTemplate').innerHTML;
    const html     = template.replace(/__INDEX__/g, allergyIndex++);
    const div      = document.createElement('div');
    div.innerHTML  = html;
    document.getElementById('allergyContainer').appendChild(div.firstElementChild);
    document.getElementById('noAllergyMsg').classList.add('d-none');
});

document.getElementById('allergyContainer').addEventListener('click', function (e) {
    const btn = e.target.closest('.remove-allergy-btn');
    if (!btn) return;
    btn.closest('.allergy-row').remove();
    if (document.querySelectorAll('.allergy-row').length === 0) {
        document.getElementById('noAllergyMsg').classList.remove('d-none');
    }
});
</script>
@endpush
