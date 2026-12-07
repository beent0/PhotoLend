<?php

namespace Database\Factories;

use App\Models\Devolucao;
use App\Models\Emprestimo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Devolucao>
 */
class DevolucaoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'loan_id' => Emprestimo::factory(),
            'returned_at' => now(),
            'final_state' => 'bom',
            'observations' => fake()->optional()->sentence(),
        ];
    }
}
