@extends('layouts.app')
@section('title', 'Diagnosis Report')

@section('breadcrumb')
    <li class="breadcrumb-item active">Diagnosis Report</li>
@endsection

@section('content')

<x-page-header title="Diagnosis Report (ICD-10)" :subtitle="'Period: ' . $from->format('d M Y') . ' – ' . $to->format('d M Y')">
    <x-slot:actions>
        <form method="GET" action="{{ route('reports.diagnoses') }}" class="d-flex gap-2 align-items-end">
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

<div class="row g-4">

    {{-- Top 20 table --}}
    <div class="col-lg-7">
        <div class="table-card">
            <div class="table-card-header">
                <h6><i class="bi bi-bar-chart-fill me-2 text-danger"></i>Top 20 Diagnoses</h6>
                <span class="badge bg-secondary-subtle text-secondary">Total: {{ $totalDiagnoses }}</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>ICD-10 Code</th>
                            <th>Description</th>
                            <th class="text-center">Count</th>
                            <th>Share</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($topDiagnoses as $i => $dx)
                        @php $pct = $totalDiagnoses > 0 ? round(($dx->total / $totalDiagnoses) * 100, 1) : 0; @endphp
                        <tr>
                            <td class="text-muted">{{ $i + 1 }}</td>
                            <td>
                                <span class="font-monospace fw-bold text-danger" style="font-size:13px">{{ $dx->icd10_code }}</span>
                            </td>
                            <td style="font-size:13px">{{ $dx->icd10_description }}</td>
                            <td class="text-center fw-bold">{{ $dx->total }}</td>
                            <td style="min-width:120px">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="progress flex-grow-1" style="height:5px;border-radius:99px">
                                        <div class="progress-bar bg-danger" style="width:{{ min($pct * 3, 100) }}%"></div>
                                    </div>
                                    <span class="text-muted" style="font-size:11px">{{ $pct }}%</span>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">No diagnosis data in this period</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Primary diagnoses only + chart --}}
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm mb-4" style="border-radius:12px">
            <div class="card-body p-4">
                <h6 class="fw-bold mb-1">Top 10 Primary Diagnoses</h6>
                <small class="text-muted mb-3 d-block">Primary diagnosis only (excluding secondary/complication)</small>
                <canvas id="dxChart" height="220"></canvas>
            </div>
        </div>

        {{-- Info card --}}
        <div class="card border-0 bg-info-subtle p-3" style="border-radius:10px">
            <h6 class="fw-bold mb-2" style="font-size:12px;color:#0c4a6e">
                <i class="bi bi-info-circle me-1"></i> About This Report
            </h6>
            <ul class="mb-0 ps-3" style="font-size:12px;color:#075985;line-height:1.9">
                <li>Counts all ICD-10 codes recorded in the period</li>
                <li>One visit can have multiple diagnoses</li>
                <li>"Primary Diagnoses" tab counts only the main diagnosis per visit</li>
                <li>Use for epidemiological review and resource planning</li>
            </ul>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
const dxCtx = document.getElementById('dxChart');
if (dxCtx) {
    new Chart(dxCtx, {
        type: 'bar',
        data: {
            labels: @json($primaryDiagnoses->pluck('icd10_code')->toArray()),
            datasets: [{
                label: 'Cases',
                data: @json($primaryDiagnoses->pluck('total')->toArray()),
                backgroundColor: [
                    'rgba(239,68,68,.7)','rgba(245,158,11,.7)','rgba(59,130,246,.7)',
                    'rgba(34,197,94,.7)','rgba(168,85,247,.7)','rgba(236,72,153,.7)',
                    'rgba(20,184,166,.7)','rgba(249,115,22,.7)','rgba(99,102,241,.7)',
                    'rgba(156,163,175,.7)',
                ],
                borderWidth: 0, borderRadius: 4, borderSkipped: false,
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                x: { beginAtZero: true, ticks: { font: { size: 10 } }, grid: { color: '#f1f5f9' } },
                y: { ticks: { font: { size: 11 }, color: '#ef4444', family:'monospace' }, grid: { display: false } }
            }
        }
    });
}
</script>
@endpush
