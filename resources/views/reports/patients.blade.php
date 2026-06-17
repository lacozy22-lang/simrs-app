@extends('layouts.app')
@section('title', 'Patient Report')

@section('breadcrumb')
    <li class="breadcrumb-item active">Patient Report</li>
@endsection

@section('content')

<x-page-header title="Patient Report" :subtitle="'Period: ' . $from->format('d M Y') . ' – ' . $to->format('d M Y')">
    <x-slot:actions>
        <form method="GET" action="{{ route('reports.patients') }}" class="d-flex gap-2 align-items-end">
            <div>
                <label class="form-label mb-1" style="font-size:12px">From</label>
                <input type="date" name="from" class="form-control form-control-sm" value="{{ $from->format('Y-m-d') }}" style="width:145px">
            </div>
            <div>
                <label class="form-label mb-1" style="font-size:12px">To</label>
                <input type="date" name="to" class="form-control form-control-sm" value="{{ $to->format('Y-m-d') }}" style="width:145px">
            </div>
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="bi bi-search me-1"></i> Apply
            </button>
        </form>
    </x-slot:actions>
</x-page-header>

{{-- Summary --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <x-stat-card title="Total Patients" :value="number_format($totalPatients)" icon="bi-people-fill" color="primary" />
    </div>
    <div class="col-6 col-md-3">
        <x-stat-card title="New This Period" :value="number_format($newThisPeriod)" icon="bi-person-plus-fill" color="success" />
    </div>
    <div class="col-6 col-md-3">
        <x-stat-card title="BPJS Patients" :value="number_format($byType['bpjs'] ?? 0)" icon="bi-shield-check" color="info" />
    </div>
    <div class="col-6 col-md-3">
        <x-stat-card title="General Patients" :value="number_format($byType['general'] ?? 0)" icon="bi-person" color="warning" />
    </div>
</div>

<div class="row g-4">

    {{-- Registration trend --}}
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm" style="border-radius:12px">
            <div class="card-body p-4">
                <h6 class="fw-bold mb-1">New Patient Registrations</h6>
                <small class="text-muted">Daily registrations in selected period</small>
                <canvas id="regChart" class="mt-3" height="90"></canvas>
            </div>
        </div>
    </div>

    {{-- Demographics --}}
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-3" style="border-radius:12px">
            <div class="card-body p-4">
                <h6 class="fw-bold mb-3">Gender Distribution</h6>
                <canvas id="genderChart" height="160"></canvas>
                <div class="mt-3 d-flex justify-content-center gap-3" style="font-size:12px">
                    <span><span class="d-inline-block rounded-circle me-1" style="width:10px;height:10px;background:#3b82f6"></span>Male: {{ $byGender['male'] ?? 0 }}</span>
                    <span><span class="d-inline-block rounded-circle me-1" style="width:10px;height:10px;background:#ec4899"></span>Female: {{ $byGender['female'] ?? 0 }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Patient type breakdown --}}
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm" style="border-radius:12px">
            <div class="card-body p-4">
                <h6 class="fw-bold mb-3">Patient Type</h6>
                @foreach(\App\Enums\PatientType::cases() as $type)
                @php $count = $byType[$type->value] ?? 0; $pct = $totalPatients > 0 ? round(($count/$totalPatients)*100,1) : 0; @endphp
                <div class="mb-3">
                    <div class="d-flex justify-content-between mb-1">
                        <span style="font-size:13px"><x-badge-status :status="$type" /></span>
                        <span class="fw-bold" style="font-size:13px">{{ number_format($count) }} <span class="text-muted fw-normal">({{ $pct }}%)</span></span>
                    </div>
                    <div class="progress" style="height:6px;border-radius:99px">
                        <div class="progress-bar" style="width:{{ $pct }}%;background:{{ $type->value === 'bpjs' ? '#22c55e' : ($type->value === 'insurance' ? '#38bdf8' : '#94a3b8') }}"></div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Age distribution --}}
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm" style="border-radius:12px">
            <div class="card-body p-4">
                <h6 class="fw-bold mb-1">Age Distribution</h6>
                <small class="text-muted">All registered patients by age group</small>
                <canvas id="ageChart" class="mt-3" height="90"></canvas>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
@php
    // Registration trend
    $period = \Carbon\CarbonPeriod::create($from, $to);
    $regLabels = []; $regData = [];
    foreach ($period as $day) {
        $regLabels[] = $day->format('d M');
        $regData[]   = $registrationsPerDay[$day->format('Y-m-d')] ?? 0;
    }
@endphp

// Registration trend chart
const regCtx = document.getElementById('regChart');
if (regCtx) {
    new Chart(regCtx, {
        type: 'line',
        data: {
            labels: @json($regLabels),
            datasets: [{
                label: 'New Patients',
                data: @json($regData),
                borderColor: '#22c55e', backgroundColor: 'rgba(34,197,94,0.1)',
                borderWidth: 2, pointRadius: 3, fill: true, tension: 0.3,
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { stepSize: 1, font: { size: 11 } }, grid: { color: '#f1f5f9' } },
                x: { ticks: { font: { size: 10 }, maxTicksLimit: 10 }, grid: { display: false } }
            }
        }
    });
}

// Gender doughnut
const genderCtx = document.getElementById('genderChart');
if (genderCtx) {
    new Chart(genderCtx, {
        type: 'doughnut',
        data: {
            labels: ['Male','Female'],
            datasets: [{ data: [{{ $byGender['male'] ?? 0 }}, {{ $byGender['female'] ?? 0 }}],
                backgroundColor: ['#3b82f6','#ec4899'], borderWidth: 0 }]
        },
        options: { cutout: '70%', plugins: { legend: { display: false } } }
    });
}

// Age bar chart
const ageCtx = document.getElementById('ageChart');
if (ageCtx) {
    new Chart(ageCtx, {
        type: 'bar',
        data: {
            labels: @json(array_keys($ageDistribution)),
            datasets: [{
                label: 'Patients',
                data: @json(array_values($ageDistribution)),
                backgroundColor: 'rgba(99,102,241,0.2)',
                borderColor: '#6366f1', borderWidth: 2, borderRadius: 6, borderSkipped: false,
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { font: { size: 11 } }, grid: { color: '#f1f5f9' } },
                x: { ticks: { font: { size: 11 } }, grid: { display: false } }
            }
        }
    });
}
</script>
@endpush
