@extends('layouts.app')
@section('title', 'Patient History')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('patients.index') }}">Patients</a></li>
    <li class="breadcrumb-item"><a href="{{ route('patients.show', $patient) }}">{{ $patient->name }}</a></li>
    <li class="breadcrumb-item active">Visit History</li>
@endsection

@section('content')

<x-page-header
    :title="$patient->name . ' — Visit History'"
    :subtitle="'MRN: ' . $patient->medical_record_number . ' · ' . $visits->total() . ' total visits'"
>
    <x-slot:actions>
        <a href="{{ route('patients.show', $patient) }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Profile
        </a>
    </x-slot:actions>
</x-page-header>

{{-- Patient summary strip --}}
<div class="card border-0 shadow-sm mb-4" style="border-radius:12px">
    <div class="card-body p-3">
        <div class="row g-3 align-items-center">
            <div class="col-auto">
                <div class="avatar-circle" style="width:48px;height:48px;font-size:18px">
                    {{ strtoupper(substr($patient->name, 0, 1)) }}
                </div>
            </div>
            <div class="col">
                <div class="fw-bold">{{ $patient->name }}</div>
                <small class="text-muted">
                    {{ $patient->age_string }} &middot; {{ $patient->gender->label() }} &middot;
                    @if($patient->blood_type)
                        <span class="badge bg-danger-subtle text-danger">{{ $patient->blood_type }}</span>
                    @endif
                </small>
            </div>
            @if($patient->allergies->count() > 0)
            <div class="col-auto">
                <div class="alert alert-warning py-1 px-3 mb-0" style="font-size:12px">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                    <strong>Allergies:</strong>
                    {{ $patient->allergies->pluck('allergen')->implode(', ') }}
                </div>
            </div>
            @endif
        </div>
    </div>
</div>

{{-- Visit timeline --}}
@forelse($visits as $visit)
<div class="card border-0 shadow-sm mb-3" style="border-radius:12px;
     border-left:4px solid {{ $visit->status->value === 'completed' ? '#22c55e' : ($visit->status->value === 'cancelled' ? '#f87171' : '#3b82f6') }} !important;
     border-left-style:solid !important">
    <div class="card-body p-4">

        {{-- Visit header --}}
        <div class="d-flex align-items-start justify-content-between flex-wrap gap-2 mb-3">
            <div>
                <h6 class="fw-bold mb-1">
                    <i class="bi bi-calendar-event me-1 text-muted"></i>
                    {{ $visit->visit_date->format('l, d F Y') }}
                </h6>
                <div class="d-flex align-items-center gap-2 flex-wrap" style="font-size:13px">
                    <span class="text-muted">
                        <i class="bi bi-person-badge me-1"></i>{{ $visit->doctor->full_title }}
                    </span>
                    <span class="text-muted">·</span>
                    <span class="badge bg-secondary-subtle text-secondary">
                        {{ $visit->polyclinic->name }}
                    </span>
                    <span class="text-muted">·</span>
                    <span class="text-muted font-monospace" style="font-size:11px">
                        Queue: {{ $visit->queue->queue_number ?? '—' }}
                    </span>
                </div>
            </div>
            <x-badge-status :status="$visit->status" />
        </div>

        @if($visit->medicalRecord)
        @php $record = $visit->medicalRecord; @endphp

        {{-- SOAP record --}}
        <div class="row g-3 mb-3">

            {{-- Vitals strip --}}
            @if($record->systolic || $record->temperature || $record->weight)
            <div class="col-12">
                <div class="d-flex flex-wrap gap-3 p-2 rounded-3" style="background:#f8fafc;font-size:12px">
                    @if($record->blood_pressure)
                    <span><i class="bi bi-heart-pulse text-danger me-1"></i>BP: <strong>{{ $record->blood_pressure }}</strong></span>
                    @endif
                    @if($record->temperature)
                    <span><i class="bi bi-thermometer-half text-warning me-1"></i>Temp: <strong>{{ $record->temperature }}°C</strong></span>
                    @endif
                    @if($record->weight)
                    <span><i class="bi bi-person me-1 text-info"></i>Weight: <strong>{{ $record->weight }} kg</strong></span>
                    @endif
                    @if($record->height)
                    <span><i class="bi bi-rulers me-1 text-info"></i>Height: <strong>{{ $record->height }} cm</strong></span>
                    @endif
                    @if($record->bmi)
                    <span><i class="bi bi-calculator me-1 text-secondary"></i>BMI: <strong>{{ $record->bmi }}</strong></span>
                    @endif
                </div>
            </div>
            @endif

            {{-- Subjective (chief complaint) --}}
            <div class="col-md-6">
                <div class="p-3 rounded-3 h-100" style="background:#f0f9ff;border:1px solid #bae6fd">
                    <div class="fw-bold mb-1" style="font-size:11px;text-transform:uppercase;color:#0369a1;letter-spacing:.05em">
                        <i class="bi bi-chat-left-text me-1"></i> Subjective (Complaint)
                    </div>
                    <p class="mb-0" style="font-size:13px">{{ $record->subjective }}</p>
                </div>
            </div>

            {{-- Assessment --}}
            <div class="col-md-6">
                <div class="p-3 rounded-3 h-100" style="background:#fef9c3;border:1px solid #fde047">
                    <div class="fw-bold mb-1" style="font-size:11px;text-transform:uppercase;color:#854d0e;letter-spacing:.05em">
                        <i class="bi bi-clipboard2-check me-1"></i> Assessment
                    </div>
                    <p class="mb-0" style="font-size:13px">{{ $record->assessment }}</p>
                </div>
            </div>

            {{-- Plan --}}
            <div class="col-md-6">
                <div class="p-3 rounded-3 h-100" style="background:#f0fdf4;border:1px solid #bbf7d0">
                    <div class="fw-bold mb-1" style="font-size:11px;text-transform:uppercase;color:#166534;letter-spacing:.05em">
                        <i class="bi bi-journal-medical me-1"></i> Plan / Treatment
                    </div>
                    <p class="mb-0" style="font-size:13px">{{ $record->plan }}</p>
                </div>
            </div>

            {{-- Diagnoses --}}
            @if($record->diagnoses->count() > 0)
            <div class="col-md-6">
                <div class="p-3 rounded-3 h-100" style="background:#fdf2f8;border:1px solid #f9a8d4">
                    <div class="fw-bold mb-2" style="font-size:11px;text-transform:uppercase;color:#9d174d;letter-spacing:.05em">
                        <i class="bi bi-stethoscope me-1"></i> Diagnoses (ICD-10)
                    </div>
                    @foreach($record->diagnoses as $dx)
                    <div class="d-flex align-items-start gap-2 mb-1">
                        <span class="font-monospace fw-bold" style="font-size:11px;color:#be185d;white-space:nowrap">{{ $dx->icd10_code }}</span>
                        <span style="font-size:12px">{{ $dx->icd10_description }}</span>
                        <x-badge-status :status="$dx->diagnosis_type" />
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

        </div>

        {{-- Prescription summary --}}
        @if($record->prescription && $record->prescription->items->count() > 0)
        <div class="p-3 rounded-3" style="background:#f5f3ff;border:1px solid #ddd6fe">
            <div class="fw-bold mb-2" style="font-size:11px;text-transform:uppercase;color:#6d28d9;letter-spacing:.05em">
                <i class="bi bi-capsule me-1"></i> Prescription
                <span class="font-monospace ms-1" style="font-size:10px">({{ $record->prescription->prescription_number }})</span>
                <x-badge-status :status="$record->prescription->status" />
            </div>
            <div class="d-flex flex-wrap gap-2">
                @foreach($record->prescription->items as $item)
                <span class="badge bg-white border text-dark" style="font-size:11px;font-weight:500">
                    {{ $item->medicine_name }} &mdash; {{ $item->dosage }}, {{ $item->frequency }}, qty {{ $item->quantity }}
                </span>
                @endforeach
            </div>
        </div>
        @endif

        @else
        <div class="text-muted text-center py-3" style="font-size:13px">
            <i class="bi bi-file-earmark-x me-1"></i> No medical record attached to this visit.
        </div>
        @endif

    </div>
</div>
@empty
<div class="empty-state">
    <i class="bi bi-clipboard2"></i>
    <h6>No visit history found</h6>
    <p class="small">This patient has not had any recorded visits yet.</p>
</div>
@endforelse

{{-- Pagination --}}
@if($visits->hasPages())
<div class="d-flex justify-content-center mt-3">
    {{ $visits->links('pagination::bootstrap-5') }}
</div>
@endif

@endsection
