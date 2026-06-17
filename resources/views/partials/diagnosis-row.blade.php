{{-- Diagnosis input row --}}
<div class="dx-row border rounded-3 p-2 mb-2 bg-light">
    <div class="row g-2 align-items-start">
        <div class="col-3">
            <input type="text" name="diagnoses[{{ $index }}][icd10_code]"
                   class="form-control form-control-sm font-monospace text-uppercase"
                   placeholder="J06.9"
                   value="{{ $dx['icd10_code'] ?? '' }}" required>
        </div>
        <div class="col-5">
            <input type="text" name="diagnoses[{{ $index }}][icd10_description]"
                   class="form-control form-control-sm"
                   placeholder="Diagnosis description"
                   value="{{ $dx['icd10_description'] ?? '' }}" required>
        </div>
        <div class="col-3">
            <select name="diagnoses[{{ $index }}][diagnosis_type]" class="form-select form-select-sm">
                @foreach(\App\Enums\DiagnosisType::cases() as $type)
                    <option value="{{ $type->value }}"
                        @selected(($dx['diagnosis_type'] ?? 'primary') === $type->value)>
                        {{ $type->label() }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-1 text-center">
            <button type="button" class="remove-row-btn btn btn-sm btn-icon btn-outline-danger">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
    </div>
</div>
