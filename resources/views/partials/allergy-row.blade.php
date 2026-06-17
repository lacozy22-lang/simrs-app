{{--
  Reusable allergy form row.
  Used in: patients/create, patients/edit, and the JS template for dynamic add.
  Props: $index (int or '__INDEX__' for template), $allergy (array, optional)
--}}
<div class="allergy-row border rounded-3 p-3 mb-2 bg-warning-subtle" style="position:relative">
    <button type="button" class="remove-allergy-btn btn btn-sm btn-icon btn-outline-danger"
            style="position:absolute;top:10px;right:10px"
            data-bs-toggle="tooltip" title="Remove this allergy">
        <i class="bi bi-x-lg"></i>
    </button>

    <div class="row g-2">
        <div class="col-md-5">
            <label class="form-label mb-1" style="font-size:12px;font-weight:600">
                Allergen <span class="text-danger">*</span>
            </label>
            <input type="text"
                   name="allergies[{{ $index }}][allergen]"
                   class="form-control form-control-sm @error('allergies.' . $index . '.allergen') is-invalid @enderror"
                   placeholder="e.g. Penicillin, Shellfish, Latex"
                   value="{{ $allergy['allergen'] ?? '' }}" required>
            @error('allergies.' . $index . '.allergen')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-md-4">
            <label class="form-label mb-1" style="font-size:12px;font-weight:600">Reaction</label>
            <input type="text"
                   name="allergies[{{ $index }}][reaction]"
                   class="form-control form-control-sm"
                   placeholder="e.g. Rash, Swelling"
                   value="{{ $allergy['reaction'] ?? '' }}">
        </div>

        <div class="col-md-3">
            <label class="form-label mb-1" style="font-size:12px;font-weight:600">
                Severity <span class="text-danger">*</span>
            </label>
            <select name="allergies[{{ $index }}][severity]"
                    class="form-select form-select-sm @error('allergies.' . $index . '.severity') is-invalid @enderror"
                    required>
                @foreach(\App\Enums\AllergySeverity::cases() as $s)
                    <option value="{{ $s->value }}"
                        @selected(isset($allergy['severity']) && $allergy['severity'] === $s->value)>
                        {{ $s->label() }}
                    </option>
                @endforeach
            </select>
            @error('allergies.' . $index . '.severity')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>
</div>
