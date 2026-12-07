<?php

namespace App\Models;

use Database\Factories\EquipamentoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    /**
     * @return BelongsToMany<Reserva, $this>
     */
    public function reservas(): BelongsToMany
    {
        return $this->belongsToMany(Reserva::class, 'reserva_equipamento', 'equipment_id', 'reservation_id', 'equipment_id', 'reservation_id')->withTimestamps();
    }

    /**
     * @return HasMany<Manutencao, $this>
     */
    public function manutencoes(): HasMany
    {
        return $this->hasMany(Manutencao::class, 'equipment_id', 'equipment_id');
    }
}
