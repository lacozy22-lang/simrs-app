<?php

namespace App\Http\Requests\Patient;

use App\Enums\Gender;
use App\Enums\PatientType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Validates patient registration form.
 *
 * WHY NIK is exactly 16 digits:
 * Indonesian NIK (Nomor Induk Kependudukan) is always exactly 16 numeric
 * digits by law. Enforcing this at validation prevents dirty data that
 * would cause issues with BPJS and insurance lookups later.
 *
 * WHY date_of_birth uses 'before:today':
 * A future birth date is always a data entry error. Catching it here
 * prevents absurd ages (negative years) appearing in records.
 *
 * WHY insurance_number is 'required_if' not always required:
 * Only BPJS and insurance patients have a policy number. Making it
 * conditionally required based on patient_type gives a clean UX — the
 * field appears/becomes required only when the type is selected.
 */
class StorePatientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('patients.create');
    }

    public function rules(): array
    {
        return [
            // ── Identity ──────────────────────────────────────────────────
            'nik'           => [
                'required',
                'string',
                'digits:16',
                'unique:patients,nik',
            ],
            'name'          => ['required', 'string', 'max:255', 'min:3'],
            'gender'        => ['required', Rule::enum(Gender::class)],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'blood_type'    => [
                'nullable',
                Rule::in(['A', 'B', 'AB', 'O', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']),
            ],

            // ── Contact ───────────────────────────────────────────────────
            'phone'         => [
                'nullable',
                'string',
                'max:20',
                'regex:/^[\d\s\+\-\(\)]+$/',
            ],
            'address'       => ['nullable', 'string', 'max:500'],
            'city'          => ['nullable', 'string', 'max:100'],
            'province'      => ['nullable', 'string', 'max:100'],

            // ── Insurance ─────────────────────────────────────────────────
            'patient_type'     => ['required', Rule::enum(PatientType::class)],
            'insurance_number' => [
                Rule::requiredIf(fn () => in_array(
                    $this->input('patient_type'),
                    [PatientType::Bpjs->value, PatientType::Insurance->value]
                )),
                'nullable',
                'string',
                'max:50',
            ],

            // ── Allergies (optional array) ────────────────────────────────
            'allergies'              => ['nullable', 'array', 'max:10'],
            'allergies.*.allergen'   => ['required_with:allergies', 'string', 'max:100'],
            'allergies.*.reaction'   => ['nullable', 'string', 'max:255'],
            'allergies.*.severity'   => [
                'required_with:allergies',
                Rule::enum(\App\Enums\AllergySeverity::class),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'nik.required'              => 'NIK (National ID Number) is required.',
            'nik.digits'                => 'NIK must be exactly 16 digits.',
            'nik.unique'                => 'This NIK is already registered in the system.',
            'name.min'                  => 'Patient name must be at least 3 characters.',
            'date_of_birth.before'      => 'Date of birth must be in the past.',
            'phone.regex'               => 'Phone number may only contain digits, spaces, +, -, and parentheses.',
            'insurance_number.required' => 'Insurance/BPJS number is required for this patient type.',
            'allergies.*.allergen.required_with' => 'Allergen name is required for each allergy entry.',
            'allergies.*.severity.required_with' => 'Severity is required for each allergy entry.',
        ];
    }

    /**
     * Prepare inputs before validation.
     * Normalize NIK: strip spaces so "3273 xxxx" passes digits check.
     */
    protected function prepareForValidation(): void
    {
        if ($this->filled('nik')) {
            $this->merge(['nik' => preg_replace('/\s+/', '', $this->nik)]);
        }
        if ($this->filled('phone')) {
            $this->merge(['phone' => trim($this->phone)]);
        }
    }
}