<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\StoreUserRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Arr;

/**
 * RF01. Public sign-up on the web. Same username/email/password rules as the
 * administrador's StoreUserRequest, without the role field: whoever registers
 * is always a utilizador, so the role cannot even be sent.
 */
class RegisterUserRequest extends StoreUserRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return Arr::except(parent::rules(), 'role');
    }
}
