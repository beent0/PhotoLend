<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Reserva extends Model
{
    use HasFactory;

    protected $table = 'reservas';

    protected $primaryKey = 'reservation_id';

    protected $fillable = [
        'user_id',
        'start_date',
        'end_date',
        'state',
        'observations',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'datetime',
            'end_date' => 'datetime',
        ];
    }

    /**
     * RF07: reservations still to happen or in progress (pending or approved, not ended, not returned).
     *
     * @param  Builder<Reserva>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereIn('state', ['pendente', 'aprovada'])
            ->where('end_date', '>=', now())
            ->doesntHave('emprestimo.devolucao');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    // equipamentos da reserva (many-to-many, tabela pivot reserva_equipamento)
    /**
     * @return BelongsToMany<Equipamento, $this>
     */
    public function equipamentos(): BelongsToMany
    {
        return $this->belongsToMany(Equipamento::class, 'reserva_equipamento', 'reservation_id', 'equipment_id', 'reservation_id', 'equipment_id')->withTimestamps();
    }

    /**
     * @return HasOne<Emprestimo, $this>
     */
    public function emprestimo(): HasOne
    {
        return $this->hasOne(Emprestimo::class, 'reservation_id', 'reservation_id');
    }
}
