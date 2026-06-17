<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Validates medical record creation (SOAP note + vitals + diagnoses + prescription).
 *
 * WHY SOAP fields are required (not nullable):
 * In clinical practice every SOAP section must be filled before a
 * consultation is considered complete. Making them required enforces
 * completeness at the system level — a doctor cannot accidentally submit
 * a half-finished record.
 *
 * WHY vitals are nullable:
 * Not every consultation involves measuring vitals (e.g. phone follow-up,
 * minor prescription renewal). Making them nullable respects clinical
 * workflow without forcing dummy data entry.
 *
 * WHY diagnoses are an array:
 * One visit can have multiple ICD-10 codes (primary + secondary +
 * complications). The first entry is always treated as primary.
 *
 * WHY prescription_items is a nested array:
 * One prescription can have multiple medicine lines. We validate both
 * the prescription header and each item in one request for atomicity.
 */
class StoreMedicalRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('records.create');
    }

    public function rules(): array
    {
        return [
            // ── SOAP ──────────────────────────────────────────────────────────
            'subjective'  => ['required', 'string', 'max:2000'],
            'objective'   => ['required', 'string', 'max:2000'],
            'assessment'  => ['required', 'string', 'max:2000'],
            'plan'        => ['required', 'string', 'max:2000'],

            // ── Vitals (optional) ─────────────────────────────────────────────
            'systolic'    => ['nullable', 'numeric', 'min:50', 'max:300'],
            'diastolic'   => ['nullable', 'numeric', 'min:30', 'max:200'],
            'temperature' => ['nullable', 'numeric', 'min:30', 'max:45'],
            'weight'      => ['nullable', 'numeric', 'min:0.5', 'max:500'],
            'height'      => ['nullable', 'numeric', 'min:30', 'max:250'],

            // ── Diagnoses (at least one required) ─────────────────────────────
            'diagnoses'                     => ['required', 'array', 'min:1'],
            'diagnoses.*.icd10_code'        => ['required', 'string', 'max:10'],
            'diagnoses.*.icd10_description' => ['required', 'string', 'max:255'],
            'diagnoses.*.diagnosis_type'    => [
                'required',
                Rule::enum(\App\Enums\DiagnosisType::class),
            ],

            // ── Prescription (optional) ───────────────────────────────────────
            'has_prescription'                         => ['boolean'],
            'prescription_notes'                       => ['nullable', 'string', 'max:500'],
            'prescription_items'                       => ['nullable', 'array'],
            'prescription_items.*.medicine_name'       => ['required_with:prescription_items', 'string', 'max:200'],
            'prescription_items.*.dosage'              => ['required_with:prescription_items', 'string', 'max:50'],
            'prescription_items.*.frequency'           => ['required_with:prescription_items', 'string', 'max:50'],
            'prescription_items.*.quantity'            => ['required_with:prescription_items', 'integer', 'min:1', 'max:9999'],
            'prescription_items.*.instructions'        => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'subjective.required'                           => 'Please enter the patient\'s chief complaint (Subjective).',
            'objective.required'                            => 'Please enter the examination findings (Objective).',
            'assessment.required'                           => 'Please enter the clinical assessment.',
            'plan.required'                                 => 'Please enter the treatment plan.',
            'diagnoses.required'                            => 'At least one ICD-10 diagnosis is required.',
            'diagnoses.min'                                 => 'At least one ICD-10 diagnosis is required.',
            'diagnoses.*.icd10_code.required'               => 'ICD-10 code is required for each diagnosis.',
            'diagnoses.*.icd10_description.required'        => 'Diagnosis description is required.',
            'diagnoses.*.diagnosis_type.required'           => 'Diagnosis type (primary/secondary) is required.',
            'prescription_items.*.medicine_name.required_with' => 'Medicine name is required for each prescription item.',
            'prescription_items.*.dosage.required_with'     => 'Dosage is required for each medicine.',
            'prescription_items.*.frequency.required_with'  => 'Frequency is required for each medicine.',
            'prescription_items.*.quantity.required_with'   => 'Quantity is required for each medicine.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'has_prescription' => $this->boolean('has_prescription'),
        ]);
    }
}