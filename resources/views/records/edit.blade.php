@extends('layouts.app')
@section('title', 'Edit Medical Record')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('patients.show', $record->visit->patient) }}">{{ $record->visit->patient->name }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('records.show', $record) }}">Medical Record</a></li>
    <li class="breadcrumb-item active">Edit</li>
@endsection

@section('content')

<x-page-header title="Edit Medical Record" subtitle="Only the authoring doctor can amend this record">
    <x-slot:actions>
        <a href="{{ route('records.show', $record) }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back
        </a>
    </x-slot:actions>
</x-page-header>

<div class="alert alert-warning d-flex align-items-center gap-2 mb-4 border-0">
    <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
    <div>
        <strong>Amendment Notice:</strong> You are editing a completed medical record.
        All changes are logged. Only correct genuine errors — do not alter clinical findings retroactively.
    </div>
</div>

<form action="{{ route('records.update', $record) }}" method="POST" data-loading>
@csrf
@method('PUT')

<div class="row g-4">
    <div class="col-lg-8">

        {{-- Vitals --}}
        <div class="form-card mb-4">
            <p class="form-section-title"><i class="bi bi-heart-pulse me-1"></i> Vital Signs</p>
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Systolic</label>
                    <div class="input-group">
                        <input type="number" name="systolic" class="form-control @error('systolic') is-invalid @enderror"
                               value="{{ old('systolic', $record->systolic) }}" min="50" max="300">
                        <span class="input-group-text text-muted" style="font-size:12px">mmHg</span>
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Diastolic</label>
                    <div class="input-group">
                        <input type="number" name="diastolic" class="form-control @error('diastolic') is-invalid @enderror"
                               value="{{ old('diastolic', $record->diastolic) }}" min="30" max="200">
                        <span class="input-group-text text-muted" style="font-size:12px">mmHg</span>
                    </div>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Temp</label>
                    <div class="input-group">
                        <input type="number" name="temperature" class="form-control" step="0.1"
                               value="{{ old('temperature', $record->temperature) }}" min="30" max="45">
                        <span class="input-group-text text-muted" style="font-size:12px">°C</span>
                    </div>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Weight</label>
                    <div class="input-group">
                        <input type="number" name="weight" class="form-control" step="0.1"
                               value="{{ old('weight', $record->weight) }}" min="0.5" max="500">
                        <span class="input-group-text text-muted" style="font-size:12px">kg</span>
                    </div>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Height</label>
                    <div class="input-group">
                        <input type="number" name="height" class="form-control" step="0.1"
                               value="{{ old('height', $record->height) }}" min="30" max="250">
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
                    ['name'=>'subjective','label'=>'S — Subjective','color'=>'#0369a1'],
                    ['name'=>'objective', 'label'=>'O — Objective', 'color'=>'#c2410c'],
                    ['name'=>'assessment','label'=>'A — Assessment','color'=>'#854d0e'],
                    ['name'=>'plan',      'label'=>'P — Plan',      'color'=>'#166534'],
                ];
            @endphp
            @foreach($soapFields as $field)
            <div class="mb-3">
                <label class="form-label fw-semibold" style="color:{{ $field['color'] }}">
                    {{ $field['label'] }} <span class="text-danger">*</span>
                </label>
                <textarea name="{{ $field['name'] }}" rows="3"
                          class="form-control @error($field['name']) is-invalid @enderror"
                          required>{{ old($field['name'], $record->{$field['name']}) }}</textarea>
                <x-form-error :field="$field['name']" />
            </div>
            @endforeach
        </div>
    </div>

    {{-- Diagnoses --}}
    <div class="col-lg-4">
        <div class="form-card">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <p class="form-section-title mb-0"><i class="bi bi-stethoscope me-1"></i> Diagnoses</p>
                <button type="button" id="addDxBtn" class="btn btn-sm btn-outline-danger">
                    <i class="bi bi-plus-lg me-1"></i> Add
                </button>
            </div>
            <div id="diagnosisContainer">
                @php $dxList = old('diagnoses', $record->diagnoses->map(fn($d) => ['icd10_code'=>$d->icd10_code,'icd10_description'=>$d->icd10_description,'diagnosis_type'=>$d->diagnosis_type->value])->toArray()); @endphp
                @foreach($dxList as $i => $dx)
                @include('partials.diagnosis-row', ['index'=>$i, 'dx'=>$dx])
                @endforeach
            </div>
        </div>
    </div>
</div>

<div class="d-flex gap-2 mt-4">
    <button type="submit" class="btn btn-primary px-4">
        <i class="bi bi-check-lg me-1"></i> Save Amendment
    </button>
    <a href="{{ route('records.show', $record) }}" class="btn btn-outline-secondary px-4">Cancel</a>
</div>
</form>

<template id="dxRowTemplate">
    @include('partials.diagnosis-row', ['index'=>'__DX__', 'dx'=>[]])
</template>

@endsection
@push('scripts')
<script>
let dxIndex = {{ count($record->diagnoses) }};
document.getElementById('addDxBtn').addEventListener('click', function () {
    const tpl = document.getElementById('dxRowTemplate').innerHTML.replace(/__DX__/g, dxIndex++);
    const div = document.createElement('div'); div.innerHTML = tpl;
    document.getElementById('diagnosisContainer').appendChild(div.firstElementChild);
});
document.getElementById('diagnosisContainer').addEventListener('click', function(e) {
    const btn = e.target.closest('.remove-row-btn');
    if (btn && document.querySelectorAll('#diagnosisContainer .dx-row').length > 1) btn.closest('.dx-row').remove();
});
</script>
@endpush
