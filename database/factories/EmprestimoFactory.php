<?php

namespace Database\Factories;

use App\Models\Emprestimo;
use App\Models\Reserva;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Emprestimo>
 */
class EmprestimoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reservation_id' => Reserva::factory()->aprovada(),
            'manager_id' => User::factory()->gestor(),
            'picked_up_at' => now(),
        ];
    }
}
