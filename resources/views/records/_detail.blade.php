{{--
  Reusable medical record detail partial.
  Used in: visits/show, records/show
  Props: $record (MedicalRecord with diagnoses and prescription loaded)
--}}

{{-- Vitals strip --}}
@if($record->systolic || $record->temperature || $record->weight || $record->height)
<div class="card border-0 shadow-sm mb-3" style="border-radius:12px">
    <div class="card-body p-3">
        <div class="row g-3 text-center">
            @if($record->blood_pressure)
            <div class="col">
                <div class="fw-bold text-danger" style="font-size:18px">{{ $record->blood_pressure }}</div>
                <small class="text-muted">Blood Pressure</small>
            </div>
            @endif
            @if($record->temperature)
            <div class="col">
                <div class="fw-bold text-warning" style="font-size:18px">{{ $record->temperature }}°C</div>
                <small class="text-muted">Temperature</small>
            </div>
            @endif
            @if($record->weight)
            <div class="col">
                <div class="fw-bold text-info" style="font-size:18px">{{ $record->weight }} kg</div>
                <small class="text-muted">Weight</small>
            </div>
            @endif
            @if($record->height)
            <div class="col">
                <div class="fw-bold text-info" style="font-size:18px">{{ $record->height }} cm</div>
                <small class="text-muted">Height</small>
            </div>
            @endif
            @if($record->bmi)
            <div class="col">
                <div class="fw-bold text-success" style="font-size:18px">{{ $record->bmi }}</div>
                <small class="text-muted">BMI</small>
            </div>
            @endif
        </div>
    </div>
</div>
@endif

{{-- SOAP --}}
<div class="row g-3 mb-3">
    @php
        $soapSections = [
            ['key'=>'subjective', 'label'=>'S — Subjective', 'subtitle'=>'Chief complaint (patient\'s words)', 'bg'=>'#f0f9ff', 'border'=>'#bae6fd', 'color'=>'#0369a1'],
            ['key'=>'objective',  'label'=>'O — Objective',  'subtitle'=>'Physical examination findings',     'bg'=>'#fff7ed', 'border'=>'#fed7aa', 'color'=>'#c2410c'],
            ['key'=>'assessment', 'label'=>'A — Assessment', 'subtitle'=>'Clinical interpretation',           'bg'=>'#fef9c3', 'border'=>'#fde047', 'color'=>'#854d0e'],
            ['key'=>'plan',       'label'=>'P — Plan',       'subtitle'=>'Treatment & follow-up',             'bg'=>'#f0fdf4', 'border'=>'#bbf7d0', 'color'=>'#166534'],
        ];
    @endphp
    @foreach($soapSections as $section)
    <div class="col-md-6">
        <div class="p-3 rounded-3 h-100" style="background:{{ $section['bg'] }};border:1px solid {{ $section['border'] }}">
            <div class="fw-bold mb-1" style="font-size:11px;text-transform:uppercase;color:{{ $section['color'] }};letter-spacing:.05em">
                {{ $section['label'] }}
            </div>
            <div class="text-muted mb-2" style="font-size:11px">{{ $section['subtitle'] }}</div>
            <p class="mb-0" style="font-size:13.5px;line-height:1.6">{{ $record->{$section['key']} }}</p>
        </div>
    </div>
    @endforeach
</div>

{{-- Diagnoses --}}
<div class="card border-0 shadow-sm mb-3" style="border-radius:12px">
    <div class="card-body p-4">
        <h6 class="fw-bold mb-3">
            <i class="bi bi-stethoscope me-1 text-danger"></i> ICD-10 Diagnoses
        </h6>
        @forelse($record->diagnoses as $dx)
        <div class="d-flex align-items-start gap-3 p-2 rounded-3 mb-2"
             style="background:{{ $dx->diagnosis_type->value === 'primary' ? '#fdf2f8' : '#f8fafc' }};border:1px solid {{ $dx->diagnosis_type->value === 'primary' ? '#f9a8d4' : '#e2e8f0' }}">
            <div class="font-monospace fw-bold text-danger" style="font-size:13px;min-width:60px">{{ $dx->icd10_code }}</div>
            <div class="flex-grow-1" style="font-size:13px">{{ $dx->icd10_description }}</div>
            <x-badge-status :status="$dx->diagnosis_type" />
        </div>
        @empty
        <p class="text-muted mb-0" style="font-size:13px">No diagnoses recorded.</p>
        @endforelse
    </div>
</div>

{{-- Prescription --}}
@if($record->prescription)
<div class="card border-0 shadow-sm" style="border-radius:12px">
    <div class="card-body p-4">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h6 class="fw-bold mb-0">
                <i class="bi bi-capsule me-1 text-purple" style="color:#7c3aed"></i>
                Prescription
                <span class="font-monospace text-muted ms-1" style="font-size:12px">
                    {{ $record->prescription->prescription_number }}
                </span>
            </h6>
            <x-badge-status :status="$record->prescription->status" />
        </div>

        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Medicine</th>
                        <th>Dosage</th>
                        <th>Frequency</th>
                        <th>Qty</th>
                        <th>Instructions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($record->prescription->items as $i => $item)
                    <tr>
                        <td class="text-muted">{{ $i + 1 }}</td>
                        <td class="fw-medium">{{ $item->medicine_name }}</td>
                        <td>{{ $item->dosage }}</td>
                        <td>{{ $item->frequency }}</td>
                        <td>{{ $item->quantity }}</td>
                        <td class="text-muted" style="font-size:12px">{{ $item->instructions ?? '—' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($record->prescription->notes)
        <div class="mt-2 p-2 rounded" style="background:#f8fafc;font-size:12.5px">
            <strong>Notes:</strong> {{ $record->prescription->notes }}
        </div>
        @endif
    </div>
</div>
@endif
