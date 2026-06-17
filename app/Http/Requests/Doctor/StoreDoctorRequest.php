<?php

namespace App\Http\Requests\Doctor;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Validates doctor profile creation.
 *
 * WHY user_id is validated against users who do NOT yet have a doctor profile:
 * The doctors table has a unique constraint on user_id (one user ↔ one doctor
 * profile). Catching this in validation gives a clean error message instead
 * of a cryptic DB integrity violation.
 *
 * WHY str_number is nullable here but important in production:
 * STR (Surat Tanda Registrasi) is a legal requirement. We allow nullable
 * so a doctor can be onboarded before their STR arrives, but the field is
 * prominently marked as important in the UI with a warning badge.
 */
class StoreDoctorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('doctors.create');
    }

    public function rules(): array
    {
        return [
            // Account linkage
            'user_id' => [
                'required',
                'integer',
                'exists:users,id',
                // Ensure this user doesn't already have a doctor profile
                Rule::unique('doctors', 'user_id'),
            ],

            // Clinical assignment
            'specialization_id' => ['required', 'integer', 'exists:specializations,id'],
            'polyclinic_id'     => ['required', 'integer', 'exists:polyclinics,id'],

            // Professional data
            'employee_number' => [
                'required',
                'string',
                'max:30',
                'unique:doctors,employee_number',
            ],
            'str_number' => ['nullable', 'string', 'max:50'],
            'phone'      => ['nullable', 'string', 'max:20', 'regex:/^[\d\s\+\-\(\)]+$/'],
            'bio'        => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.unique'              => 'This user account already has a doctor profile linked.',
            'employee_number.unique'      => 'This employee number is already assigned to another doctor.',
            'user_id.exists'              => 'The selected user account does not exist.',
            'specialization_id.exists'    => 'Please select a valid specialization.',
            'polyclinic_id.exists'        => 'Please select a valid polyclinic.',
        ];
    }
}