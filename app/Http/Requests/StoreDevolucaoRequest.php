<?php

namespace App\Http\Requests;

use App\Rules\ValidUtf8;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Only checks the format. The rules (valid final state, loan not returned yet)
 * are in Emprestimo::registerReturn(). Who may register a return is checked by the Gate on the route (can: middleware).
 */
class StoreDevolucaoRequest extends FormRequest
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
            'loan_id' => ['required', 'integer', Rule::exists('emprestimos', 'loan_id')],
            'final_state' => ['required', 'string'],
            'observations' => ['nullable', 'string', new ValidUtf8, 'max:1000'],
        ];
    }
}
