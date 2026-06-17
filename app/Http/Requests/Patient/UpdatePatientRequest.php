<?php

namespace App\Http\Requests\Patient;

use App\Enums\Gender;
use App\Enums\PatientType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * WHY NIK unique rule ignores the current patient:
 * Without ignore(), saving a patient without changing their NIK would
 * fail validation because the NIK already exists — for themselves.
 * Rule::unique()->ignore($id) skips the row being edited.
 *
 * WHY allergies use a different approach on update:
 * The update sends the full current allergy array. We delete all existing
 * allergies for this patient and re-insert from the submitted array.
 * This is simpler than diffing individual records and is correct because
 * allergies have no external FKs that would break on delete.
 */
class UpdatePatientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('patients.edit');
    }

    public function rules(): array
    {
        $patientId = $this->route('patient')->id;

        return [
            'nik'           => [
                'required',
                'string',
                'digits:16',
                Rule::unique('patients', 'nik')->ignore($patientId),
            ],
            'name'          => ['required', 'string', 'max:255', 'min:3'],
            'gender'        => ['required', Rule::enum(Gender::class)],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'blood_type'    => [
                'nullable',
                Rule::in(['A', 'B', 'AB', 'O', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']),
            ],
            'phone'    => ['nullable', 'string', 'max:20', 'regex:/^[\d\s\+\-\(\)]+$/'],
            'address'  => ['nullable', 'string', 'max:500'],
            'city'     => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],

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
            'nik.digits'                => 'NIK must be exactly 16 digits.',
            'nik.unique'                => 'This NIK is already registered to another patient.',
            'date_of_birth.before'      => 'Date of birth must be in the past.',
            'insurance_number.required' => 'Insurance/BPJS number is required for this patient type.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('nik')) {
            $this->merge(['nik' => preg_replace('/\s+/', '', $this->nik)]);
        }
    }
}