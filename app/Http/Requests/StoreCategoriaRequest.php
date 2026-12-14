<?php

namespace App\Http\Requests;

use App\Rules\ValidUtf8;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Shared by the API and the web pages, so both validate the same way.
 * Who may create is checked by the Gate on the route (can: middleware).
 */
class StoreCategoriaRequest extends FormRequest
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
            'category_name' => ['required', 'string', new ValidUtf8, 'max:100', Rule::unique('categorias', 'category_name')],
            'description' => ['nullable', 'string', new ValidUtf8, 'max:1000'],
        ];
    }
}
