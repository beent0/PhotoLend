<?php

namespace App\Models;

use Database\Factories\EquipamentoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

#[Fillable(['category_id', 'serial_number', 'brand', 'model', 'state', 'description'])]
class Equipamento extends Model
{
    /** @use HasFactory<EquipamentoFactory> */
    use HasFactory;

    protected $table = 'equipamentos';

    protected $primaryKey = 'equipment_id';

    /**
     * RF12: number of equipment per state, e.g. ['disponivel' => 8, 'emprestado' => 2].
     *
     * @return Collection<string, int>
     */
    public static function countByState(): Collection
    {
        return static::query()
            ->selectRaw('state, count(*) as total')
            ->groupBy('state')
            ->pluck('total', 'state')
            ->map(fn ($total) => (int) $total);
    }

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
