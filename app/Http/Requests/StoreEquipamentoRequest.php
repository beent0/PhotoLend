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
class StoreEquipamentoRequest extends FormRequest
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
            'category_id' => ['required', 'integer', Rule::exists('categorias', 'category_id')],
            'serial_number' => ['required', 'string', new ValidUtf8, 'max:100', Rule::unique('equipamentos', 'serial_number')],
            'brand' => ['required', 'string', new ValidUtf8, 'max:100'],
            'model' => ['required', 'string', new ValidUtf8, 'max:100'],
            // emprestado and manutencao are set by the loan and maintenance flows, so the administrador cannot pick them.
            'state' => ['sometimes', Rule::in(['disponivel', 'inativo'])],
            'description' => ['nullable', 'string', new ValidUtf8, 'max:1000'],
        ];
    }
}
