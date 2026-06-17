<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    {{-- Auto-refresh every 15 seconds --}}
    <meta http-equiv="refresh" content="15">
    <title>Queue Monitor — {{ $selectedPolyclinic?->name ?? 'All' }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #0f172a;
            --card: #1e293b;
            --border: #334155;
            --text: #f1f5f9;
            --muted: #94a3b8;
            --primary: #3b82f6;
            --success: #22c55e;
            --warning: #f59e0b;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            background: var(--bg);
            color: var(--text);
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* Header */
        .monitor-header {
            background: linear-gradient(135deg, #1a2535, #243044);
            border-bottom: 1px solid var(--border);
            padding: 16px 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .monitor-header .logo { display: flex; align-items: center; gap: 12px; }
        .monitor-header .logo-icon {
            width: 40px; height: 40px; border-radius: 10px;
            background: var(--primary); display: flex; align-items: center;
            justify-content: center; font-size: 20px; color: #fff;
        }
        .monitor-header h1 { font-size: 20px; font-weight: 700; }
        .monitor-header .clock { font-size: 28px; font-weight: 800; font-variant-numeric: tabular-nums; letter-spacing: .04em; }

        /* Now Serving */
        .now-serving {
            margin: 24px 32px;
            background: linear-gradient(135deg, #1d4ed8, #2563eb);
            border-radius: 16px;
            padding: 28px 36px;
            display: flex;
            align-items: center;
            gap: 32px;
        }
        .now-serving .label {
            font-size: 12px; font-weight: 700; letter-spacing: .12em;
            text-transform: uppercase; color: rgba(255,255,255,.7); margin-bottom: 4px;
        }
        .now-serving .queue-num {
            font-size: 72px; font-weight: 800; line-height: 1;
            font-variant-numeric: tabular-nums; letter-spacing: .04em;
        }
        .now-serving .patient-name { font-size: 22px; font-weight: 600; margin-top: 4px; }
        .now-serving .divider { width: 2px; height: 100px; background: rgba(255,255,255,.2); flex-shrink: 0; }
        .now-serving .meta { font-size: 15px; color: rgba(255,255,255,.8); line-height: 2; }
        .no-serving {
            margin: 24px 32px;
            background: var(--card);
            border-radius: 16px;
            padding: 28px 36px;
            text-align: center;
            border: 1px solid var(--border);
        }
        .no-serving .icon { font-size: 48px; opacity: .3; }
        .no-serving p { font-size: 18px; color: var(--muted); margin-top: 8px; }

        /* Waiting list */
        .section-title {
            padding: 0 32px 12px;
            font-size: 12px; font-weight: 700;
            text-transform: uppercase; letter-spacing: .1em; color: var(--muted);
        }
        .queue-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 12px;
            padding: 0 32px 32px;
        }
        .queue-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 16px;
            text-align: center;
            transition: .2s;
        }
        .queue-card.called {
            border-color: var(--warning);
            background: rgba(245,158,11,.08);
            animation: pulse-border 1.5s ease-in-out infinite;
        }
        @keyframes pulse-border {
            0%, 100% { border-color: var(--warning); }
            50%       { border-color: transparent; }
        }
        .queue-card .num {
            font-size: 28px; font-weight: 800;
            font-variant-numeric: tabular-nums; color: var(--text);
        }
        .queue-card.called .num { color: var(--warning); }
        .queue-card .name { font-size: 12px; color: var(--muted); margin-top: 4px; }
        .queue-card .badge-row { margin-top: 8px; }

        /* Polyclinic tabs */
        .poly-tabs {
            padding: 0 32px 16px;
            display: flex; gap: 8px; flex-wrap: wrap;
        }
        .poly-tab {
            padding: 6px 16px; border-radius: 20px; font-size: 13px; font-weight: 600;
            border: 1px solid var(--border); color: var(--muted);
            text-decoration: none; transition: .15s;
        }
        .poly-tab:hover { border-color: var(--primary); color: var(--primary); }
        .poly-tab.active {
            background: var(--primary); border-color: var(--primary); color: #fff;
        }

        /* Footer */
        .monitor-footer {
            position: fixed; bottom: 0; left: 0; right: 0;
            background: var(--card); border-top: 1px solid var(--border);
            padding: 8px 32px;
            display: flex; justify-content: space-between; align-items: center;
            font-size: 12px; color: var(--muted);
        }
        .waiting-badge {
            background: var(--primary); color: #fff; border-radius: 20px;
            padding: 2px 12px; font-weight: 700;
        }
    </style>
</head>
<body>

{{-- Header --}}
<div class="monitor-header">
    <div class="logo">
        <div class="logo-icon"><i class="bi bi-hospital-fill"></i></div>
        <div>
            <h1>SIMRS Queue Monitor</h1>
            <div style="font-size:13px;color:rgba(255,255,255,.6)">
                {{ $selectedPolyclinic?->name ?? 'All Polyclinics' }}
                &middot; {{ now()->format('l, d F Y') }}
            </div>
        </div>
    </div>
    <div class="clock" id="liveClock">{{ now()->format('H:i:s') }}</div>
</div>

{{-- Polyclinic selector --}}
<div class="poly-tabs mt-4">
    <a href="{{ route('queues.monitor') }}"
       class="poly-tab {{ !request('polyclinic_id') ? 'active' : '' }}">All</a>
    @foreach($polyclinics as $poly)
    <a href="{{ route('queues.monitor', ['polyclinic_id' => $poly->id]) }}"
       class="poly-tab {{ request('polyclinic_id') == $poly->id ? 'active' : '' }}">
        {{ $poly->code }} — {{ $poly->name }}
    </a>
    @endforeach
</div>

{{-- Now Serving --}}
@if($nowServing)
<div class="now-serving">
    <div>
        <div class="label">
            <i class="bi bi-megaphone-fill me-1"></i>
            {{ $nowServing->status->value === 'serving' ? 'Now Serving' : 'Called' }}
        </div>
        <div class="queue-num">{{ $nowServing->queue_number }}</div>
        <div class="patient-name">{{ $nowServing->patient->name }}</div>
    </div>
    <div class="divider"></div>
    <div class="meta">
        <div><i class="bi bi-building me-2 opacity-50"></i>{{ $nowServing->polyclinic->name }}</div>
        <div><i class="bi bi-person-badge me-2 opacity-50"></i>{{ $nowServing->doctorSchedule->doctor->full_title }}</div>
        <div><i class="bi bi-clock me-2 opacity-50"></i>{{ $nowServing->called_at?->format('H:i') ?? now()->format('H:i') }}</div>
    </div>
</div>
@else
<div class="no-serving">
    <div class="icon"><i class="bi bi-hourglass-split"></i></div>
    <p>Waiting for patients to be called…</p>
</div>
@endif

{{-- Waiting list --}}
@php
    $waiting = $queues->whereIn('status', ['waiting', 'called'])
                      ->reject(fn($q) => $nowServing && $q->id === $nowServing->id);
@endphp

@if($waiting->count() > 0)
<div class="section-title">
    <i class="bi bi-hourglass-split me-2"></i>
    Waiting Queue — <span class="waiting-badge">{{ $waiting->count() }}</span>
</div>
<div class="queue-grid">
    @foreach($waiting as $q)
    <div class="queue-card {{ $q->status->value === 'called' ? 'called' : '' }}">
        <div class="num">{{ explode('-', $q->queue_number)[2] ?? $q->queue_number }}</div>
        <div class="name">{{ Str::limit($q->patient->name, 20) }}</div>
        <div class="badge-row">
            @if($q->status->value === 'called')
            <span style="background:#f59e0b;color:#fff;border-radius:6px;font-size:10px;padding:2px 8px;font-weight:700">CALLED</span>
            @else
            <span style="background:#334155;color:#94a3b8;border-radius:6px;font-size:10px;padding:2px 8px">WAITING</span>
            @endif
        </div>
    </div>
    @endforeach
</div>
@else
<div class="section-title" style="text-align:center;padding-top:20px">
    <i class="bi bi-check-circle-fill" style="color:#22c55e;margin-right:8px"></i>
    No more patients in queue
</div>
@endif

{{-- Footer --}}
<div class="monitor-footer">
    <span>Auto-refreshes every 15 seconds &middot; {{ now()->format('H:i:s') }}</span>
    <span>
        <i class="bi bi-people-fill me-1"></i>
        {{ $waitingCount }} waiting &middot;
        Total today: {{ $queues->count() }}
    </span>
</div>

<script>
// Live clock
(function tick() {
    const el = document.getElementById('liveClock');
    if (el) el.textContent = new Date().toLocaleTimeString('id-ID', { hour:'2-digit', minute:'2-digit', second:'2-digit', hour12: false });
    setTimeout(tick, 1000);
})();
</script>

</body>
</html>
