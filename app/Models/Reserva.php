<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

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
            ->where('end_date', '>', now())
            ->doesntHave('emprestimo.devolucao');
    }

    /**
     * RN03 + RN01/RN02: create a pending reservation for the given equipment.
     *
     * @param  array<int, int>  $equipmentIds
     */
    public static function book(User $user, array $equipmentIds, $start, $end, ?string $observations = null): Reserva
    {
        $start = Carbon::parse($start);
        $end = Carbon::parse($end);

        // data de fim não posterior à de início
        if ($end->lte($start)) {
            throw ValidationException::withMessages(['end_date' => 'A data de fim tem de ser posterior à data de início.']);
        }

        // início no passado
        if ($start->lt(now()->startOfMinute())) {
            throw ValidationException::withMessages(['start_date' => 'A data de início não pode ser no passado.']);
        }

        // sem equipamentos
        if (count($equipmentIds) === 0) {
            throw ValidationException::withMessages(['equipamentos' => 'Selecione pelo menos um equipamento.']);
        }

        // equipamentos inexistentes
        $equipamentos = Equipamento::whereIn('equipment_id', $equipmentIds)->get();
        if ($equipamentos->count() !== count(array_unique($equipmentIds))) {
            throw ValidationException::withMessages(['equipamentos' => 'Equipamento inexistente.']);
        }

        // equipamento indisponível no período
        foreach ($equipamentos as $equipamento) {
            if (! $equipamento->isAvailable($start, $end)) {
                throw ValidationException::withMessages(['equipamentos' => "O equipamento {$equipamento->brand} {$equipamento->model} ({$equipamento->serial_number}) não está disponível nesse período."]);
            }
        }

        return DB::transaction(function () use ($user, $equipamentos, $start, $end, $observations) {
            $reserva = static::create([
                'user_id' => $user->user_id,
                'start_date' => $start,
                'end_date' => $end,
                'state' => 'pendente',
                'observations' => $observations,
            ]);
            $reserva->equipamentos()->attach($equipamentos->modelKeys());

            return $reserva;
        });
    }

    /**
     * RF08: approve a pending reservation, re-checking RN01/RN02 for every equipment.
     */
    public function approve(): void
    {
        // só reservas pendentes
        if ($this->state !== 'pendente') {
            throw ValidationException::withMessages(['state' => 'Só é possível aprovar reservas pendentes.']);
        }

        // equipamento ficou indisponível entretanto
        foreach ($this->equipamentos as $equipamento) {
            if (! $equipamento->isAvailable($this->start_date, $this->end_date)) {
                throw ValidationException::withMessages(['equipamentos' => "O equipamento {$equipamento->brand} {$equipamento->model} ({$equipamento->serial_number}) não está disponível nesse período."]);
            }
        }

        $this->update(['state' => 'aprovada']);
    }

    /**
     * RF08: refuse a pending reservation.
     */
    public function refuse(): void
    {
        // só reservas pendentes
        if ($this->state !== 'pendente') {
            throw ValidationException::withMessages(['state' => 'Só é possível recusar reservas pendentes.']);
        }

        $this->update(['state' => 'recusada']);
    }

    /**
     * RF05: cancel a pending or approved reservation that was not picked up yet.
     */
    public function cancel(): void
    {
        // só reservas pendentes ou aprovadas
        if (! in_array($this->state, ['pendente', 'aprovada'], true)) {
            throw ValidationException::withMessages(['state' => 'Só é possível cancelar reservas pendentes ou aprovadas.']);
        }

        // equipamento já foi levantado
        if ($this->emprestimo()->exists()) {
            throw ValidationException::withMessages(['state' => 'Não é possível cancelar uma reserva já levantada.']);
        }

        $this->update(['state' => 'cancelada']);
    }

    /**
     * RN04: pick up an approved reservation, creating the loan and marking the equipment as lent.
     */
    public function pickUp(User $gestor): Emprestimo
    {
        // só reservas aprovadas
        if ($this->state !== 'aprovada') {
            throw ValidationException::withMessages(['state' => 'Só é possível levantar reservas aprovadas.']);
        }

        // reserva já levantada
        if ($this->emprestimo()->exists()) {
            throw ValidationException::withMessages(['state' => 'Esta reserva já foi levantada.']);
        }

        return DB::transaction(function () use ($gestor) {
            $emprestimo = $this->emprestimo()->create([
                'manager_id' => $gestor->user_id,
                'picked_up_at' => now(),
            ]);
            $this->equipamentos()->update(['state' => 'emprestado']);

            return $emprestimo;
        });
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
