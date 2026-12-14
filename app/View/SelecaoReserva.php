<?php

namespace App\View;

use Illuminate\Http\Request;

/**
 * Equipment already chosen for a new reservation (#29) while the user goes back to the
 * catalogue to add more. It travels in the query string as equipamentos[]: the new
 * reservation page sends it to the catalogue, and the catalogue's "Reservar" sends it back
 * with one more equipment.
 */
final class SelecaoReserva
{
    /**
     * @param  list<int>  $equipamentos
     */
    public function __construct(public readonly array $equipamentos = []) {}

    public static function doPedido(Request $request): self
    {
        $ids = array_map('intval', (array) $request->query('equipamentos', []));

        return new self(array_values(array_unique(array_filter($ids, fn (int $id) => $id > 0))));
    }

    // The user came from the new reservation page and is adding equipment
    public function ativa(): bool
    {
        return $this->equipamentos !== [];
    }

    public function tem(int $id): bool
    {
        return in_array($id, $this->equipamentos, true);
    }

    /**
     * Query string for the new reservation page: the selection plus $id, and the period.
     *
     * @return array<string, mixed>
     */
    public function reservar(?int $id = null, ?string $inicio = null, ?string $fim = null): array
    {
        $ids = $id === null || $this->tem($id) ? $this->equipamentos : [...$this->equipamentos, $id];

        return array_filter(['equipamentos' => $ids, 'inicio' => $inicio, 'fim' => $fim]);
    }

    /**
     * Query string for another page that keeps the selection (e.g. catalogue → equipment page).
     *
     * @param  array<string, mixed>  $outros
     * @return array<string, mixed>
     */
    public function manter(array $outros = []): array
    {
        return array_filter([...$outros, 'equipamentos' => $this->equipamentos]);
    }

    /**
     * The same selection without one equipment (the "Remover" link).
     */
    public function sem(int $id): self
    {
        return new self(array_values(array_diff($this->equipamentos, [$id])));
    }
}
