@extends('layouts.app')
@section('title', 'Doctor Report')

@section('breadcrumb')
    <li class="breadcrumb-item active">Doctor Report</li>
@endsection

@section('content')

<x-page-header title="Doctor Visits Report" :subtitle="'Period: ' . $from->format('d M Y') . ' – ' . $to->format('d M Y')">
    <x-slot:actions>
        <form method="GET" action="{{ route('reports.doctors') }}" class="d-flex gap-2 align-items-end">
            <div>
                <label class="form-label mb-1" style="font-size:12px">From</label>
                <input type="date" name="from" class="form-control form-control-sm" value="{{ $from->format('Y-m-d') }}" style="width:145px">
            </div>
            <div>
                <label class="form-label mb-1" style="font-size:12px">To</label>
                <input type="date" name="to" class="form-control form-control-sm" value="{{ $to->format('Y-m-d') }}" style="width:145px">
            </div>
            <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-search me-1"></i> Apply</button>
        </form>
    </x-slot:actions>
</x-page-header>

{{-- Trend chart --}}
<div class="card border-0 shadow-sm mb-4" style="border-radius:12px">
    <div class="card-body p-4">
        <h6 class="fw-bold mb-1">Daily Visit Trend</h6>
        <small class="text-muted">All doctors combined</small>
        <canvas id="trendChart" class="mt-3" height="70"></canvas>
    </div>
</div>

{{-- Doctor table --}}
<div class="table-card">
    <div class="table-card-header">
        <h6><i class="bi bi-person-badge-fill me-2 text-primary"></i>Performance by Doctor</h6>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Doctor</th>
                    <th>Polyclinic</th>
                    <th class="text-center">Total Visits</th>
                    <th class="text-center">Completed</th>
                    <th class="text-center">Cancelled</th>
                    <th>Completion Rate</th>
                </tr>
            </thead>
            <tbody>
                @forelse($doctorStats as $i => $row)
                @php $pct = $row->total_visits > 0 ? round(($row->completed / $row->total_visits) * 100) : 0; @endphp
                <tr>
                    <td class="text-muted">{{ $i + 1 }}</td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <div class="avatar-circle" style="width:28px;height:28px;font-size:11px">{{ strtoupper(substr($row->doctor->name, 0, 1)) }}</div>
                            <div>
                                <div class="fw-medium" style="font-size:13px">{{ $row->doctor->full_title }}</div>
                                <small class="text-muted">{{ $row->doctor->specialization->name }}</small>
                            </div>
                        </div>
                    </td>
                    <td><span class="badge bg-secondary-subtle text-secondary">{{ $row->doctor->polyclinic->code }}</span></td>
                    <td class="text-center fw-bold">{{ $row->total_visits }}</td>
                    <td class="text-center text-success">{{ $row->completed }}</td>
                    <td class="text-center text-danger">{{ $row->cancelled }}</td>
                    <td style="min-width:150px">
                        <div class="d-flex align-items-center gap-2">
                            <div class="progress flex-grow-1" style="height:6px;border-radius:99px">
                                <div class="progress-bar {{ $pct >= 80 ? 'bg-success' : ($pct >= 60 ? 'bg-warning' : 'bg-danger') }}" style="width:{{ $pct }}%"></div>
                            </div>
                            <span class="text-muted" style="font-size:12px;min-width:32px">{{ $pct }}%</span>
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center text-muted py-4">No visit data in this period</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection

@push('scripts')
<script>
@php
    $period = \Carbon\CarbonPeriod::create($from, $to);
    $trendLabels = []; $trendData = [];
    foreach ($period as $day) {
        $trendLabels[] = $day->format('d M');
        $trendData[]   = $dailyVisits[$day->format('Y-m-d')] ?? 0;
    }
@endphp
const trendCtx = document.getElementById('trendChart');
if (trendCtx) {
    new Chart(trendCtx, {
        type: 'line',
        data: {
            labels: @json($trendLabels),
            datasets: [{
                label: 'Visits', data: @json($trendData),
                borderColor: '#3b82f6', backgroundColor: 'rgba(59,130,246,0.08)',
                borderWidth: 2, fill: true, tension: 0.3, pointRadius: 2,
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { stepSize: 1, font: { size: 11 } }, grid: { color: '#f1f5f9' } },
                x: { ticks: { font: { size: 10 }, maxTicksLimit: 12 }, grid: { display: false } }
            }
        }
    });
}
</script>
@endpush
