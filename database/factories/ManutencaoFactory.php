<?php

namespace Database\Factories;

use App\Models\Equipamento;
use App\Models\Manutencao;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Manutencao>
 */
class ManutencaoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = fake()->dateTimeBetween('now', '+1 month');

        return [
            'equipment_id' => Equipamento::factory(),
            'start_date' => $start,
            'end_date' => (clone $start)->modify('+'.fake()->numberBetween(1, 7).' days'),
            'motive' => fake()->sentence(),
        ];
    }
}
