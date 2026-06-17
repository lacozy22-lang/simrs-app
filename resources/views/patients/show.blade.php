@extends('layouts.app')
@section('title', $patient->name)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('patients.index') }}">Patients</a></li>
    <li class="breadcrumb-item active">{{ $patient->name }}</li>
@endsection

@section('content')

<x-page-header :title="$patient->name" :subtitle="'MRN: ' . $patient->medical_record_number">
    <x-slot:actions>
        <a href="{{ route('patients.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back
        </a>
        @can('update', $patient)
        <a href="{{ route('patients.edit', $patient) }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-pencil me-1"></i> Edit
        </a>
        @endcan
        @can('queues.create')
        <a href="{{ route('queues.create', ['patient_id' => $patient->id]) }}" class="btn btn-success btn-sm">
            <i class="bi bi-list-ol me-1"></i> Register Queue
        </a>
        @endcan
    </x-slot:actions>
</x-page-header>

{{-- Active queue alert --}}
@if($activeQueue)
<div class="alert alert-info d-flex align-items-center gap-3 mb-4 border-0 shadow-sm">
    <i class="bi bi-clock-history fs-4"></i>
    <div>
        <strong>Active Queue Today:</strong>
        Queue <strong>{{ $activeQueue->queue_number }}</strong> at
        <strong>{{ $activeQueue->polyclinic->name }}</strong>
        — Status: <x-badge-status :status="$activeQueue->status" />
    </div>
</div>
@endif

<div class="row g-4">

    {{-- ── Left: Profile Card ──────────────────────────────────────────── --}}
    <div class="col-lg-4">

        <div class="card border-0 shadow-sm mb-4" style="border-radius:12px">
            <div class="card-body p-4">

                {{-- Avatar + Name --}}
                <div class="text-center mb-4">
                    <div class="mx-auto mb-3 d-flex align-items-center justify-content-center"
                         style="width:72px;height:72px;border-radius:50%;font-size:28px;font-weight:700;
                         background:{{ $patient->gender->value === 'male' ? '#dbeafe' : '#fce7f3' }};
                         color:{{ $patient->gender->value === 'male' ? '#1d4ed8' : '#be185d' }}">
                        {{ strtoupper(substr($patient->name, 0, 1)) }}
                    </div>
                    <h5 class="fw-bold mb-1">{{ $patient->name }}</h5>
                    <span class="font-monospace text-muted" style="font-size:12px">
                        {{ $patient->medical_record_number }}
                    </span>
                    <div class="mt-2">
                        <x-badge-status :status="$patient->patient_type" />
                        @if($patient->blood_type)
                            <span class="badge bg-danger-subtle text-danger ms-1">{{ $patient->blood_type }}</span>
                        @endif
                    </div>
                </div>

                {{-- Info rows --}}
                <div class="border-top pt-3">
                    @php
                        $rows = [
                            ['icon' => 'bi-person', 'label' => 'Gender', 'value' => $patient->gender->label()],
                            ['icon' => 'bi-cake', 'label' => 'Date of Birth', 'value' => $patient->date_of_birth->format('d M Y')],
                            ['icon' => 'bi-calendar-check', 'label' => 'Age', 'value' => $patient->age_string],
                            ['icon' => 'bi-credit-card', 'label' => 'NIK', 'value' => substr($patient->nik, 0, 6) . '****' . substr($patient->nik, -4), 'mono' => true],
                            ['icon' => 'bi-telephone', 'label' => 'Phone', 'value' => $patient->phone ?? '—'],
                            ['icon' => 'bi-geo-alt', 'label' => 'City', 'value' => collect([$patient->city, $patient->province])->filter()->implode(', ') ?: '—'],
                        ];
                    @endphp
                    @foreach($rows as $row)
                    <div class="d-flex align-items-start gap-2 mb-2">
                        <i class="bi {{ $row['icon'] }} text-muted mt-1" style="font-size:13px;width:16px"></i>
                        <div style="font-size:13px">
                            <span class="text-muted">{{ $row['label'] }}:</span>
                            <span class="{{ isset($row['mono']) ? 'font-monospace' : '' }} ms-1">{{ $row['value'] }}</span>
                        </div>
                    </div>
                    @endforeach

                    @if($patient->insurance_number)
                    <div class="d-flex align-items-start gap-2 mb-2">
                        <i class="bi bi-shield-check text-success mt-1" style="font-size:13px;width:16px"></i>
                        <div style="font-size:13px">
                            <span class="text-muted">Insurance No:</span>
                            <span class="font-monospace ms-1">{{ $patient->insurance_number }}</span>
                        </div>
                    </div>
                    @endif
                </div>

            </div>
        </div>

        {{-- Allergies Card --}}
        <div class="card border-0 shadow-sm" style="border-radius:12px">
            <div class="card-body p-4">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h6 class="fw-bold mb-0">
                        <i class="bi bi-exclamation-triangle-fill text-warning me-1"></i>
                        Known Allergies
                    </h6>
                    <span class="badge {{ $patient->allergies->count() > 0 ? 'bg-warning text-dark' : 'bg-secondary-subtle text-secondary' }}">
                        {{ $patient->allergies->count() }}
                    </span>
                </div>

                @forelse($patient->allergies as $allergy)
                <div class="d-flex align-items-start justify-content-between p-2 rounded mb-2"
                     style="background:#fefce8;border:1px solid #fde68a">
                    <div>
                        <div class="fw-semibold" style="font-size:13px">{{ $allergy->allergen }}</div>
                        @if($allergy->reaction)
                        <small class="text-muted">{{ $allergy->reaction }}</small>
                        @endif
                    </div>
                    <x-badge-status :status="$allergy->severity" />
                </div>
                @empty
                <p class="text-muted text-center mb-0" style="font-size:13px">
                    <i class="bi bi-check-circle text-success me-1"></i>No known allergies
                </p>
                @endforelse
            </div>
        </div>

    </div>

    {{-- ── Right: Visit History & Address ──────────────────────────────── --}}
    <div class="col-lg-8">

        {{-- Address --}}
        @if($patient->address)
        <div class="card border-0 shadow-sm mb-4" style="border-radius:12px">
            <div class="card-body p-3">
                <h6 class="fw-bold mb-2" style="font-size:13px">
                    <i class="bi bi-house-fill me-1 text-muted"></i> Address
                </h6>
                <p class="mb-0 text-muted" style="font-size:13px">{{ $patient->address }}</p>
            </div>
        </div>
        @endif

        {{-- Recent Visits --}}
        <div class="table-card">
            <div class="table-card-header">
                <h6>
                    <i class="bi bi-clipboard2-pulse-fill me-2 text-primary"></i>
                    Recent Visits
                </h6>
                <a href="{{ route('patients.history', $patient) }}" class="btn btn-sm btn-outline-primary">
                    Full History <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>

            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Doctor</th>
                            <th>Polyclinic</th>
                            <th>Diagnosis</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentVisits as $visit)
                        <tr>
                            <td>
                                <span class="fw-medium">{{ $visit->visit_date->format('d M Y') }}</span>
                            </td>
                            <td>
                                <span style="font-size:13px">{{ $visit->doctor->full_title }}</span>
                            </td>
                            <td>
                                <span class="badge bg-secondary-subtle text-secondary">
                                    {{ $visit->polyclinic->code }}
                                </span>
                            </td>
                            <td>
                                @if($visit->medicalRecord)
                                    @php $primary = $visit->medicalRecord->diagnoses->where('diagnosis_type.value', 'primary')->first() ?? $visit->medicalRecord->diagnoses->first(); @endphp
                                    @if($primary)
                                    <span class="font-monospace" style="font-size:11px">{{ $primary->icd10_code }}</span>
                                    <span class="text-muted ms-1" style="font-size:12px">{{ Str::limit($primary->icd10_description, 30) }}</span>
                                    @else
                                    <span class="text-muted small">No diagnosis</span>
                                    @endif
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                            <td><x-badge-status :status="$visit->status" /></td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">
                                <i class="bi bi-clipboard2 d-block fs-4 mb-1 opacity-50"></i>
                                No visit records found
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>

</div>
@endsection
