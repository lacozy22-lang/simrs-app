@extends('layouts.app')
@section('title', 'Doctors')

@section('breadcrumb')
    <li class="breadcrumb-item active">Doctors</li>
@endsection

@section('content')

<x-page-header title="Doctor Management" subtitle="Manage doctor profiles, specializations, and schedules">
    <x-slot:actions>
        @can('doctors.create')
        <a href="{{ route('doctors.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i> Add Doctor
        </a>
        @endcan
    </x-slot:actions>
</x-page-header>

{{-- Filter Bar --}}
<form method="GET" action="{{ route('doctors.index') }}">
<div class="filter-bar">
    <div class="search-input-wrapper flex-grow-1" style="min-width:200px;max-width:340px">
        <i class="bi bi-search"></i>
        <input type="text" name="search" class="form-control form-control-sm"
               placeholder="Search by name, employee no…" value="{{ request('search') }}">
    </div>
    <select name="polyclinic_id" class="form-select form-select-sm" style="width:180px">
        <option value="">All Polyclinics</option>
        @foreach($polyclinics as $poly)
            <option value="{{ $poly->id }}" @selected(request('polyclinic_id') == $poly->id)>
                {{ $poly->name }}
            </option>
        @endforeach
    </select>
    <select name="specialization_id" class="form-select form-select-sm" style="width:160px">
        <option value="">All Specializations</option>
        @foreach($specializations as $spec)
            <option value="{{ $spec->id }}" @selected(request('specialization_id') == $spec->id)>
                {{ $spec->name }}
            </option>
        @endforeach
    </select>
    <button type="submit" class="btn btn-sm btn-primary">
        <i class="bi bi-funnel me-1"></i> Filter
    </button>
    @if(request()->hasAny(['search','polyclinic_id','specialization_id']))
    <a href="{{ route('doctors.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-x-lg me-1"></i> Clear
    </a>
    @endif
</div>
</form>

{{-- Doctor Cards Grid --}}
@if($doctors->count() > 0)
<div class="row g-3 mb-3">
    @foreach($doctors as $doctor)
    <div class="col-md-6 col-xl-4">
        <div class="card border-0 shadow-sm h-100 doctor-card" style="border-radius:12px;transition:.15s">
            <div class="card-body p-4">
                <div class="d-flex align-items-start gap-3">
                    {{-- Avatar --}}
                    <div class="avatar-circle flex-shrink-0"
                         style="width:52px;height:52px;font-size:20px;background:#dbeafe;color:#1d4ed8">
                        {{ strtoupper(substr($doctor->name, 0, 1)) }}
                    </div>
                    {{-- Info --}}
                    <div class="flex-grow-1 overflow-hidden">
                        <h6 class="fw-bold mb-0 text-truncate">{{ $doctor->full_title }}</h6>
                        <small class="text-muted">{{ $doctor->employee_number }}</small>
                        @if(!$doctor->str_number)
                        <span class="badge bg-warning-subtle text-warning ms-1" style="font-size:10px">
                            <i class="bi bi-exclamation-triangle me-1"></i>No STR
                        </span>
                        @endif
                    </div>
                </div>

                <div class="mt-3 d-flex flex-wrap gap-2">
                    <span class="badge bg-primary-subtle text-primary">
                        <i class="bi bi-building me-1"></i>{{ $doctor->polyclinic->name }}
                    </span>
                    <span class="badge bg-info-subtle text-info">
                        {{ $doctor->specialization->name }}
                    </span>
                </div>

                {{-- Today's schedule indicator --}}
                @php
                    $todaySchedule = $doctor->schedules->where('day_of_week', now()->dayOfWeek)->where('is_active', true)->first();
                @endphp
                @if($todaySchedule)
                <div class="mt-2 d-flex align-items-center gap-1" style="font-size:12px">
                    <span class="badge bg-success-subtle text-success">
                        <i class="bi bi-clock me-1"></i>Today: {{ $todaySchedule->time_range }}
                    </span>
                    <span class="text-muted">Quota: {{ $todaySchedule->remainingQuota() }} left</span>
                </div>
                @else
                <div class="mt-2" style="font-size:12px">
                    <span class="text-muted"><i class="bi bi-dash-circle me-1"></i>No schedule today</span>
                </div>
                @endif

                <div class="d-flex gap-1 mt-3 pt-3 border-top">
                    <a href="{{ route('doctors.show', $doctor) }}"
                       class="btn btn-sm btn-outline-secondary flex-grow-1">
                        <i class="bi bi-eye me-1"></i> View
                    </a>
                    @can('update', $doctor)
                    <a href="{{ route('doctors.edit', $doctor) }}"
                       class="btn btn-sm btn-outline-primary flex-grow-1">
                        <i class="bi bi-pencil me-1"></i> Edit
                    </a>
                    @endcan
                    @can('schedules.manage')
                    <a href="{{ route('doctors.schedules.index', $doctor) }}"
                       class="btn btn-sm btn-outline-success"
                       data-bs-toggle="tooltip" title="Manage Schedule">
                        <i class="bi bi-calendar3"></i>
                    </a>
                    @endcan
                </div>
            </div>
        </div>
    </div>
    @endforeach
</div>

{{-- Pagination --}}
@if($doctors->hasPages())
<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-2">
    <small class="text-muted">
        Showing {{ $doctors->firstItem() }}–{{ $doctors->lastItem() }} of {{ $doctors->total() }} doctors
    </small>
    {{ $doctors->links('pagination::bootstrap-5') }}
</div>
@endif

@else
<div class="empty-state">
    <i class="bi bi-person-badge"></i>
    <h6>No doctors found</h6>
    <p class="small text-muted mb-3">No doctor profiles match your criteria.</p>
    @can('doctors.create')
    <a href="{{ route('doctors.create') }}" class="btn btn-sm btn-primary">
        <i class="bi bi-plus-lg me-1"></i> Add First Doctor
    </a>
    @endcan
</div>
@endif

@endsection
