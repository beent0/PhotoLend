<?php

namespace App\Http\Requests;

use App\Rules\ValidUtf8;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Same rules as StoreEquipamentoRequest, but fields may be omitted (PATCH),
 * and the equipment being edited may keep its own serial number.
 */
class UpdateEquipamentoRequest extends FormRequest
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
            'category_id' => ['sometimes', 'required', 'integer', Rule::exists('categorias', 'category_id')],
            'serial_number' => [
                'sometimes', 'required', 'string', new ValidUtf8, 'max:100',
                Rule::unique('equipamentos', 'serial_number')->ignore($this->route('equipamento'), 'equipment_id'),
            ],
            'brand' => ['sometimes', 'required', 'string', new ValidUtf8, 'max:100'],
            'model' => ['sometimes', 'required', 'string', new ValidUtf8, 'max:100'],
            'state' => ['sometimes', 'required', Rule::in(['disponivel', 'inativo'])],
            'description' => ['sometimes', 'nullable', 'string', new ValidUtf8, 'max:1000'],
        ];
    }
}
