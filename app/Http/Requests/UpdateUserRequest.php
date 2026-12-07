<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Rules\ValidUtf8;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Same rules as StoreUserRequest, but fields may be omitted (PATCH)
 * and the user being edited may keep its own username and email.
 */
class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->route('user');

        return [
            'username' => [
                'sometimes', 'required', 'string', 'min:3', 'max:50', 'alpha_dash:ascii',
                Rule::unique('users', 'username')->ignore($user, 'user_id'),
            ],
            'email' => [
                'sometimes', 'required', 'string', new ValidUtf8, 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($user, 'user_id'),
            ],
            'password' => ['sometimes', 'required', 'string', 'confirmed', Password::defaults()],
            'role' => ['sometimes', 'required', Rule::enum(Role::class)],
        ];
    }
}
