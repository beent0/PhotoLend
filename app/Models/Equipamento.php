<?php

namespace App\Models;

use Database\Factories\EquipamentoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Minimal model (table, key, category relation) so Categoria can check
 * for equipment. Other relations and business rules: João.
 */
#[Fillable(['category_id', 'serial_number', 'brand', 'model', 'state', 'description'])]
class Equipamento extends Model
{
    /** @use HasFactory<EquipamentoFactory> */
    use HasFactory;

    protected $table = 'equipamentos';

    protected $primaryKey = 'equipment_id';

    /**
     * @return BelongsTo<Categoria, $this>
     */
    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'category_id', 'category_id');
    }
}
