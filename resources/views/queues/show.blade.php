@extends('layouts.app')
@section('title', 'Queue ' . $queue->queue_number)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('queues.index') }}">Queue</a></li>
    <li class="breadcrumb-item active">{{ $queue->queue_number }}</li>
@endsection

@section('content')

<x-page-header :title="'Queue: ' . $queue->queue_number" subtitle="Queue detail and patient information">
    <x-slot:actions>
        <a href="{{ route('queues.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back
        </a>
    </x-slot:actions>
</x-page-header>

<div class="row g-4">

    {{-- Queue ticket card --}}
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm text-center mb-4" style="border-radius:12px;overflow:hidden">
            <div style="background:linear-gradient(135deg,#1a2535,#243044);padding:28px 20px">
                <div class="text-white-50 mb-1" style="font-size:11px;letter-spacing:.1em;text-transform:uppercase">Queue Number</div>
                <div style="font-size:52px;font-weight:800;color:#fff;font-family:monospace;letter-spacing:.04em;line-height:1">
                    {{ $queue->queue_number }}
                </div>
                <div class="mt-2"><x-badge-status :status="$queue->status" /></div>
            </div>
            <div class="p-4">
                <div class="d-flex flex-column gap-2" style="font-size:13px">
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Date</span>
                        <strong>{{ $queue->queue_date->format('d M Y') }}</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Registered</span>
                        <strong>{{ $queue->created_at->format('H:i') }}</strong>
                    </div>
                    @if($queue->called_at)
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Called at</span>
                        <strong>{{ $queue->called_at->format('H:i') }}</strong>
                    </div>
                    @endif
                    @if($queue->served_at)
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Served at</span>
                        <strong>{{ $queue->served_at->format('H:i') }}</strong>
                    </div>
                    @endif
                    @if($queue->called_at && $queue->served_at)
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Wait time</span>
                        <strong>{{ $queue->called_at->diffInMinutes($queue->served_at) }} min</strong>
                    </div>
                    @endif
                    <hr class="my-1">
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Polyclinic</span>
                        <strong>{{ $queue->polyclinic->name }}</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Doctor</span>
                        <strong>{{ $queue->doctorSchedule->doctor->full_title }}</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Session</span>
                        <strong>{{ $queue->doctorSchedule->time_range }}</strong>
                    </div>
                </div>

                {{-- Action buttons --}}
                @can('manage', $queue)
                <div class="d-grid gap-2 mt-4">
                    @if($queue->status->value === 'waiting')
                    <form action="{{ route('queues.call', $queue) }}" method="POST">
                        @csrf @method('PATCH')
                        <button type="submit" class="btn btn-info w-100">
                            <i class="bi bi-megaphone me-1"></i> Call Patient
                        </button>
                    </form>
                    @endif
                    @if($queue->status->value === 'called')
                    <form action="{{ route('queues.serve', $queue) }}" method="POST">
                        @csrf @method('PATCH')
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-person-check me-1"></i> Start Serving
                        </button>
                    </form>
                    <form action="{{ route('queues.skip', $queue) }}" method="POST">
                        @csrf @method('PATCH')
                        <button type="submit" class="btn btn-warning w-100"
                                onclick="return confirm('Skip this patient?')">
                            <i class="bi bi-skip-forward me-1"></i> Skip
                        </button>
                    </form>
                    @endif
                </div>
                @endcan

                @can('cancel', $queue)
                @if(in_array($queue->status->value, ['waiting','called']))
                <form action="{{ route('queues.cancel', $queue) }}" method="POST" class="mt-2">
                    @csrf @method('PATCH')
                    <button type="submit" class="btn btn-outline-danger w-100 btn-sm"
                            onclick="return confirm('Cancel queue {{ $queue->queue_number }}?')">
                        <i class="bi bi-x-circle me-1"></i> Cancel Queue
                    </button>
                </form>
                @endif
                @endcan
            </div>
        </div>
    </div>

    {{-- Patient info + visit --}}
    <div class="col-lg-8">

        {{-- Patient card --}}
        <div class="card border-0 shadow-sm mb-4" style="border-radius:12px">
            <div class="card-body p-4">
                <h6 class="fw-bold mb-3">
                    <i class="bi bi-person-fill me-1 text-primary"></i> Patient Information
                </h6>
                <div class="d-flex align-items-start gap-3">
                    <div class="avatar-circle flex-shrink-0" style="width:52px;height:52px;font-size:20px">
                        {{ strtoupper(substr($queue->patient->name, 0, 1)) }}
                    </div>
                    <div class="row g-2 flex-grow-1">
                        <div class="col-md-6">
                            <div style="font-size:13px">
                                <div class="fw-bold fs-6 mb-1">{{ $queue->patient->name }}</div>
                                <div class="text-muted font-monospace" style="font-size:12px">
                                    {{ $queue->patient->medical_record_number }}
                                </div>
                                <div class="text-muted mt-1">
                                    {{ $queue->patient->age_string }} &middot;
                                    {{ $queue->patient->gender->label() }}
                                    @if($queue->patient->blood_type)
                                    &middot; <span class="badge bg-danger-subtle text-danger">{{ $queue->patient->blood_type }}</span>
                                    @endif
                                </div>
                                <div class="mt-1">
                                    <x-badge-status :status="$queue->patient->patient_type" />
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            @if($queue->patient->allergies->count() > 0)
                            <div class="p-2 rounded-3" style="background:#fef9c3;border:1px solid #fde047">
                                <div class="fw-bold mb-1" style="font-size:11px;color:#854d0e;text-transform:uppercase">
                                    <i class="bi bi-exclamation-triangle-fill me-1"></i> ALLERGIES
                                </div>
                                @foreach($queue->patient->allergies as $allergy)
                                <div style="font-size:12px">
                                    <strong>{{ $allergy->allergen }}</strong>
                                    <x-badge-status :status="$allergy->severity" />
                                    @if($allergy->reaction)
                                    <span class="text-muted"> — {{ $allergy->reaction }}</span>
                                    @endif
                                </div>
                                @endforeach
                            </div>
                            @else
                            <div class="text-muted" style="font-size:13px">
                                <i class="bi bi-check-circle text-success me-1"></i> No known allergies
                            </div>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="mt-3 pt-3 border-top">
                    <a href="{{ route('patients.show', $queue->patient) }}" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-person me-1"></i> View Full Patient Profile
                    </a>
                    <a href="{{ route('patients.history', $queue->patient) }}" class="btn btn-sm btn-outline-secondary ms-2">
                        <i class="bi bi-clock-history me-1"></i> Visit History
                    </a>
                </div>
            </div>
        </div>

        {{-- Visit / Medical record (if exists) --}}
        @if($queue->visit)
        <div class="card border-0 shadow-sm" style="border-radius:12px">
            <div class="card-body p-4">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h6 class="fw-bold mb-0">
                        <i class="bi bi-clipboard2-pulse-fill me-1 text-primary"></i> Visit Record
                    </h6>
                    <x-badge-status :status="$queue->visit->status" />
                </div>

                @if($queue->visit->medicalRecord)
                @php $record = $queue->visit->medicalRecord; @endphp
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="p-3 rounded-3" style="background:#f0f9ff;border:1px solid #bae6fd">
                            <div class="fw-bold mb-1" style="font-size:11px;color:#0369a1;text-transform:uppercase">Subjective</div>
                            <p class="mb-0" style="font-size:13px">{{ $record->subjective }}</p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 rounded-3" style="background:#f0fdf4;border:1px solid #bbf7d0">
                            <div class="fw-bold mb-1" style="font-size:11px;color:#166534;text-transform:uppercase">Plan</div>
                            <p class="mb-0" style="font-size:13px">{{ $record->plan }}</p>
                        </div>
                    </div>
                </div>
                <div class="mt-3">
                    <a href="{{ route('visits.show', $queue->visit) }}" class="btn btn-sm btn-primary">
                        <i class="bi bi-clipboard2 me-1"></i> View Full Medical Record
                    </a>
                </div>
                @else
                <div class="text-center text-muted py-3">
                    <i class="bi bi-clipboard2 d-block fs-3 mb-2 opacity-50"></i>
                    <p class="mb-2">Visit is in progress. No medical record written yet.</p>
                    @can('records.create')
                    <a href="{{ route('visits.records.create', $queue->visit) }}" class="btn btn-sm btn-success">
                        <i class="bi bi-plus-lg me-1"></i> Write Medical Record
                    </a>
                    @endcan
                </div>
                @endif
            </div>
        </div>
        @endif

    </div>
</div>
@endsection
