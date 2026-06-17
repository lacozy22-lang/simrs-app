@extends('layouts.app')

@section('title', 'Dashboard')

@section('breadcrumb')
    <li class="breadcrumb-item active">Dashboard</li>
@endsection

@section('content')

{{-- ── Stat Cards Row ──────────────────────────────────────────────────────── --}}
<div class="row g-3 mb-4">

    <div class="col-6 col-xl-3">
        <x-stat-card
            title="Total Patients"
            :value="number_format($totalPatients)"
            icon="bi-people-fill"
            color="primary"
            :subtitle="'+' . $newPatientsThisMonth . ' this month'"
        />
    </div>

    <div class="col-6 col-xl-3">
        <x-stat-card
            title="Active Doctors"
            :value="number_format($totalDoctors)"
            icon="bi-person-badge-fill"
            color="success"
            subtitle="Currently on duty"
        />
    </div>

    <div class="col-6 col-xl-3">
        <x-stat-card
            title="Today's Visits"
            :value="number_format($todayVisits)"
            icon="bi-clipboard2-pulse-fill"
            color="info"
            subtitle="{{ now()->format('d M Y') }}"
        />
    </div>

    <div class="col-6 col-xl-3">
        <x-stat-card
            title="Active Queues"
            :value="number_format($activeQueues)"
            icon="bi-list-ol"
            color="warning"
            :subtitle="$todayQueues . ' total today'"
        />
    </div>

</div>

{{-- ── Charts Row ──────────────────────────────────────────────────────────── --}}
<div class="row g-3 mb-4">

    {{-- Weekly visits trend --}}
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm h-100" style="border-radius:12px">
            <div class="card-body p-4">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h6 class="fw-bold mb-0">Weekly Visit Trend</h6>
                        <small class="text-muted">Completed visits this week</small>
                    </div>
                    <span class="badge bg-primary-subtle text-primary">This Week</span>
                </div>
                <canvas id="weeklyChart" height="90"></canvas>
            </div>
        </div>
    </div>

    {{-- Queue status breakdown --}}
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100" style="border-radius:12px">
            <div class="card-body p-4">
                <div class="mb-3">
                    <h6 class="fw-bold mb-0">Today's Queue Status</h6>
                    <small class="text-muted">Breakdown by status</small>
                </div>
                <canvas id="queueChart" height="180"></canvas>
                {{-- Legend --}}
                <div class="mt-3">
                    @php
                        $statusColors = [
                            'waiting'   => ['bg' => '#fbbf24', 'label' => 'Waiting'],
                            'called'    => ['bg' => '#38bdf8', 'label' => 'Called'],
                            'serving'   => ['bg' => '#3b82f6', 'label' => 'Serving'],
                            'done'      => ['bg' => '#22c55e', 'label' => 'Done'],
                            'skipped'   => ['bg' => '#94a3b8', 'label' => 'Skipped'],
                            'cancelled' => ['bg' => '#f87171', 'label' => 'Cancelled'],
                        ];
                    @endphp
                    @foreach($queueStats as $status => $count)
                    <div class="d-flex align-items-center justify-content-between mb-1">
                        <div class="d-flex align-items-center gap-2">
                            <span class="rounded-circle d-inline-block"
                                  style="width:8px;height:8px;background:{{ $statusColors[$status]['bg'] ?? '#94a3b8' }}"></span>
                            <span class="text-muted" style="font-size:12px">{{ $statusColors[$status]['label'] ?? $status }}</span>
                        </div>
                        <span class="fw-semibold" style="font-size:12px">{{ $count }}</span>
                    </div>
                    @endforeach
                    @if(empty($queueStats))
                        <p class="text-muted text-center mb-0" style="font-size:12px">No queues today</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

</div>

{{-- ── Bottom Row ───────────────────────────────────────────────────────────── --}}
<div class="row g-3">

    {{-- Recent Queues --}}
    <div class="col-lg-8">
        <div class="table-card">
            <div class="table-card-header">
                <h6><i class="bi bi-clock-history me-2 text-primary"></i>Recent Queues Today</h6>
                <a href="{{ route('queues.index') }}" class="btn btn-sm btn-outline-primary">
                    View All
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Queue No.</th>
                            <th>Patient</th>
                            <th>Polyclinic</th>
                            <th>Status</th>
                            <th>Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentQueues as $queue)
                        <tr>
                            <td>
                                <span class="fw-bold text-primary" style="font-family:monospace">
                                    {{ $queue->queue_number }}
                                </span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="avatar-circle" style="width:28px;height:28px;font-size:11px">
                                        {{ strtoupper(substr($queue->patient->name, 0, 1)) }}
                                    </div>
                                    <span>{{ $queue->patient->name }}</span>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-secondary-subtle text-secondary">
                                    {{ $queue->polyclinic->code }}
                                </span>
                            </td>
                            <td><x-badge-status :status="$queue->status" /></td>
                            <td class="text-muted">{{ $queue->created_at->format('H:i') }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">
                                <i class="bi bi-inbox d-block fs-4 mb-1 opacity-50"></i>
                                No queue entries today
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Visits by Polyclinic --}}
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100" style="border-radius:12px">
            <div class="card-body p-4">
                <h6 class="fw-bold mb-3">
                    <i class="bi bi-building me-2 text-success"></i>Visits by Polyclinic
                </h6>
                @forelse($visitsByPolyclinic as $row)
                @php
                    $pct = $todayVisits > 0 ? round(($row->total / $todayVisits) * 100) : 0;
                @endphp
                <div class="mb-3">
                    <div class="d-flex justify-content-between mb-1">
                        <span style="font-size:13px">{{ $row->polyclinic->name ?? '—' }}</span>
                        <span class="fw-semibold" style="font-size:13px">{{ $row->total }}</span>
                    </div>
                    <div class="progress" style="height:6px;border-radius:99px">
                        <div class="progress-bar bg-success" style="width:{{ $pct }}%"></div>
                    </div>
                </div>
                @empty
                <div class="empty-state py-4">
                    <i class="bi bi-bar-chart"></i>
                    <p class="mb-0" style="font-size:13px">No visits recorded today</p>
                </div>
                @endforelse
            </div>
        </div>
    </div>

</div>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {

    // ── Weekly Visit Trend (Line Chart) ───────────────────────────────────────
    @php
        // Fill in 0s for days with no visits in the current week
        $weekDays = [];
        $weekData = [];
        for ($i = 0; $i < 7; $i++) {
            $d = now()->startOfWeek()->addDays($i);
            $weekDays[] = $d->format('D');
            $weekData[] = $weeklyVisits[$d->format('Y-m-d')] ?? 0;
        }
    @endphp

    const weeklyCtx = document.getElementById('weeklyChart');
    if (weeklyCtx) {
        new Chart(weeklyCtx, {
            type: 'bar',
            data: {
                labels: @json($weekDays),
                datasets: [{
                    label: 'Visits',
                    data: @json($weekData),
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
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1, font: { size: 11 } },
                        grid: { color: '#f1f5f9' }
                    },
                    x: {
                        ticks: { font: { size: 11 } },
                        grid: { display: false }
                    }
                }
            }
        });
    }

    // ── Queue Status Doughnut Chart ───────────────────────────────────────────
    const queueCtx = document.getElementById('queueChart');
    if (queueCtx) {
        const queueData   = @json(array_values($queueStats));
        const queueLabels = @json(array_keys($queueStats));
        const colorMap    = {
            waiting: '#fbbf24', called: '#38bdf8', serving: '#3b82f6',
            done: '#22c55e', skipped: '#94a3b8', cancelled: '#f87171'
        };
        const colors = queueLabels.map(l => colorMap[l] || '#94a3b8');

        new Chart(queueCtx, {
            type: 'doughnut',
            data: {
                labels: queueLabels.map(l => l.charAt(0).toUpperCase() + l.slice(1)),
                datasets: [{
                    data: queueData.length ? queueData : [1],
                    backgroundColor: queueData.length ? colors : ['#f1f5f9'],
                    borderWidth: 0,
                    hoverOffset: 4,
                }]
            },
            options: {
                responsive: true,
                cutout: '72%',
                plugins: { legend: { display: false } }
            }
        });
    }

});
</script>
@endpush
