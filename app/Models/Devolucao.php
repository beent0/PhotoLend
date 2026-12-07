<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Devolucao extends Model
{
    use HasFactory;

    protected $table = 'devolucoes';

    protected $primaryKey = 'return_id';

    protected $fillable = [
        'loan_id',
        'returned_at',
        'final_state',
        'observations',
    ];

    protected function casts(): array
    {
        return [
            'returned_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Emprestimo, $this>
     */
    public function emprestimo(): BelongsTo
    {
        return $this->belongsTo(Emprestimo::class, 'loan_id', 'loan_id');
    }
}
