<?php

namespace App\Models;

use Database\Factories\EquipamentoFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class Equipamento extends Model
{
    /** @use HasFactory<EquipamentoFactory> */
    use HasFactory;

    protected $table = 'equipamentos';

    protected $primaryKey = 'equipment_id';

    protected $fillable = [
        'category_id',
        'serial_number',
        'brand',
        'model',
        'state',
        'description',
    ];

    protected static function booted(): void
    {
        // The database removes the image rows (cascade); the files are removed here
        static::deleted(fn (Equipamento $equipamento) => Storage::disk('public')->deleteDirectory('equipamentos/'.$equipamento->equipment_id));
    }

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
     * RN01: approved reservation of this equipment overlapping [$start, $end).
     * A returned loan frees the equipment; an unreturned (overdue) loan keeps it out.
     */
    public function hasApprovedReservationBetween($start, $end): bool
    {
        return $this->reservas()
            ->where('reservas.state', 'aprovada')
            // devolvido: o equipamento já voltou
            ->whereDoesntHave('emprestimo.devolucao')
            ->where('reservas.start_date', '<', $end)
            ->where(function (Builder $q) use ($start) {
                $q->where('reservas.end_date', '>', $start)
                    // emprestimo em atraso ainda não devolvido
                    ->orHas('emprestimo');
            })
            ->exists();
    }

    /**
     * RN02: maintenance of this equipment overlapping [$start, $end); no end_date means open-ended.
     */
    public function hasMaintenanceBetween($start, $end): bool
    {
        return $this->manutencoes()
            ->where('start_date', '<', $end)
            ->where(function (Builder $q) use ($start) {
                $q->whereNull('end_date')->orWhere('end_date', '>', $start);
            })
            ->exists();
    }

    /**
     * RN01 + RN02: can this equipment be reserved for [$start, $end)?
     */
    public function isAvailable($start, $end): bool
    {
        // equipamento inativo
        if ($this->state === 'inativo') {
            return false;
        }

        // reserva aprovada no período
        if ($this->hasApprovedReservationBetween($start, $end)) {
            return false;
        }

        // manutenção no período
        return ! $this->hasMaintenanceBetween($start, $end);
    }

    /**
     * RF11: schedule maintenance; no $end means open-ended. Starts now => equipment goes to `manutencao`.
     */
    public function startMaintenance(string $motive, $start, $end = null): Manutencao
    {
        $start = Carbon::parse($start);
        $end = $end === null ? null : Carbon::parse($end);

        // data de fim não posterior à de início
        if ($end !== null && $end->lte($start)) {
            throw ValidationException::withMessages(['end_date' => 'A data de fim tem de ser posterior à data de início.']);
        }

        // reserva aprovada no período da manutenção (sem fim = para sempre)
        if ($this->hasApprovedReservationBetween($start, $end ?? Carbon::parse('9999-12-31'))) {
            throw ValidationException::withMessages(['start_date' => 'O equipamento tem reservas aprovadas nesse período.']);
        }

        return DB::transaction(function () use ($motive, $start, $end) {
            $manutencao = $this->manutencoes()->create([
                'start_date' => $start,
                'end_date' => $end,
                'motive' => $motive,
            ]);

            // manutenção já em curso
            if ($start->lte(now())) {
                $this->update(['state' => 'manutencao']);
            }

            return $manutencao;
        });
    }

    /**
     * An equipment with reservations or maintenance keeps its history, so it cannot be deleted.
     */
    public function canBeDeleted(): bool
    {
        return ! $this->reservas()->exists() && ! $this->manutencoes()->exists();
    }

    /**
     * Photos in display order; the first is the cover.
     *
     * @return HasMany<EquipamentoImagem, $this>
     */
    public function imagens(): HasMany
    {
        return $this->hasMany(EquipamentoImagem::class, 'equipment_id', 'equipment_id')->orderBy('position')->orderBy('image_id');
    }

    public function capa(): ?EquipamentoImagem
    {
        return $this->imagens->first();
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
