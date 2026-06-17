<?php

namespace App\Http\Requests\Doctor;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateDoctorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('doctors.edit');
    }

    public function rules(): array
    {
        $doctorId = $this->route('doctor')->id;

        return [
            'specialization_id' => ['required', 'integer', 'exists:specializations,id'],
            'polyclinic_id'     => ['required', 'integer', 'exists:polyclinics,id'],
            'employee_number'   => [
                'required',
                'string',
                'max:30',
                Rule::unique('doctors', 'employee_number')->ignore($doctorId),
            ],
            'str_number' => ['nullable', 'string', 'max:50'],
            'phone'      => ['nullable', 'string', 'max:20', 'regex:/^[\d\s\+\-\(\)]+$/'],
            'bio'        => ['nullable', 'string', 'max:1000'],
        ];
    }
}