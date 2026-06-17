@extends('layouts.app')
@section('title', 'Write Medical Record')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('queues.index') }}">Queue</a></li>
    <li class="breadcrumb-item active">Medical Record</li>
@endsection

@section('content')

<x-page-header title="Write Medical Record" :subtitle="$visit->patient->name . ' — ' . now()->format('d F Y')">
    <x-slot:actions>
        <a href="{{ route('visits.show', $visit) }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Visit
        </a>
    </x-slot:actions>
</x-page-header>

{{-- Allergy alert banner --}}
@if($visit->patient->allergies->count() > 0)
<div class="alert alert-warning d-flex align-items-start gap-3 mb-4 border-0 shadow-sm">
    <i class="bi bi-exclamation-triangle-fill fs-4 flex-shrink-0 mt-1"></i>
    <div>
        <strong>Allergy Alert for {{ $visit->patient->name }}</strong>
        <div class="mt-1">
            @foreach($visit->patient->allergies as $allergy)
            <span class="badge bg-warning text-dark me-1">
                {{ $allergy->allergen }}
                <span class="opacity-75">({{ $allergy->severity->label() }})</span>
            </span>
            @endforeach
        </div>
    </div>
</div>
@endif

<form action="{{ route('visits.records.store', $visit) }}" method="POST" id="recordForm" data-loading>
@csrf

<div class="row g-4">

    {{-- Left: SOAP + Vitals --}}
    <div class="col-lg-8">

        {{-- Vitals --}}
        <div class="form-card mb-4">
            <p class="form-section-title"><i class="bi bi-heart-pulse me-1"></i> Vital Signs (Optional)</p>
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Systolic BP</label>
                    <div class="input-group">
                        <input type="number" name="systolic" class="form-control @error('systolic') is-invalid @enderror"
                               value="{{ old('systolic') }}" placeholder="120" min="50" max="300" step="1">
                        <span class="input-group-text text-muted" style="font-size:12px">mmHg</span>
                    </div>
                    <x-form-error field="systolic" />
                </div>
                <div class="col-md-3">
                    <label class="form-label">Diastolic BP</label>
                    <div class="input-group">
                        <input type="number" name="diastolic" class="form-control @error('diastolic') is-invalid @enderror"
                               value="{{ old('diastolic') }}" placeholder="80" min="30" max="200" step="1">
                        <span class="input-group-text text-muted" style="font-size:12px">mmHg</span>
                    </div>
                    <x-form-error field="diastolic" />
                </div>
                <div class="col-md-2">
                    <label class="form-label">Temp</label>
                    <div class="input-group">
                        <input type="number" name="temperature" class="form-control @error('temperature') is-invalid @enderror"
                               value="{{ old('temperature') }}" placeholder="36.5" min="30" max="45" step="0.1">
                        <span class="input-group-text text-muted" style="font-size:12px">°C</span>
                    </div>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Weight</label>
                    <div class="input-group">
                        <input type="number" name="weight" class="form-control @error('weight') is-invalid @enderror"
                               value="{{ old('weight') }}" placeholder="60" min="0.5" max="500" step="0.1">
                        <span class="input-group-text text-muted" style="font-size:12px">kg</span>
                    </div>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Height</label>
                    <div class="input-group">
                        <input type="number" name="height" class="form-control @error('height') is-invalid @enderror"
                               value="{{ old('height') }}" placeholder="165" min="30" max="250" step="0.1">
                        <span class="input-group-text text-muted" style="font-size:12px">cm</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- SOAP --}}
        <div class="form-card mb-4">
            <p class="form-section-title"><i class="bi bi-clipboard2 me-1"></i> SOAP Note</p>

            @php
                $soapFields = [
                    ['name'=>'subjective', 'label'=>'S — Subjective', 'placeholder'=>"Patient's chief complaint in their own words.\nExample: 'Pasien mengeluh demam 3 hari, batuk berdahak, pilek.'", 'color'=>'#0369a1'],
                    ['name'=>'objective',  'label'=>'O — Objective',  'placeholder'=>"Physical examination findings, measurable observations.\nExample: 'TD 120/80, N 88x/mnt, Suhu 37.8°C. Faring hiperemis (+).'", 'color'=>'#c2410c'],
                    ['name'=>'assessment', 'label'=>'A — Assessment', 'placeholder'=>"Clinical impression and reasoning.\nExample: 'Suspek ISPA atas non-komplikasi.'", 'color'=>'#854d0e'],
                    ['name'=>'plan',       'label'=>'P — Plan',       'placeholder'=>"Treatment plan, referrals, follow-up instructions.\nExample: 'Terapi simtomatik. Bed rest. Minum banyak. Kontrol bila demam tidak turun dalam 3 hari.'", 'color'=>'#166534'],
                ];
            @endphp

            @foreach($soapFields as $field)
            <div class="mb-3">
                <label class="form-label fw-semibold" style="color:{{ $field['color'] }}">
                    {{ $field['label'] }} <span class="text-danger">*</span>
                </label>
                <textarea name="{{ $field['name'] }}" rows="3"
                          class="form-control @error($field['name']) is-invalid @enderror"
                          placeholder="{{ $field['placeholder'] }}" required>{{ old($field['name']) }}</textarea>
                <x-form-error :field="$field['name']" />
            </div>
            @endforeach
        </div>

    </div>

    {{-- Right: Diagnoses + Prescription + Patient ref --}}
    <div class="col-lg-4">

        {{-- Diagnoses --}}
        <div class="form-card mb-4">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <p class="form-section-title mb-0">
                    <i class="bi bi-stethoscope me-1"></i> ICD-10 Diagnoses
                </p>
                <button type="button" id="addDxBtn" class="btn btn-sm btn-outline-danger">
                    <i class="bi bi-plus-lg me-1"></i> Add
                </button>
            </div>

            @error('diagnoses')
            <div class="alert alert-danger py-2 px-3 mb-2" style="font-size:12.5px">{{ $message }}</div>
            @enderror

            <div id="diagnosisContainer">
                @php $dxList = old('diagnoses', [['icd10_code'=>'','icd10_description'=>'','diagnosis_type'=>'primary']]); @endphp
                @foreach($dxList as $i => $dx)
                @include('partials.diagnosis-row', ['index'=>$i, 'dx'=>$dx])
                @endforeach
            </div>
        </div>

        {{-- Prescription toggle --}}
        <div class="form-card mb-4">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <p class="form-section-title mb-0"><i class="bi bi-capsule me-1"></i> Prescription</p>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="has_prescription"
                           id="hasPrescription" value="1"
                           @checked(old('has_prescription'))
                           onchange="document.getElementById('prescriptionSection').style.display=this.checked?'block':'none'">
                </div>
            </div>

            <div id="prescriptionSection" style="display:{{ old('has_prescription') ? 'block' : 'none' }}">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <small class="text-muted fw-semibold">Medicine Items</small>
                    <button type="button" id="addMedBtn" class="btn btn-sm btn-outline-secondary" style="font-size:11px">
                        <i class="bi bi-plus-lg me-1"></i> Add Medicine
                    </button>
                </div>
                <div id="medicineContainer">
                    @if(old('prescription_items'))
                    @foreach(old('prescription_items') as $mi => $med)
                    @include('partials.medicine-row', ['index'=>$mi, 'med'=>$med])
                    @endforeach
                    @else
                    @include('partials.medicine-row', ['index'=>0, 'med'=>[]])
                    @endif
                </div>
                <div class="mt-2">
                    <label class="form-label" style="font-size:12px">Prescription Notes</label>
                    <textarea name="prescription_notes" rows="2" class="form-control form-control-sm"
                              placeholder="Additional instructions for pharmacy…">{{ old('prescription_notes') }}</textarea>
                </div>
            </div>
        </div>

        {{-- Previous records reference --}}
        @if($previousRecords->count() > 0)
        <div class="card border-0 bg-info-subtle p-3" style="border-radius:10px">
            <h6 class="fw-bold mb-2" style="font-size:12px;color:#0c4a6e">
                <i class="bi bi-clock-history me-1"></i> Previous Records
            </h6>
            @foreach($previousRecords as $prev)
            <div class="mb-2 pb-2 {{ !$loop->last ? 'border-bottom' : '' }}" style="font-size:12px;color:#075985">
                <div class="fw-semibold">{{ $prev->visit->visit_date->format('d M Y') }}</div>
                @foreach($prev->diagnoses->take(2) as $dx)
                <div><span class="font-monospace">{{ $dx->icd10_code }}</span> — {{ Str::limit($dx->icd10_description, 30) }}</div>
                @endforeach
            </div>
            @endforeach
        </div>
        @endif

    </div>
</div>

{{-- Actions --}}
<div class="d-flex gap-2 mt-4">
    <button type="submit" class="btn btn-success px-4">
        <i class="bi bi-check-lg me-1"></i> Save Medical Record
    </button>
    <a href="{{ route('visits.show', $visit) }}" class="btn btn-outline-secondary px-4">Cancel</a>
</div>

</form>

<template id="dxRowTemplate">
    @include('partials.diagnosis-row', ['index'=>'__DX__', 'dx'=>[]])
</template>
<template id="medRowTemplate">
    @include('partials.medicine-row', ['index'=>'__MED__', 'med'=>[]])
</template>

@endsection

@push('scripts')
<script>
let dxIndex  = {{ count(old('diagnoses', [[]])) }};
let medIndex = {{ old('prescription_items') ? count(old('prescription_items')) : 1 }};

document.getElementById('addDxBtn').addEventListener('click', function () {
    const tpl = document.getElementById('dxRowTemplate').innerHTML.replace(/__DX__/g, dxIndex++);
    const div = document.createElement('div'); div.innerHTML = tpl;
    document.getElementById('diagnosisContainer').appendChild(div.firstElementChild);
});

document.getElementById('addMedBtn').addEventListener('click', function () {
    const tpl = document.getElementById('medRowTemplate').innerHTML.replace(/__MED__/g, medIndex++);
    const div = document.createElement('div'); div.innerHTML = tpl;
    document.getElementById('medicineContainer').appendChild(div.firstElementChild);
});

document.getElementById('diagnosisContainer').addEventListener('click', function(e) {
    const btn = e.target.closest('.remove-row-btn');
    if (btn && document.querySelectorAll('#diagnosisContainer .dx-row').length > 1) {
        btn.closest('.dx-row').remove();
    }
});

document.getElementById('medicineContainer').addEventListener('click', function(e) {
    const btn = e.target.closest('.remove-row-btn');
    if (btn) btn.closest('.med-row').remove();
});
</script>
@endpush
