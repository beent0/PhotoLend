<?php

namespace App\Http\Resources;

use App\Models\Manutencao;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Manutencao */
class ManutencaoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'maintenance_id' => $this->maintenance_id,
            'equipment_id' => $this->equipment_id,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'motive' => $this->motive,
            // Only present when the controller loaded the relation.
            'equipamento' => new EquipamentoResource($this->whenLoaded('equipamento')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
