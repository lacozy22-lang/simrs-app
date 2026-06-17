@extends('layouts.app')
@section('title', $doctor->full_title)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('doctors.index') }}">Doctors</a></li>
    <li class="breadcrumb-item active">{{ $doctor->name }}</li>
@endsection

@section('content')

<x-page-header :title="$doctor->full_title" subtitle="Doctor profile, schedule and today's activity">
    <x-slot:actions>
        <a href="{{ route('doctors.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back
        </a>
        @can('schedules.manage')
        <a href="{{ route('doctors.schedules.index', $doctor) }}" class="btn btn-outline-success btn-sm">
            <i class="bi bi-calendar3 me-1"></i> Schedule
        </a>
        @endcan
        @can('update', $doctor)
        <a href="{{ route('doctors.edit', $doctor) }}" class="btn btn-primary btn-sm">
            <i class="bi bi-pencil me-1"></i> Edit
        </a>
        @endcan
    </x-slot:actions>
</x-page-header>

<div class="row g-4">

    {{-- Profile --}}
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-4" style="border-radius:12px">
            <div class="card-body p-4 text-center">
                <div class="avatar-circle mx-auto mb-3" style="width:72px;height:72px;font-size:26px;background:#dbeafe;color:#1d4ed8">
                    {{ strtoupper(substr($doctor->name, 0, 1)) }}
                </div>
                <h5 class="fw-bold mb-0">{{ $doctor->full_title }}</h5>
                <p class="text-muted mb-2" style="font-size:13px">{{ $doctor->user->email }}</p>
                <div class="d-flex flex-wrap gap-1 justify-content-center">
                    <span class="badge bg-primary-subtle text-primary">{{ $doctor->polyclinic->name }}</span>
                    <span class="badge bg-info-subtle text-info">{{ $doctor->specialization->name }}</span>
                </div>
                @if(!$doctor->str_number)
                <div class="alert alert-warning py-1 px-3 mt-3 mb-0" style="font-size:12px">
                    <i class="bi bi-exclamation-triangle me-1"></i> STR number not yet registered
                </div>
                @endif
            </div>
        </div>

        {{-- Info --}}
        <div class="card border-0 shadow-sm" style="border-radius:12px">
            <div class="card-body p-4">
                @php
                    $info = [
                        ['icon'=>'bi-credit-card','label'=>'Employee No','value'=>$doctor->employee_number,'mono'=>true],
                        ['icon'=>'bi-award','label'=>'STR Number','value'=>$doctor->str_number ?? '—','mono'=>true],
                        ['icon'=>'bi-telephone','label'=>'Phone','value'=>$doctor->phone ?? '—'],
                        ['icon'=>'bi-building','label'=>'Polyclinic','value'=>$doctor->polyclinic->name],
                        ['icon'=>'bi-mortarboard','label'=>'Specialization','value'=>$doctor->specialization->name],
                    ];
                @endphp
                @foreach($info as $row)
                <div class="d-flex align-items-start gap-2 mb-2">
                    <i class="bi {{ $row['icon'] }} text-muted mt-1" style="font-size:13px;width:16px"></i>
                    <div style="font-size:13px">
                        <span class="text-muted">{{ $row['label'] }}:</span>
                        <span class="{{ isset($row['mono']) && $row['mono'] ? 'font-monospace' : '' }} ms-1">{{ $row['value'] }}</span>
                    </div>
                </div>
                @endforeach
                @if($doctor->bio)
                <hr>
                <p class="text-muted mb-0" style="font-size:13px">{{ $doctor->bio }}</p>
                @endif
            </div>
        </div>
    </div>

    {{-- Right column --}}
    <div class="col-lg-8">

        {{-- Today's stats --}}
        <div class="row g-3 mb-4">
            <div class="col-4">
                <div class="card border-0 shadow-sm text-center p-3" style="border-radius:10px">
                    <div class="display-6 fw-bold text-primary">{{ $todayStats['total'] }}</div>
                    <small class="text-muted">Visits Today</small>
                </div>
            </div>
            <div class="col-4">
                <div class="card border-0 shadow-sm text-center p-3" style="border-radius:10px">
                    <div class="display-6 fw-bold text-success">{{ $todayStats['completed'] }}</div>
                    <small class="text-muted">Completed</small>
                </div>
            </div>
            <div class="col-4">
                <div class="card border-0 shadow-sm text-center p-3" style="border-radius:10px">
                    <div class="display-6 fw-bold text-warning">{{ $todayStats['remaining'] }}</div>
                    <small class="text-muted">Quota Remaining</small>
                </div>
            </div>
        </div>

        {{-- Weekly schedule --}}
        <div class="table-card mb-4">
            <div class="table-card-header">
                <h6><i class="bi bi-calendar3 me-2 text-success"></i>Weekly Schedule</h6>
                @can('schedules.manage')
                <a href="{{ route('doctors.schedules.index', $doctor) }}" class="btn btn-sm btn-outline-success">
                    Manage <i class="bi bi-arrow-right ms-1"></i>
                </a>
                @endcan
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Day</th>
                            <th>Hours</th>
                            <th>Quota</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($doctor->schedules as $schedule)
                        <tr class="{{ $schedule->day_of_week == now()->dayOfWeek ? 'table-primary' : '' }}">
                            <td class="fw-medium">
                                {{ $schedule->day_name }}
                                @if($schedule->day_of_week == now()->dayOfWeek)
                                    <span class="badge bg-primary ms-1" style="font-size:10px">Today</span>
                                @endif
                            </td>
                            <td>{{ $schedule->time_range }}</td>
                            <td>{{ $schedule->quota }} patients</td>
                            <td>
                                @if($schedule->is_active)
                                    <span class="badge bg-success-subtle text-success">Active</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary">Inactive</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted py-3">
                                No schedules set. <a href="{{ route('doctors.schedules.index', $doctor) }}">Add schedule</a>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Recent visits --}}
        <div class="table-card">
            <div class="table-card-header">
                <h6><i class="bi bi-clipboard2-pulse me-2 text-primary"></i>Recent Patients (30 days)</h6>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Patient</th><th>Date</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse($recentVisits as $visit)
                        <tr>
                            <td>
                                <a href="{{ route('patients.show', $visit->patient) }}" class="text-dark fw-medium text-decoration-none">
                                    {{ $visit->patient->name }}
                                </a>
                                <small class="text-muted d-block">{{ $visit->patient->medical_record_number }}</small>
                            </td>
                            <td class="text-muted">{{ $visit->visit_date->format('d M Y') }}</td>
                            <td><x-badge-status :status="$visit->status" /></td>
                        </tr>
                        @empty
                        <tr><td colspan="3" class="text-center text-muted py-3">No recent visits</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>
@endsection
