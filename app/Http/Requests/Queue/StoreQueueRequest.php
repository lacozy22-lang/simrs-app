<?php

namespace App\Http\Requests\Queue;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Validates queue ticket creation (patient registration for a consultation).
 *
 * WHY validate doctor_schedule_id against day_of_week:
 * The selected schedule must be for TODAY's day of week. Without this,
 * a receptionist could accidentally register a patient for a Monday
 * schedule on a Friday — generating a queue number with no actual session.
 * We validate this at the application layer because the DB has no concept
 * of "today".
 */
class StoreQueueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('queues.create');
    }

    public function rules(): array
    {
        return [
            'patient_id' => [
                'required',
                'integer',
                'exists:patients,id',
            ],
            'doctor_schedule_id' => [
                'required',
                'integer',
                // Must be a schedule for today's day of week and be active
                Rule::exists('doctor_schedules', 'id')->where(function ($query) {
                    $query->where('day_of_week', now()->dayOfWeek)
                          ->where('is_active', true);
                }),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'patient_id.exists'              => 'The selected patient does not exist.',
            'doctor_schedule_id.exists'      => 'The selected schedule is not available today or is inactive.',
            'doctor_schedule_id.required'    => 'Please select a doctor and session.',
        ];
    }
}