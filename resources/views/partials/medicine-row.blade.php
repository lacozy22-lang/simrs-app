{{-- Medicine prescription row --}}
<div class="med-row border rounded-3 p-2 mb-2 bg-light" style="position:relative">
    <button type="button" class="remove-row-btn btn btn-sm btn-icon btn-outline-danger"
            style="position:absolute;top:8px;right:8px">
        <i class="bi bi-x-lg"></i>
    </button>
    <div class="row g-2">
        <div class="col-12 col-md-5">
            <input type="text" name="prescription_items[{{ $index }}][medicine_name]"
                   class="form-control form-control-sm"
                   placeholder="Medicine name (e.g. Amoxicillin 500mg)"
                   value="{{ $med['medicine_name'] ?? '' }}" required>
        </div>
        <div class="col-6 col-md-2">
            <input type="text" name="prescription_items[{{ $index }}][dosage]"
                   class="form-control form-control-sm"
                   placeholder="500mg"
                   value="{{ $med['dosage'] ?? '' }}" required>
        </div>
        <div class="col-6 col-md-2">
            <input type="text" name="prescription_items[{{ $index }}][frequency]"
                   class="form-control form-control-sm"
                   placeholder="3x1"
                   value="{{ $med['frequency'] ?? '' }}" required>
        </div>
        <div class="col-6 col-md-1">
            <input type="number" name="prescription_items[{{ $index }}][quantity]"
                   class="form-control form-control-sm text-center"
                   placeholder="Qty" min="1"
                   value="{{ $med['quantity'] ?? '' }}" required>
        </div>
        <div class="col-12">
            <input type="text" name="prescription_items[{{ $index }}][instructions]"
                   class="form-control form-control-sm"
                   placeholder="Instructions (e.g. After meals, with water)"
                   value="{{ $med['instructions'] ?? '' }}">
        </div>
    </div>
</div>
