<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Only checks that the reservation exists. The rules (only approved, not picked up yet)
 * are in Reserva::pickUp(). Who may register a pickup is checked by the Gate on the route (can: middleware).
 */
class StoreEmprestimoRequest extends FormRequest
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
            'reservation_id' => ['required', 'integer', Rule::exists('reservas', 'reservation_id')],
        ];
    }
}
