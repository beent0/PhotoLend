<?php

namespace App\Http\Requests;

use App\Rules\ValidUtf8;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Only checks the format of the data. The business rules (dates, availability)
 * are in Reserva::book(), so the web pages and the API share them.
 */
class StoreReservaRequest extends FormRequest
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
            'equipamentos' => ['required', 'array'],
            'equipamentos.*' => ['integer'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date'],
            'observations' => ['nullable', 'string', new ValidUtf8, 'max:1000'],
        ];
    }
}
