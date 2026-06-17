@extends('layouts.app')
@section('title', 'Queue Management')

@section('breadcrumb')
    <li class="breadcrumb-item active">Queue</li>
@endsection

@section('content')

<x-page-header title="Queue Management" subtitle="Monitor and manage today's patient queues">
    <x-slot:actions>
        <a href="{{ route('queues.monitor') }}" class="btn btn-outline-info btn-sm" target="_blank">
            <i class="bi bi-display me-1"></i> Monitor Screen
        </a>
        @can('queues.create')
        <a href="{{ route('queues.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i> Register Queue
        </a>
        @endcan
    </x-slot:actions>
</x-page-header>

{{-- Status summary strip --}}
<div class="row g-2 mb-3">
    @php
        $statusMeta = [
            'waiting'   => ['color'=>'warning', 'icon'=>'bi-hourglass-split',    'label'=>'Waiting'],
            'called'    => ['color'=>'info',    'icon'=>'bi-megaphone-fill',     'label'=>'Called'],
            'serving'   => ['color'=>'primary', 'icon'=>'bi-person-check-fill', 'label'=>'Serving'],
            'done'      => ['color'=>'success', 'icon'=>'bi-check-circle-fill', 'label'=>'Done'],
            'skipped'   => ['color'=>'secondary','icon'=>'bi-skip-forward-fill','label'=>'Skipped'],
            'cancelled' => ['color'=>'danger',  'icon'=>'bi-x-circle-fill',     'label'=>'Cancelled'],
        ];
    @endphp
    @foreach($statusMeta as $status => $meta)
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm text-center p-2" style="border-radius:10px">
            <i class="bi {{ $meta['icon'] }} text-{{ $meta['color'] }} mb-1" style="font-size:18px"></i>
            <div class="fw-bold">{{ $summary[$status] ?? 0 }}</div>
            <small class="text-muted">{{ $meta['label'] }}</small>
        </div>
    </div>
    @endforeach
</div>

{{-- Filter bar --}}
<form method="GET" action="{{ route('queues.index') }}">
<div class="filter-bar">
    <div>
        <label class="form-label mb-1" style="font-size:12px">Date</label>
        <input type="date" name="date" class="form-control form-control-sm"
               value="{{ request('date', today()->format('Y-m-d')) }}"
               style="width:150px">
    </div>
    <div>
        <label class="form-label mb-1" style="font-size:12px">Polyclinic</label>
        <select name="polyclinic_id" class="form-select form-select-sm" style="width:180px">
            <option value="">All Polyclinics</option>
            @foreach($polyclinics as $poly)
                <option value="{{ $poly->id }}" @selected(request('polyclinic_id') == $poly->id)>
                    {{ $poly->name }}
                </option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="form-label mb-1" style="font-size:12px">Status</label>
        <select name="status" class="form-select form-select-sm" style="width:140px">
            <option value="">All Statuses</option>
            @foreach(\App\Enums\QueueStatus::cases() as $s)
                <option value="{{ $s->value }}" @selected(request('status') === $s->value)>{{ $s->label() }}</option>
            @endforeach
        </select>
    </div>
    <div class="d-flex gap-2 align-self-end">
        <button type="submit" class="btn btn-sm btn-primary">
            <i class="bi bi-funnel me-1"></i> Filter
        </button>
        @if(request()->hasAny(['date','polyclinic_id','status']))
        <a href="{{ route('queues.index') }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-x-lg"></i>
        </a>
        @endif
    </div>
</div>
</form>

{{-- Queue Table --}}
<div class="table-card">
    <div class="table-card-header">
        <h6>
            <i class="bi bi-list-ol me-2 text-primary"></i>
            Queues — {{ \Carbon\Carbon::parse(request('date', today()))->format('d F Y') }}
            <span class="badge bg-primary-subtle text-primary ms-1">{{ $queues->total() }}</span>
        </h6>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Queue No.</th>
                    <th>Patient</th>
                    <th>Doctor</th>
                    <th>Polyclinic</th>
                    <th>Registered</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($queues as $queue)
                <tr>
                    <td>
                        <span class="fw-bold font-monospace text-primary" style="font-size:15px">
                            {{ $queue->queue_number }}
                        </span>
                    </td>
                    <td>
                        <a href="{{ route('patients.show', $queue->patient) }}"
                           class="fw-medium text-dark text-decoration-none">
                            {{ $queue->patient->name }}
                        </a>
                        <small class="text-muted d-block">{{ $queue->patient->medical_record_number }}</small>
                    </td>
                    <td>
                        <span style="font-size:13px">{{ $queue->doctorSchedule->doctor->full_title }}</span>
                        <small class="text-muted d-block">{{ $queue->doctorSchedule->time_range }}</small>
                    </td>
                    <td>
                        <span class="badge bg-secondary-subtle text-secondary">
                            {{ $queue->polyclinic->code }}
                        </span>
                    </td>
                    <td class="text-muted small">{{ $queue->created_at->format('H:i') }}</td>
                    <td><x-badge-status :status="$queue->status" /></td>
                    <td>
                        <div class="d-flex gap-1 justify-content-end flex-wrap">
                            <a href="{{ route('queues.show', $queue) }}"
                               class="btn btn-sm btn-icon btn-outline-secondary"
                               data-bs-toggle="tooltip" title="Detail">
                                <i class="bi bi-eye"></i>
                            </a>

                            @can('manage', $queue)
                            {{-- Call --}}
                            @if($queue->status->value === 'waiting')
                            <form action="{{ route('queues.call', $queue) }}" method="POST">
                                @csrf @method('PATCH')
                                <button type="submit" class="btn btn-sm btn-icon btn-outline-info"
                                        data-bs-toggle="tooltip" title="Call Patient">
                                    <i class="bi bi-megaphone"></i>
                                </button>
                            </form>
                            @endif

                            {{-- Serve --}}
                            @if($queue->status->value === 'called')
                            <form action="{{ route('queues.serve', $queue) }}" method="POST">
                                @csrf @method('PATCH')
                                <button type="submit" class="btn btn-sm btn-icon btn-outline-primary"
                                        data-bs-toggle="tooltip" title="Start Serving">
                                    <i class="bi bi-person-check"></i>
                                </button>
                            </form>
                            @endif

                            {{-- Skip --}}
                            @if($queue->status->value === 'called')
                            <form action="{{ route('queues.skip', $queue) }}" method="POST">
                                @csrf @method('PATCH')
                                <button type="submit" class="btn btn-sm btn-icon btn-outline-warning"
                                        data-bs-toggle="tooltip" title="Skip"
                                        onclick="return confirm('Skip queue {{ $queue->queue_number }}?')">
                                    <i class="bi bi-skip-forward"></i>
                                </button>
                            </form>
                            @endif
                            @endcan

                            {{-- Cancel --}}
                            @can('cancel', $queue)
                            @if(in_array($queue->status->value, ['waiting','called']))
                            <form action="{{ route('queues.cancel', $queue) }}" method="POST">
                                @csrf @method('PATCH')
                                <button type="submit" class="btn btn-sm btn-icon btn-outline-danger"
                                        data-bs-toggle="tooltip" title="Cancel"
                                        onclick="return confirm('Cancel queue {{ $queue->queue_number }}?')">
                                    <i class="bi bi-x-lg"></i>
                                </button>
                            </form>
                            @endif
                            @endcan
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7">
                        <div class="empty-state">
                            <i class="bi bi-list-ol"></i>
                            <h6>No queues found</h6>
                            <p class="small text-muted mb-3">No queue entries match your current filters.</p>
                            @can('queues.create')
                            <a href="{{ route('queues.create') }}" class="btn btn-sm btn-primary">
                                <i class="bi bi-plus-lg me-1"></i> Register First Queue
                            </a>
                            @endcan
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($queues->hasPages())
    <div class="p-3 border-top d-flex align-items-center justify-content-between flex-wrap gap-2">
        <small class="text-muted">Showing {{ $queues->firstItem() }}–{{ $queues->lastItem() }} of {{ $queues->total() }}</small>
        {{ $queues->links('pagination::bootstrap-5') }}
    </div>
    @endif
</div>

@endsection
