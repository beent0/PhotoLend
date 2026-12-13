<?php

namespace App\Http\Resources;

use App\Models\Devolucao;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Devolucao */
class DevolucaoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'return_id' => $this->return_id,
            'loan_id' => $this->loan_id,
            'returned_at' => $this->returned_at,
            'final_state' => $this->final_state,
            'observations' => $this->observations,
            // Only present when the controller loaded the relation.
            'emprestimo' => new EmprestimoResource($this->whenLoaded('emprestimo')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
