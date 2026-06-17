<?php

namespace App\Http\Requests\User;

use App\Enums\UserStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Validates the user creation form.
 *
 * WHY Password::min(8)->mixedCase()->numbers()->symbols():
 * Hospital systems handle sensitive patient data. Weak passwords represent
 * a direct compliance risk (HIPAA, Indonesian UU Kesehatan). This rule
 * enforces a baseline that passes most security audits without being so
 * strict it causes helpdesk burden (we don't require uppercase separately
 * — mixedCase() covers both).
 *
 * WHY validate 'roles' as array and each element as exists:
 * The form sends roles as an array of IDs. Without this validation, a
 * crafted request could submit non-existent role IDs, causing a pivot
 * insert to fail at the database level with a cryptic FK error instead
 * of a clean validation message.
 */
class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('users.create');
    }

    public function rules(): array
    {
        return [
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => [
                'required',
                'confirmed',        // requires password_confirmation field
                Password::min(8)
                    ->mixedCase()
                    ->numbers()
                    ->symbols(),
            ],
            'status'  => ['required', Rule::enum(UserStatus::class)],
            'roles'   => ['nullable', 'array'],
            'roles.*' => ['integer', 'exists:roles,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique'            => 'This email address is already registered.',
            'password.confirmed'      => 'The password confirmation does not match.',
            'roles.*.exists'          => 'One or more selected roles are invalid.',
        ];
    }
}