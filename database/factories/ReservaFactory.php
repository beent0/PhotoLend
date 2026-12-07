<?php

namespace Database\Factories;

use App\Models\Reserva;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Reserva>
 */
class ReservaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = fake()->dateTimeBetween('+1 day', '+1 month');

        return [
            'user_id' => User::factory(),
            'start_date' => $start,
            'end_date' => (clone $start)->modify('+'.fake()->numberBetween(1, 5).' days'),
            'state' => 'pendente',
            'observations' => fake()->optional()->sentence(),
        ];
    }

    public function aprovada(): static
    {
        return $this->state(fn (array $attributes) => ['state' => 'aprovada']);
    }
}
