<?php

namespace App\Models;

use Carbon\Carbon;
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
     * RF11: correct the motive or move the end of a maintenance that has not ended yet.
     * The start and the equipment never change (they would rewrite the past).
     *
     * @param  array<string, mixed>  $data  `motive` and/or `end_date` (null = open-ended)
     */
    public function updateDetails(array $data): void
    {
        // manutenção já terminada: é histórico
        if ($this->end_date !== null && $this->end_date->lte(now())) {
            throw ValidationException::withMessages(['end_date' => 'Esta manutenção já foi terminada.']);
        }

        if (array_key_exists('end_date', $data) && $data['end_date'] !== null) {
            $end = Carbon::parse($data['end_date']);

            // fim depois do início (RN03)
            if ($end->lte($this->start_date)) {
                throw ValidationException::withMessages(['end_date' => 'A data de fim tem de ser posterior à data de início.']);
            }

            // para terminar já, usa-se finish(), que também liberta o equipamento
            if ($end->lte(now())) {
                throw ValidationException::withMessages(['end_date' => 'A data de fim tem de estar no futuro. Para terminar já, use terminar.']);
            }
        }

        // período mais largo: sem reservas aprovadas (sem fim = para sempre)
        if (array_key_exists('end_date', $data)) {
            $end = $data['end_date'] === null ? Carbon::parse('9999-12-31') : Carbon::parse($data['end_date']);

            if ($this->equipamento->hasApprovedReservationBetween($this->start_date, $end)) {
                throw ValidationException::withMessages(['end_date' => 'O equipamento tem reservas aprovadas nesse período.']);
            }
        }

        $this->update($data);
    }

    /**
     * Only a maintenance that has not started can be deleted; after that it is history.
     */
    public function canBeDeleted(): bool
    {
        return $this->start_date->gt(now());
    }

    /**
     * @return BelongsTo<Equipamento, $this>
     */
    public function equipamento(): BelongsTo
    {
        return $this->belongsTo(Equipamento::class, 'equipment_id', 'equipment_id');
    }
}
