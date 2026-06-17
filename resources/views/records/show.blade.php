@extends('layouts.app')
@section('title', 'Medical Record')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('patients.index') }}">Patients</a></li>
    <li class="breadcrumb-item"><a href="{{ route('patients.show', $record->patient) }}">{{ $record->patient->name }}</a></li>
    <li class="breadcrumb-item active">Medical Record</li>
@endsection

@section('content')

<x-page-header title="Medical Record" :subtitle="'Visit on ' . $record->visit->visit_date->format('d F Y')">
    <x-slot:actions>
        <a href="{{ route('patients.history', $record->patient) }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back
        </a>
        @can('update', $record)
        <a href="{{ route('records.edit', $record) }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-pencil me-1"></i> Edit Record
        </a>
        @endcan
    </x-slot:actions>
</x-page-header>

{{-- Header strip --}}
<div class="card border-0 shadow-sm mb-4" style="border-radius:12px">
    <div class="card-body p-3">
        <div class="row g-3 align-items-center">
            <div class="col-auto">
                <div class="avatar-circle" style="width:48px;height:48px;font-size:18px">
                    {{ strtoupper(substr($record->patient->name, 0, 1)) }}
                </div>
            </div>
            <div class="col">
                <div class="fw-bold">{{ $record->patient->name }}</div>
                <div class="text-muted" style="font-size:12.5px">
                    <span class="font-monospace">{{ $record->patient->medical_record_number }}</span> &middot;
                    {{ $record->patient->age_string }} &middot; {{ $record->patient->gender->label() }}
                </div>
            </div>
            <div class="col-auto text-end">
                <div class="fw-bold" style="font-size:13px">{{ $record->doctor->full_title }}</div>
                <div class="text-muted" style="font-size:12px">{{ $record->visit->polyclinic->name }}</div>
                <div class="text-muted" style="font-size:12px">{{ $record->created_at->format('d M Y, H:i') }}</div>
            </div>
        </div>
    </div>
</div>

@include('records._detail', ['record' => $record])

@endsection
