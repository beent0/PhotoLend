<?php

namespace App\Http\Requests;

use App\Rules\ValidUtf8;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Same rules as StoreCategoriaRequest, but fields may be omitted (PATCH)
 * and the category being edited may keep its own name.
 */
class UpdateCategoriaRequest extends FormRequest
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
            'category_name' => [
                'sometimes', 'required', 'string', new ValidUtf8, 'max:100',
                Rule::unique('categorias', 'category_name')->ignore($this->route('categoria')),
            ],
            'description' => ['sometimes', 'nullable', 'string', new ValidUtf8, 'max:1000'],
        ];
    }
}
