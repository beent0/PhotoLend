<?php

namespace App\Http\Resources;

use App\Models\Emprestimo;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Emprestimo */
class EmprestimoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'loan_id' => $this->loan_id,
            'reservation_id' => $this->reservation_id,
            'manager_id' => $this->manager_id,
            'picked_up_at' => $this->picked_up_at,
            // Only present when the controller loaded the relations. devolucao is null until the return.
            'reserva' => new ReservaResource($this->whenLoaded('reserva')),
            'manager' => new UserResource($this->whenLoaded('manager')),
            'devolucao' => new DevolucaoResource($this->whenLoaded('devolucao')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
