<?php

namespace App\Http\Resources;

use App\Models\Equipamento;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Equipamento */
class EquipamentoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'equipment_id' => $this->equipment_id,
            'category_id' => $this->category_id,
            'serial_number' => $this->serial_number,
            'brand' => $this->brand,
            'model' => $this->model,
            'state' => $this->state,
            'description' => $this->description,
            // Only present when the controller loaded the relation.
            'categoria' => new CategoriaResource($this->whenLoaded('categoria')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
