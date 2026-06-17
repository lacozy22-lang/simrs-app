@extends('layouts.app')
@section('title', 'Daily Report')

@section('breadcrumb')
    <li class="breadcrumb-item active">Daily Report</li>
@endsection

@section('content')

<x-page-header title="Daily Report" :subtitle="'Data for ' . $date->format('l, d F Y')">
    <x-slot:actions>
        <form method="GET" action="{{ route('reports.daily') }}" class="d-flex gap-2">
            <input type="date" name="date" class="form-control form-control-sm"
                   value="{{ $date->format('Y-m-d') }}" style="width:160px">
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="bi bi-search me-1"></i> View
            </button>
        </form>
    </x-slot:actions>
</x-page-header>

{{-- Summary strip --}}
@php
    $totalVisits     = $visitsByPolyclinic->flatten()->sum('total');
    $completedVisits = $visitsByPolyclinic->flatten()->where('status','completed')->sum('total');
    $cancelledVisits = $visitsByPolyclinic->flatten()->where('status','cancelled')->sum('total');
    $inProgressVisits= $visitsByPolyclinic->flatten()->where('status','in_progress')->sum('total');
@endphp
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <x-stat-card title="Total Visits" :value="$totalVisits" icon="bi-clipboard2-pulse" color="primary" />
    </div>
    <div class="col-6 col-md-3">
        <x-stat-card title="Completed" :value="$completedVisits" icon="bi-check-circle-fill" color="success" />
    </div>
    <div class="col-6 col-md-3">
        <x-stat-card title="In Progress" :value="$inProgressVisits" icon="bi-hourglass-split" color="warning" />
    </div>
    <div class="col-6 col-md-3">
        <x-stat-card title="Cancelled" :value="$cancelledVisits" icon="bi-x-circle-fill" color="danger" />
    </div>
</div>

<div class="row g-4">

    {{-- Hourly chart --}}
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm" style="border-radius:12px">
            <div class="card-body p-4">
                <h6 class="fw-bold mb-1">Hourly Visit Distribution</h6>
                <small class="text-muted">Number of visits registered per hour</small>
                <canvas id="hourlyChart" class="mt-3" height="80"></canvas>
            </div>
        </div>
    </div>

    {{-- Top diagnoses --}}
    <div class="col-lg-4">
        <div class="table-card h-100">
            <div class="table-card-header">
                <h6><i class="bi bi-stethoscope me-2 text-danger"></i>Top Diagnoses Today</h6>
            </div>
            @forelse($topDiagnoses as $i => $dx)
            <div class="p-3 {{ !$loop->last ? 'border-bottom' : '' }}">
                <div class="d-flex align-items-start justify-content-between gap-2">
                    <div>
                        <span class="font-monospace fw-bold text-danger" style="font-size:12px">{{ $dx->icd10_code }}</span>
                        <div class="text-muted" style="font-size:12px">{{ Str::limit($dx->icd10_description, 40) }}</div>
                    </div>
                    <span class="badge bg-danger-subtle text-danger flex-shrink-0">{{ $dx->total }}</span>
                </div>
            </div>
            @empty
            <div class="empty-state py-4">
                <i class="bi bi-clipboard2"></i>
                <p class="mb-0 small">No diagnoses recorded today</p>
            </div>
            @endforelse
        </div>
    </div>

    {{-- Visits by polyclinic --}}
    <div class="col-12">
        <div class="table-card">
            <div class="table-card-header">
                <h6><i class="bi bi-building me-2 text-primary"></i>Visits by Polyclinic</h6>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Polyclinic</th>
                            <th class="text-center">Total</th>
                            <th class="text-center">Completed</th>
                            <th class="text-center">In Progress</th>
                            <th class="text-center">Cancelled</th>
                            <th>Completion Rate</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($polyclinics as $poly)
                        @php
                            $rows      = $visitsByPolyclinic->get($poly->id, collect());
                            $total     = $rows->sum('total');
                            $completed = $rows->where('status','completed')->sum('total');
                            $inProg    = $rows->where('status','in_progress')->sum('total');
                            $cancelled = $rows->where('status','cancelled')->sum('total');
                            $pct       = $total > 0 ? round(($completed / $total) * 100) : 0;
                        @endphp
                        @if($total > 0)
                        <tr>
                            <td>
                                <span class="badge bg-secondary-subtle text-secondary me-1">{{ $poly->code }}</span>
                                {{ $poly->name }}
                            </td>
                            <td class="text-center fw-bold">{{ $total }}</td>
                            <td class="text-center text-success">{{ $completed }}</td>
                            <td class="text-center text-warning">{{ $inProg }}</td>
                            <td class="text-center text-danger">{{ $cancelled }}</td>
                            <td style="min-width:160px">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="progress flex-grow-1" style="height:6px;border-radius:99px">
                                        <div class="progress-bar bg-success" style="width:{{ $pct }}%"></div>
                                    </div>
                                    <span class="text-muted" style="font-size:12px;min-width:32px">{{ $pct }}%</span>
                                </div>
                            </td>
                        </tr>
                        @endif
                        @empty
                        <tr><td colspan="6" class="text-center text-muted py-3">No data</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
const hourlyCtx = document.getElementById('hourlyChart');
if (hourlyCtx) {
    @php
        $hours = range(7, 17);
        $data  = array_map(fn($h) => $hourlyVisits[$h] ?? 0, $hours);
        $labels = array_map(fn($h) => str_pad($h, 2,'0',STR_PAD_LEFT).':00', $hours);
    @endphp
    new Chart(hourlyCtx, {
        type: 'bar',
        data: {
            labels: @json($labels),
            datasets: [{
                label: 'Visits',
                data: @json($data),
                backgroundColor: 'rgba(59,130,246,0.15)',
                borderColor: '#3b82f6',
                borderWidth: 2,
                borderRadius: 6,
                borderSkipped: false,
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { stepSize: 1, font: { size: 11 } }, grid: { color: '#f1f5f9' } },
                x: { ticks: { font: { size: 11 } }, grid: { display: false } }
            }
        }
    });
}
</script>
@endpush
