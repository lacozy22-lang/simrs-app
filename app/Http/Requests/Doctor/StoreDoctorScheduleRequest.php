<?php

namespace App\Http\Requests\Doctor;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * WHY unique(['doctor_id', 'day_of_week']) is validated here not just in DB:
 * The migration has a unique index, but that throws a DB exception.
 * Validating here gives a readable error message: "This doctor already
 * has a schedule on Monday."
 *
 * WHY end_time must be after start_time:
 * Prevents a schedule like "18:00 – 08:00" which would make quota
 * calculations meaningless and confuse the queue generation UI.
 */
class StoreDoctorScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('schedules.manage');
    }

    public function rules(): array
    {
        $doctorId = $this->route('doctor')->id;

        return [
            'day_of_week' => [
                'required',
                'integer',
                'between:0,6',
                // Prevent duplicate schedule for same doctor+day
                Rule::unique('doctor_schedules')
                    ->where('doctor_id', $doctorId),
            ],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time'   => ['required', 'date_format:H:i', 'after:start_time'],
            'quota'      => ['required', 'integer', 'min:1', 'max:200'],
            'is_active'  => ['boolean'],
        ];
    }

    public function messages(): array
    {
        $days = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
        $dayName = isset($days[$this->day_of_week]) ? $days[$this->day_of_week] : 'that day';

        return [
            'day_of_week.unique'     => "This doctor already has a schedule on {$dayName}.",
            'end_time.after'         => 'End time must be after start time.',
            'quota.min'              => 'Quota must be at least 1 patient.',
            'quota.max'              => 'Quota cannot exceed 200 patients per session.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active', true),
        ]);
    }
}