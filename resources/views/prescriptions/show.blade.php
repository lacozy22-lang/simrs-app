@extends('layouts.app')
@section('title', 'Prescription ' . $prescription->prescription_number)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('records.show', $prescription->medicalRecord) }}">Medical Record</a></li>
    <li class="breadcrumb-item active">Prescription</li>
@endsection

@section('content')

<x-page-header :title="'Prescription: ' . $prescription->prescription_number" subtitle="Prescription detail and dispensing">
    <x-slot:actions>
        <a href="{{ route('records.show', $prescription->medicalRecord) }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back
        </a>
        @can('dispense', $prescription)
        @if($prescription->status->value === 'pending')
        <form action="{{ route('prescriptions.dispense', $prescription) }}" method="POST">
            @csrf @method('PATCH')
            <button type="submit" class="btn btn-success btn-sm"
                    onclick="return confirm('Mark this prescription as dispensed?')">
                <i class="bi bi-check2-circle me-1"></i> Mark as Dispensed
            </button>
        </form>
        @endif
        @endcan
    </x-slot:actions>
</x-page-header>

<div class="row g-4">

    {{-- Prescription header card --}}
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-4" style="border-radius:12px;overflow:hidden">
            <div style="background:linear-gradient(135deg,#6d28d9,#7c3aed);padding:24px;color:#fff">
                <div style="font-size:11px;letter-spacing:.1em;text-transform:uppercase;opacity:.8;margin-bottom:4px">
                    Prescription Number
                </div>
                <div class="fw-bold font-monospace" style="font-size:20px">
                    {{ $prescription->prescription_number }}
                </div>
                <div class="mt-3"><x-badge-status :status="$prescription->status" /></div>
            </div>
            <div class="card-body p-4">
                @php
                    $infoRows = [
                        ['icon'=>'bi-person-badge', 'label'=>'Prescribed by',  'value'=>$prescription->doctor->full_title],
                        ['icon'=>'bi-calendar',      'label'=>'Date',           'value'=>$prescription->created_at->format('d M Y, H:i')],
                        ['icon'=>'bi-person',        'label'=>'Patient',        'value'=>$prescription->medicalRecord->patient->name],
                        ['icon'=>'bi-credit-card',   'label'=>'MRN',            'value'=>$prescription->medicalRecord->patient->medical_record_number, 'mono'=>true],
                    ];
                @endphp
                @foreach($infoRows as $row)
                <div class="d-flex align-items-start gap-2 mb-2" style="font-size:13px">
                    <i class="bi {{ $row['icon'] }} text-muted mt-1" style="width:16px;font-size:12px"></i>
                    <div>
                        <span class="text-muted">{{ $row['label'] }}:</span>
                        <span class="{{ isset($row['mono']) ? 'font-monospace' : '' }} ms-1 fw-medium">{{ $row['value'] }}</span>
                    </div>
                </div>
                @endforeach

                @if($prescription->notes)
                <hr>
                <div style="font-size:12.5px">
                    <span class="text-muted">Notes:</span>
                    <p class="mb-0 mt-1">{{ $prescription->notes }}</p>
                </div>
                @endif
            </div>
        </div>

        {{-- Diagnoses reference --}}
        @if($prescription->medicalRecord->diagnoses->count() > 0)
        <div class="card border-0 bg-pink-subtle p-3" style="border-radius:10px;background:#fdf2f8;border:1px solid #f9a8d4">
            <h6 class="fw-bold mb-2" style="font-size:12px;color:#9d174d">
                <i class="bi bi-stethoscope me-1"></i> Diagnoses
            </h6>
            @foreach($prescription->medicalRecord->diagnoses as $dx)
            <div style="font-size:12px;color:#831843;margin-bottom:4px">
                <span class="font-monospace fw-bold">{{ $dx->icd10_code }}</span>
                — {{ $dx->icd10_description }}
            </div>
            @endforeach
        </div>
        @endif
    </div>

    {{-- Medicine items --}}
    <div class="col-lg-8">
        <div class="table-card">
            <div class="table-card-header">
                <h6>
                    <i class="bi bi-capsule me-2" style="color:#7c3aed"></i>
                    Medicine Items
                    <span class="badge ms-1" style="background:#7c3aed">{{ $prescription->items->count() }}</span>
                </h6>
            </div>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Medicine</th>
                            <th>Dosage</th>
                            <th>Frequency</th>
                            <th class="text-center">Quantity</th>
                            <th>Instructions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($prescription->items as $i => $item)
                        <tr>
                            <td class="text-muted">{{ $i + 1 }}</td>
                            <td class="fw-semibold">{{ $item->medicine_name }}</td>
                            <td>
                                <span class="badge bg-secondary-subtle text-secondary">{{ $item->dosage }}</span>
                            </td>
                            <td>
                                <span class="badge bg-primary-subtle text-primary">{{ $item->frequency }}</span>
                            </td>
                            <td class="text-center fw-bold">{{ $item->quantity }}</td>
                            <td class="text-muted" style="font-size:12.5px">{{ $item->instructions ?? '—' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Print prescription slip --}}
        <div class="mt-3 d-flex gap-2">
            <button onclick="window.print()" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-printer me-1"></i> Print Prescription
            </button>
            <a href="{{ route('records.show', $prescription->medicalRecord) }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-clipboard2-pulse me-1"></i> View Full Medical Record
            </a>
        </div>
    </div>

</div>
@endsection
