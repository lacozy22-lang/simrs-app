@extends('layouts.app')
@section('title', 'Visit — ' . $visit->patient->name)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('queues.index') }}">Queue</a></li>
    <li class="breadcrumb-item active">Visit</li>
@endsection

@section('content')

<x-page-header :title="'Visit: ' . $visit->patient->name" :subtitle="'Visit Date: ' . $visit->visit_date->format('l, d F Y')">
    <x-slot:actions>
        <a href="{{ route('queues.show', $visit->queue) }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Queue
        </a>
        @if(!$visit->medicalRecord)
        @can('records.create')
        <a href="{{ route('visits.records.create', $visit) }}" class="btn btn-success btn-sm">
            <i class="bi bi-plus-lg me-1"></i> Write Medical Record
        </a>
        @endcan
        @else
        <a href="{{ route('records.show', $visit->medicalRecord) }}" class="btn btn-primary btn-sm">
            <i class="bi bi-clipboard2-pulse me-1"></i> View Medical Record
        </a>
        @endif
    </x-slot:actions>
</x-page-header>

<div class="row g-4">

    {{-- Patient sidebar --}}
    <div class="col-lg-4">

        {{-- Patient card --}}
        <div class="card border-0 shadow-sm mb-3" style="border-radius:12px">
            <div class="card-body p-4">
                <h6 class="fw-bold mb-3"><i class="bi bi-person-fill me-1 text-primary"></i>Patient</h6>
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="avatar-circle" style="width:52px;height:52px;font-size:20px">
                        {{ strtoupper(substr($visit->patient->name, 0, 1)) }}
                    </div>
                    <div>
                        <div class="fw-bold">{{ $visit->patient->name }}</div>
                        <div class="text-muted font-monospace" style="font-size:12px">{{ $visit->patient->medical_record_number }}</div>
                        <div class="text-muted" style="font-size:12px">
                            {{ $visit->patient->age_string }} &middot; {{ $visit->patient->gender->label() }}
                        </div>
                        <x-badge-status :status="$visit->patient->patient_type" />
                    </div>
                </div>

                {{-- Allergies warning --}}
                @if($visit->patient->allergies->count() > 0)
                <div class="alert alert-warning py-2 px-3 mb-0" style="font-size:12.5px">
                    <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>ALLERGY ALERT</div>
                    @foreach($visit->patient->allergies as $allergy)
                    <div>
                        <strong>{{ $allergy->allergen }}</strong>
                        <x-badge-status :status="$allergy->severity" />
                        @if($allergy->reaction)
                        <span class="text-muted"> — {{ $allergy->reaction }}</span>
                        @endif
                    </div>
                    @endforeach
                </div>
                @endif
            </div>
        </div>

        {{-- Visit info --}}
        <div class="card border-0 shadow-sm mb-3" style="border-radius:12px">
            <div class="card-body p-4">
                <h6 class="fw-bold mb-3"><i class="bi bi-clipboard2 me-1 text-success"></i>Visit Info</h6>
                @php
                    $rows = [
                        ['label'=>'Status',      'value'=>null, 'enum'=>$visit->status],
                        ['label'=>'Doctor',      'value'=>$visit->doctor->full_title],
                        ['label'=>'Polyclinic',  'value'=>$visit->polyclinic->name],
                        ['label'=>'Queue No.',   'value'=>$visit->queue->queue_number ?? '—', 'mono'=>true],
                        ['label'=>'Service Fee', 'value'=>$visit->service_fee ? 'Rp ' . number_format($visit->service_fee, 0, ',', '.') : '—'],
                    ];
                @endphp
                @foreach($rows as $row)
                <div class="d-flex justify-content-between mb-2" style="font-size:13px">
                    <span class="text-muted">{{ $row['label'] }}</span>
                    @if(isset($row['enum']))
                        <x-badge-status :status="$row['enum']" />
                    @else
                        <strong class="{{ isset($row['mono']) ? 'font-monospace' : '' }}">{{ $row['value'] }}</strong>
                    @endif
                </div>
                @endforeach
            </div>
        </div>

        {{-- Previous visits --}}
        @if($previousVisits->count() > 0)
        <div class="card border-0 shadow-sm" style="border-radius:12px">
            <div class="card-body p-4">
                <h6 class="fw-bold mb-3"><i class="bi bi-clock-history me-1 text-warning"></i>Previous Visits</h6>
                @foreach($previousVisits as $prev)
                <div class="mb-3 pb-3 {{ !$loop->last ? 'border-bottom' : '' }}">
                    <div class="fw-medium" style="font-size:13px">{{ $prev->visit_date->format('d M Y') }}</div>
                    <div class="text-muted" style="font-size:12px">{{ $prev->doctor->full_title }}</div>
                    @if($prev->medicalRecord && $prev->medicalRecord->diagnoses->count() > 0)
                    <div class="mt-1">
                        @foreach($prev->medicalRecord->diagnoses->take(2) as $dx)
                        <span class="badge bg-secondary-subtle text-secondary font-monospace" style="font-size:10px">
                            {{ $dx->icd10_code }}
                        </span>
                        @endforeach
                    </div>
                    @endif
                </div>
                @endforeach
            </div>
        </div>
        @endif

    </div>

    {{-- Main: medical record or write prompt --}}
    <div class="col-lg-8">
        @if($visit->medicalRecord)
            @include('records._detail', ['record' => $visit->medicalRecord])
        @else
        <div class="card border-0 shadow-sm" style="border-radius:12px">
            <div class="card-body text-center py-5">
                <i class="bi bi-clipboard2-plus d-block" style="font-size:56px;color:#e2e8f0"></i>
                <h5 class="fw-bold mt-3 mb-2">No Medical Record Yet</h5>
                <p class="text-muted mb-4">
                    The consultation is in progress.<br>
                    Please write the medical record to complete this visit.
                </p>
                @can('records.create')
                <a href="{{ route('visits.records.create', $visit) }}" class="btn btn-success btn-lg px-5">
                    <i class="bi bi-clipboard2-plus me-2"></i> Write Medical Record
                </a>
                @endcan
            </div>
        </div>
        @endif
    </div>

</div>
@endsection
