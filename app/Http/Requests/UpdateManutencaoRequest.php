<?php

namespace App\Http\Requests;

use App\Rules\ValidUtf8;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Only the motive and the end can change, and fields may be omitted (PATCH).
 * The rules (end after start and in the future, no approved reservation, not ended yet)
 * are in Manutencao::updateDetails().
 */
class UpdateManutencaoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'motive' => ['sometimes', 'required', 'string', new ValidUtf8, 'max:255'],
            'end_date' => ['sometimes', 'nullable', 'date'],
        ];
    }
}
