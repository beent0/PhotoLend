<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Rules\ValidUtf8;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * RF15. An administrador creates an account. Shared by the API and the web pages.
 * Who may create is checked by the Gate on the route (can: middleware).
 */
class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Emails are compared lowercased, so "Ana@x.pt" and "ana@x.pt" are the same account.
     */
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
        return [
            // Letters, digits, "-" and "_" only: no "@", so a username never looks like an email at login.
            'username' => ['required', 'string', 'min:3', 'max:50', 'alpha_dash:ascii', Rule::unique('users', 'username')],
            'email' => ['required', 'string', new ValidUtf8, 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            'role' => ['sometimes', Rule::enum(Role::class)],
        ];
    }
}
