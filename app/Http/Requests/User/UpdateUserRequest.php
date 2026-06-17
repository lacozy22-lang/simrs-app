<?php

namespace App\Http\Requests\User;

use App\Enums\UserStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * WHY password is 'nullable' on update but 'required' on store:
 * Admins frequently update a user's role or status without changing the
 * password. Requiring a new password every time would force an admin to
 * know (or reset) the user's current password just to change their role —
 * a poor UX that increases the chance of accidental password resets.
 *
 * WHY 'ignore' the current user's ID on the unique email rule:
 * Without ignore(), saving a user without changing their email would fail
 * validation because their existing email is already in the database.
 * Rule::unique()->ignore($id) tells Laravel "unique, except for this row."
 */
class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('users.edit');
    }

    public function rules(): array
    {
        $userId = $this->route('user')->id;

        return [
            'name'   => ['required', 'string', 'max:255'],
            'email'  => [
                'required', 'string', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'password' => [
                'nullable',
                'confirmed',
                Password::min(8)->mixedCase()->numbers()->symbols(),
            ],
            'status'  => ['required', Rule::enum(UserStatus::class)],
            'roles'   => ['nullable', 'array'],
            'roles.*' => ['integer', 'exists:roles,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique'       => 'This email address is already used by another account.',
            'password.confirmed' => 'The password confirmation does not match.',
        ];
    }
}