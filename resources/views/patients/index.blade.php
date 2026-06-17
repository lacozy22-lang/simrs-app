@extends('layouts.app')
@section('title', 'Patients')

@section('breadcrumb')
    <li class="breadcrumb-item active">Patients</li>
@endsection

@section('content')

<x-page-header title="Patient Registry" subtitle="Search, register, and manage patient records">
    <x-slot:actions>
        @can('patients.create')
        <a href="{{ route('patients.create') }}" class="btn btn-primary">
            <i class="bi bi-person-plus-fill me-1"></i> Register Patient
        </a>
        @endcan
    </x-slot:actions>
</x-page-header>

{{-- Filter Bar --}}
<form method="GET" action="{{ route('patients.index') }}">
<div class="filter-bar">
    <div class="search-input-wrapper flex-grow-1" style="min-width:220px;max-width:380px">
        <i class="bi bi-search"></i>
        <input type="text" name="search" class="form-control form-control-sm"
               placeholder="Search by name, NIK, MRN, or phone…"
               value="{{ request('search') }}" autofocus>
    </div>

    <select name="patient_type" class="form-select form-select-sm" style="width:160px">
        <option value="">All Types</option>
        @foreach(\App\Enums\PatientType::cases() as $type)
            <option value="{{ $type->value }}" @selected(request('patient_type') === $type->value)>
                {{ $type->label() }}
            </option>
        @endforeach
    </select>

    <select name="gender" class="form-select form-select-sm" style="width:130px">
        <option value="">All Genders</option>
        @foreach(\App\Enums\Gender::cases() as $g)
            <option value="{{ $g->value }}" @selected(request('gender') === $g->value)>
                {{ $g->label() }}
            </option>
        @endforeach
    </select>

    <button type="submit" class="btn btn-sm btn-primary">
        <i class="bi bi-funnel me-1"></i> Filter
    </button>

    @if(request()->hasAny(['search','patient_type','gender']))
    <a href="{{ route('patients.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-x-lg me-1"></i> Clear
    </a>
    @endif
</div>
</form>

{{-- Table --}}
<div class="table-card">
    <div class="table-card-header">
        <h6>
            <i class="bi bi-people-fill me-2 text-primary"></i>
            Patients
            <span class="badge bg-primary-subtle text-primary ms-1">{{ $patients->total() }}</span>
        </h6>
        <span class="text-muted small">
            @if(request()->hasAny(['search','patient_type','gender']))
                Filtered results
            @else
                All registered patients
            @endif
        </span>
    </div>

    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>MRN</th>
                    <th>Patient</th>
                    <th>NIK</th>
                    <th>Age / Gender</th>
                    <th>Type</th>
                    <th>Phone</th>
                    <th>Allergies</th>
                    <th>Registered</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($patients as $patient)
                <tr class="{{ $patient->trashed() ? 'table-secondary opacity-75' : '' }}">
                    <td>
                        <span class="font-monospace fw-bold text-primary" style="font-size:12px">
                            {{ $patient->medical_record_number }}
                        </span>
                    </td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <div class="avatar-circle" style="background:{{ $patient->gender->value === 'male' ? '#dbeafe' : '#fce7f3' }};color:{{ $patient->gender->value === 'male' ? '#1d4ed8' : '#be185d' }}">
                                <i class="bi {{ $patient->gender->value === 'male' ? 'bi-person-fill' : 'bi-person-fill' }}" style="font-size:14px"></i>
                            </div>
                            <div>
                                <a href="{{ route('patients.show', $patient) }}"
                                   class="fw-medium text-dark text-decoration-none hover-primary">
                                    {{ $patient->name }}
                                    @if($patient->trashed())
                                        <span class="badge bg-danger ms-1" style="font-size:10px">Deactivated</span>
                                    @endif
                                </a>
                                @if($patient->blood_type)
                                <small class="badge bg-danger-subtle text-danger ms-1">{{ $patient->blood_type }}</small>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="font-monospace text-muted" style="font-size:12px">
                            {{ substr($patient->nik, 0, 6) }}****{{ substr($patient->nik, -4) }}
                        </span>
                    </td>
                    <td>
                        <span class="fw-medium">{{ $patient->age }} yrs</span>
                        <small class="text-muted ms-1">/ {{ $patient->gender->label() }}</small>
                    </td>
                    <td><x-badge-status :status="$patient->patient_type" /></td>
                    <td class="text-muted">{{ $patient->phone ?? '—' }}</td>
                    <td>
                        @if($patient->allergies->count() > 0)
                            <span class="badge bg-warning-subtle text-warning"
                                  data-bs-toggle="tooltip"
                                  title="{{ $patient->allergies->pluck('allergen')->implode(', ') }}">
                                <i class="bi bi-exclamation-triangle me-1"></i>
                                {{ $patient->allergies->count() }}
                            </span>
                        @else
                            <span class="text-muted small">None</span>
                        @endif
                    </td>
                    <td class="text-muted small">{{ $patient->created_at->format('d M Y') }}</td>
                    <td>
                        <div class="d-flex gap-1 justify-content-end">
                            <a href="{{ route('patients.show', $patient) }}"
                               class="btn btn-sm btn-icon btn-outline-secondary"
                               data-bs-toggle="tooltip" title="View Detail">
                                <i class="bi bi-eye"></i>
                            </a>
                            @can('update', $patient)
                            @if(!$patient->trashed())
                            <a href="{{ route('patients.edit', $patient) }}"
                               class="btn btn-sm btn-icon btn-outline-primary"
                               data-bs-toggle="tooltip" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </a>
                            @endif
                            @endcan
                            @can('queues.create')
                            @if(!$patient->trashed())
                            <a href="{{ route('queues.create', ['patient_id' => $patient->id]) }}"
                               class="btn btn-sm btn-icon btn-outline-success"
                               data-bs-toggle="tooltip" title="Register Queue">
                                <i class="bi bi-list-ol"></i>
                            </a>
                            @endif
                            @endcan
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9">
                        <div class="empty-state">
                            <i class="bi bi-people"></i>
                            <h6>No patients found</h6>
                            <p class="small text-muted mb-3">
                                @if(request()->hasAny(['search','patient_type','gender']))
                                    Try adjusting your search or filter criteria.
                                @else
                                    No patients have been registered yet.
                                @endif
                            </p>
                            @can('patients.create')
                            <a href="{{ route('patients.create') }}" class="btn btn-sm btn-primary">
                                <i class="bi bi-person-plus me-1"></i> Register First Patient
                            </a>
                            @endcan
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($patients->hasPages())
    <div class="p-3 border-top d-flex align-items-center justify-content-between flex-wrap gap-2">
        <small class="text-muted">
            Showing {{ $patients->firstItem() }}–{{ $patients->lastItem() }} of {{ $patients->total() }} patients
        </small>
        {{ $patients->links('pagination::bootstrap-5') }}
    </div>
    @endif
</div>

@endsection
