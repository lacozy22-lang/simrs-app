@extends('layouts.app')
@section('title', 'Doctor Schedule')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('doctors.index') }}">Doctors</a></li>
    <li class="breadcrumb-item"><a href="{{ route('doctors.show', $doctor) }}">{{ $doctor->name }}</a></li>
    <li class="breadcrumb-item active">Schedule</li>
@endsection

@section('content')

<x-page-header :title="$doctor->full_title . ' — Schedule'" subtitle="Manage weekly recurring consultation slots">
    <x-slot:actions>
        <a href="{{ route('doctors.show', $doctor) }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back
        </a>
    </x-slot:actions>
</x-page-header>

@php
    $days = [0=>'Sunday',1=>'Monday',2=>'Tuesday',3=>'Wednesday',4=>'Thursday',5=>'Friday',6=>'Saturday'];
@endphp

<div class="row g-4">

    {{-- Weekly grid --}}
    <div class="col-lg-8">
        <div class="table-card">
            <div class="table-card-header">
                <h6><i class="bi bi-calendar-week me-2 text-success"></i>Weekly Schedule</h6>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Day</th>
                            <th>Hours</th>
                            <th>Quota</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($days as $dayNum => $dayName)
                        @php $schedule = $scheduleByDay->get($dayNum); $isToday = $dayNum === now()->dayOfWeek; @endphp
                        <tr class="{{ $isToday ? 'table-primary' : '' }}">
                            <td class="fw-medium">
                                {{ $dayName }}
                                @if($isToday)<span class="badge bg-primary ms-1" style="font-size:10px">Today</span>@endif
                            </td>
                            @if($schedule)
                            <td>{{ $schedule->time_range }}</td>
                            <td>
                                {{ $schedule->quota }}
                                @if($isToday)
                                    <small class="text-success">({{ $schedule->remainingQuota() }} left)</small>
                                @endif
                            </td>
                            <td>
                                @if($schedule->is_active)
                                    <span class="badge bg-success-subtle text-success">Active</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary">Inactive</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="d-flex gap-1 justify-content-end">
                                    {{-- Quick toggle active --}}
                                    <form action="{{ route('doctors.schedules.update', [$doctor, $schedule]) }}" method="POST">
                                        @csrf @method('PUT')
                                        <input type="hidden" name="start_time" value="{{ substr($schedule->start_time, 0, 5) }}">
                                        <input type="hidden" name="end_time" value="{{ substr($schedule->end_time, 0, 5) }}">
                                        <input type="hidden" name="quota" value="{{ $schedule->quota }}">
                                        <input type="hidden" name="is_active" value="{{ $schedule->is_active ? 0 : 1 }}">
                                        <button type="submit" class="btn btn-sm btn-icon {{ $schedule->is_active ? 'btn-outline-warning' : 'btn-outline-success' }}"
                                                data-bs-toggle="tooltip" title="{{ $schedule->is_active ? 'Deactivate' : 'Activate' }}">
                                            <i class="bi {{ $schedule->is_active ? 'bi-pause-fill' : 'bi-play-fill' }}"></i>
                                        </button>
                                    </form>
                                    {{-- Edit trigger --}}
                                    <button class="btn btn-sm btn-icon btn-outline-primary"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editModal{{ $schedule->id }}"
                                            title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    {{-- Delete --}}
                                    <form action="{{ route('doctors.schedules.destroy', [$doctor, $schedule]) }}" method="POST"
                                          onsubmit="return confirm('Delete schedule for {{ $dayName }}?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-icon btn-outline-danger"
                                                data-bs-toggle="tooltip" title="Delete">
                                            <i class="bi bi-trash3"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                            @else
                            <td class="text-muted" style="font-size:13px" colspan="3">No schedule</td>
                            <td class="text-end">
                                <button class="btn btn-sm btn-outline-success"
                                        data-bs-toggle="modal" data-bs-target="#addModal"
                                        data-day="{{ $dayNum }}" data-dayname="{{ $dayName }}">
                                    <i class="bi bi-plus-lg me-1"></i> Add
                                </button>
                            </td>
                            @endif
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Today info card --}}
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm" style="border-radius:12px">
            <div class="card-body p-4">
                <h6 class="fw-bold mb-3">
                    <i class="bi bi-calendar-day me-1 text-primary"></i>
                    Today — {{ now()->format('l, d M Y') }}
                </h6>
                @if($todaySchedule)
                    <div class="d-flex flex-column gap-2">
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Hours</span>
                            <strong>{{ $todaySchedule->time_range }}</strong>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Total Quota</span>
                            <strong>{{ $todaySchedule->quota }}</strong>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Remaining</span>
                            <strong class="text-success">{{ $todaySchedule->remainingQuota() }}</strong>
                        </div>
                    </div>
                    @php $pct = $todaySchedule->quota > 0 ? round((($todaySchedule->quota - $todaySchedule->remainingQuota()) / $todaySchedule->quota) * 100) : 0; @endphp
                    <div class="mt-3">
                        <div class="d-flex justify-content-between mb-1" style="font-size:12px">
                            <span class="text-muted">Queue filled</span>
                            <span>{{ $pct }}%</span>
                        </div>
                        <div class="progress" style="height:8px;border-radius:99px">
                            <div class="progress-bar {{ $pct >= 90 ? 'bg-danger' : ($pct >= 60 ? 'bg-warning' : 'bg-success') }}"
                                 style="width:{{ $pct }}%"></div>
                        </div>
                    </div>
                @else
                    <div class="text-center text-muted py-3">
                        <i class="bi bi-calendar-x d-block fs-3 mb-2 opacity-50"></i>
                        No schedule for today
                    </div>
                @endif
            </div>
        </div>
    </div>

</div>

{{-- Add Schedule Modal --}}
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('doctors.schedules.store', $doctor) }}" method="POST" data-loading>
                @csrf
                <div class="modal-header">
                    <h6 class="modal-title fw-bold">Add Schedule</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Day <span class="text-danger">*</span></label>
                            <select name="day_of_week" id="addDaySelect" class="form-select" required>
                                @foreach($days as $num => $name)
                                    @if(!$scheduleByDay->has($num))
                                    <option value="{{ $num }}">{{ $name }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Start Time <span class="text-danger">*</span></label>
                            <input type="time" name="start_time" class="form-control" value="08:00" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">End Time <span class="text-danger">*</span></label>
                            <input type="time" name="end_time" class="form-control" value="12:00" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Patient Quota <span class="text-danger">*</span></label>
                            <input type="number" name="quota" class="form-control" value="20" min="1" max="200" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-plus-lg me-1"></i> Add Schedule
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Edit modals for each existing schedule --}}
@foreach($scheduleByDay as $schedule)
<div class="modal fade" id="editModal{{ $schedule->id }}" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('doctors.schedules.update', [$doctor, $schedule]) }}" method="POST" data-loading>
                @csrf @method('PUT')
                <div class="modal-header">
                    <h6 class="modal-title fw-bold">Edit {{ $days[$schedule->day_of_week] }} Schedule</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label">Start Time</label>
                            <input type="time" name="start_time" class="form-control" value="{{ substr($schedule->start_time, 0, 5) }}" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">End Time</label>
                            <input type="time" name="end_time" class="form-control" value="{{ substr($schedule->end_time, 0, 5) }}" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Quota</label>
                            <input type="number" name="quota" class="form-control" value="{{ $schedule->quota }}" min="1" max="200" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Status</label>
                            <select name="is_active" class="form-select">
                                <option value="1" @selected($schedule->is_active)>Active</option>
                                <option value="0" @selected(!$schedule->is_active)>Inactive</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach

@endsection

@push('scripts')
<script>
// Pre-select day when clicking "Add" on a specific day row
document.querySelectorAll('[data-day]').forEach(function (btn) {
    btn.addEventListener('click', function () {
        const sel = document.getElementById('addDaySelect');
        if (sel) sel.value = this.dataset.day;
    });
});
</script>
@endpush
