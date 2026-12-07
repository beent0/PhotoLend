<?php

namespace Database\Factories;

use App\Models\Categoria;
use App\Models\Equipamento;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Equipamento>
 */
class EquipamentoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category_id' => Categoria::factory(),
            'serial_number' => fake()->unique()->bothify('SN-####-????'),
            'brand' => fake()->randomElement(['Canon', 'Nikon', 'Sony', 'Fujifilm', 'Rode', 'Godox']),
            'model' => fake()->bothify('??-###'),
            'state' => 'disponivel',
            'description' => fake()->optional()->sentence(),
        ];
    }
}
