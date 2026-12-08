<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Manutencao extends Model
{
    use HasFactory;

    protected $table = 'manutencoes';

    protected $primaryKey = 'maintenance_id';

    protected $fillable = [
        'equipment_id',
        'start_date',
        'end_date',
        'motive',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'datetime',
            'end_date' => 'datetime',
        ];
    }

    /**
     * RF11: end the maintenance now; equipment is freed unless another one is still open.
     */
    public function finish(): void
    {
        // manutenção já terminada
        if ($this->end_date !== null && $this->end_date->lte(now())) {
            throw ValidationException::withMessages(['end_date' => 'Esta manutenção já foi terminada.']);
        }

        // manutenção ainda não começou: terminar agora deixaria o fim antes do início (RN03)
        if ($this->start_date->gt(now())) {
            throw ValidationException::withMessages(['start_date' => 'Esta manutenção ainda não começou.']);
        }

        DB::transaction(function () {
            $this->update(['end_date' => now()]);

            $equipamento = $this->equipamento;
            $outraAberta = $equipamento->manutencoes()
                ->where('start_date', '<=', now())
                ->where(fn (Builder $q) => $q->whereNull('end_date')->orWhere('end_date', '>', now()))
                ->exists();

            // só liberta se estava em manutenção (não mexe em emprestado/inativo)
            if (! $outraAberta && $equipamento->state === 'manutencao') {
                $equipamento->update(['state' => 'disponivel']);
            }
        });
    }

    /**
     * @return BelongsTo<Equipamento, $this>
     */
    public function equipamento(): BelongsTo
    {
        return $this->belongsTo(Equipamento::class, 'equipment_id', 'equipment_id');
    }
}
