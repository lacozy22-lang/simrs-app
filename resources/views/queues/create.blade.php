@extends('layouts.app')
@section('title', 'Register Queue')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('queues.index') }}">Queue</a></li>
    <li class="breadcrumb-item active">Register</li>
@endsection

@section('content')

<x-page-header title="Register Queue" :subtitle="'Today — ' . now()->format('l, d F Y')">
    <x-slot:actions>
        <a href="{{ route('queues.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back
        </a>
    </x-slot:actions>
</x-page-header>

<form action="{{ route('queues.store') }}" method="POST" id="queueForm" data-loading>
@csrf

<div class="row g-4">

    {{-- Patient selection --}}
    <div class="col-lg-7">
        <div class="form-card">
            <p class="form-section-title"><i class="bi bi-person me-1"></i> Select Patient</p>

            @if($patient)
            {{-- Pre-selected from patients.show --}}
            <input type="hidden" name="patient_id" value="{{ $patient->id }}">
            <div class="p-3 rounded-3 border d-flex align-items-center gap-3">
                <div class="avatar-circle" style="width:48px;height:48px;font-size:18px">
                    {{ strtoupper(substr($patient->name, 0, 1)) }}
                </div>
                <div>
                    <div class="fw-bold">{{ $patient->name }}</div>
                    <div class="text-muted" style="font-size:13px">
                        <span class="font-monospace">{{ $patient->medical_record_number }}</span> &middot;
                        {{ $patient->age_string }} &middot; {{ $patient->gender->label() }}
                    </div>
                    @if($patient->allergies->count() > 0)
                    <div class="mt-1">
                        <span class="badge bg-warning-subtle text-warning" style="font-size:11px">
                            <i class="bi bi-exclamation-triangle me-1"></i>
                            Allergies: {{ $patient->allergies->pluck('allergen')->implode(', ') }}
                        </span>
                    </div>
                    @endif
                </div>
                <a href="{{ route('queues.create') }}" class="btn btn-sm btn-outline-secondary ms-auto">
                    Change
                </a>
            </div>
            @else
            {{-- Search patient --}}
            <div class="mb-3">
                <label class="form-label">Search Patient <span class="text-danger">*</span></label>
                <div class="search-input-wrapper">
                    <i class="bi bi-search"></i>
                    <input type="text" id="patientSearch"
                           class="form-control"
                           placeholder="Type name, NIK, or MRN…"
                           autocomplete="off">
                </div>
                <div id="patientResults" class="list-group mt-1" style="display:none;max-height:250px;overflow-y:auto;position:relative;z-index:100"></div>
            </div>

            <div id="selectedPatient" style="display:none">
                <input type="hidden" name="patient_id" id="patientIdInput">
                <div class="p-3 rounded-3 bg-success-subtle d-flex align-items-center gap-3">
                    <i class="bi bi-person-check-fill text-success fs-4"></i>
                    <div>
                        <div class="fw-bold" id="selectedPatientName">—</div>
                        <div class="text-muted" id="selectedPatientInfo" style="font-size:13px">—</div>
                        <div id="selectedPatientAllergy"></div>
                    </div>
                    <button type="button" id="clearPatient" class="btn btn-sm btn-outline-secondary ms-auto">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>
            </div>

            <x-form-error field="patient_id" />
            @endif
        </div>
    </div>

    {{-- Doctor / Schedule selection --}}
    <div class="col-lg-5">
        <div class="form-card">
            <p class="form-section-title"><i class="bi bi-calendar3 me-1"></i> Available Sessions Today</p>

            @error('doctor_schedule_id')
            <div class="alert alert-danger py-2 px-3 mb-3" style="font-size:13px">{{ $message }}</div>
            @enderror

            @if($todaySchedules->isEmpty())
            <div class="text-center py-4 text-muted">
                <i class="bi bi-calendar-x d-block fs-2 mb-2 opacity-50"></i>
                <p class="mb-0">No available sessions today.</p>
                <small>All schedules are either inactive or at full quota.</small>
            </div>
            @else
            <div class="d-flex flex-column gap-2">
                @foreach($todaySchedules as $schedule)
                <label class="d-flex align-items-start gap-3 p-3 rounded-3 schedule-option"
                       style="border:1.5px solid #e2e8f0;cursor:pointer;transition:.15s">
                    <input type="radio" name="doctor_schedule_id" value="{{ $schedule->id }}"
                           class="form-check-input mt-1 flex-shrink-0"
                           @checked(old('doctor_schedule_id') == $schedule->id) required>
                    <div class="flex-grow-1">
                        <div class="fw-semibold" style="font-size:13.5px">
                            {{ $schedule->doctor->full_title }}
                        </div>
                        <div style="font-size:12px;color:#64748b">
                            <i class="bi bi-building me-1"></i>{{ $schedule->doctor->polyclinic->name }}
                            &middot;
                            <i class="bi bi-clock me-1"></i>{{ $schedule->time_range }}
                        </div>
                        <div class="mt-1">
                            <span class="badge bg-success-subtle text-success" style="font-size:11px">
                                {{ $schedule->remainingQuota() }} slots remaining
                            </span>
                        </div>
                    </div>
                </label>
                @endforeach
            </div>
            @endif
        </div>
    </div>

</div>

<div class="d-flex gap-2 mt-4">
    <button type="submit" class="btn btn-success px-4" {{ $todaySchedules->isEmpty() ? 'disabled' : '' }}>
        <i class="bi bi-list-ol me-1"></i> Generate Queue Number
    </button>
    <a href="{{ route('queues.index') }}" class="btn btn-outline-secondary px-4">Cancel</a>
</div>

</form>
@endsection

@push('scripts')
<script>
// Patient live-search
let searchTimeout;
const searchInput    = document.getElementById('patientSearch');
const resultsBox     = document.getElementById('patientResults');
const selectedBox    = document.getElementById('selectedPatient');
const patientIdInput = document.getElementById('patientIdInput');

if (searchInput) {
    searchInput.addEventListener('input', function () {
        clearTimeout(searchTimeout);
        const q = this.value.trim();
        if (q.length < 2) { resultsBox.style.display = 'none'; return; }

        searchTimeout = setTimeout(async () => {
            try {
                const res  = await simrsFetch(`/api/patients/search?q=${encodeURIComponent(q)}`);
                const data = await res.json();
                renderResults(data.data ?? []);
            } catch (e) {
                console.error(e);
            }
        }, 300);
    });
}

function renderResults(patients) {
    resultsBox.innerHTML = '';
    if (!patients.length) {
        resultsBox.innerHTML = '<div class="list-group-item text-muted" style="font-size:13px">No patients found</div>';
        resultsBox.style.display = 'block';
        return;
    }
    patients.forEach(p => {
        const item = document.createElement('button');
        item.type = 'button';
        item.className = 'list-group-item list-group-item-action';
        item.style.fontSize = '13px';
        item.innerHTML = `<strong>${p.name}</strong> <span class="text-muted font-monospace ms-2" style="font-size:11px">${p.medical_record_number}</span>
            <br><small class="text-muted">${p.nik_masked} &middot; ${p.age} yrs &middot; ${p.gender}</small>`;
        item.addEventListener('click', () => selectPatient(p));
        resultsBox.appendChild(item);
    });
    resultsBox.style.display = 'block';
}

function selectPatient(p) {
    patientIdInput.value = p.id;
    document.getElementById('selectedPatientName').textContent = p.name;
    document.getElementById('selectedPatientInfo').textContent =
        `${p.medical_record_number} · ${p.age} yrs · ${p.gender}`;
    if (p.allergies && p.allergies.length > 0) {
        document.getElementById('selectedPatientAllergy').innerHTML =
            `<span class="badge bg-warning-subtle text-warning mt-1" style="font-size:11px">
             <i class="bi bi-exclamation-triangle me-1"></i>
             Allergies: ${p.allergies.map(a => a.allergen).join(', ')}</span>`;
    }
    searchInput.parentElement.parentElement.style.display = 'none';
    selectedBox.style.display = 'block';
    resultsBox.style.display = 'none';
}

document.getElementById('clearPatient')?.addEventListener('click', function () {
    patientIdInput.value = '';
    selectedBox.style.display = 'none';
    document.querySelector('.mb-3').style.display = 'block';
    searchInput.value = '';
    searchInput.focus();
});

document.addEventListener('click', function (e) {
    if (!resultsBox?.contains(e.target) && e.target !== searchInput) {
        if(resultsBox) resultsBox.style.display = 'none';
    }
});
</script>
@endpush
