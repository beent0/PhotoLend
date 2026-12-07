<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Emprestimo extends Model
{
    use HasFactory;

    protected $table = 'emprestimos';

    protected $primaryKey = 'loan_id';

    protected $fillable = [
        'reservation_id',
        'manager_id',
        'picked_up_at',
    ];

    protected function casts(): array
    {
        return [
            'picked_up_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Reserva, $this>
     */
    public function reserva(): BelongsTo
    {
        return $this->belongsTo(Reserva::class, 'reservation_id', 'reservation_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id', 'user_id');
    }

    /**
     * @return HasOne<Devolucao, $this>
     */
    public function devolucao(): HasOne
    {
        return $this->hasOne(Devolucao::class, 'loan_id', 'loan_id');
    }
}
