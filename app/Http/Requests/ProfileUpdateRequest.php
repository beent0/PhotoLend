<?php

namespace App\Http\Requests;

use App\Rules\ValidUtf8;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A user edits their own username and email on the profile page.
 * Same rules as UpdateUserRequest (API), minus the role: nobody changes their own role.
 */
class ProfileUpdateRequest extends FormRequest
{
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
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // The primary key is user_id, so ignore() needs the column name.
        $userId = $this->user()->user_id;

        return [
            'username' => [
                'required', 'string', 'min:3', 'max:50', 'alpha_dash:ascii',
                Rule::unique('users', 'username')->ignore($userId, 'user_id'),
            ],
            'email' => [
                'required', 'string', new ValidUtf8, 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($userId, 'user_id'),
            ],
        ];
    }
}
