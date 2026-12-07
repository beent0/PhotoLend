<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        // Demo accounts, one per role. Password for all: "password".
        User::factory()->create([
            'username' => 'testuser',
            'email' => 'test@example.com',
        ]);
        User::factory()->gestor()->create([
            'username' => 'gestor',
            'email' => 'gestor@example.com',
        ]);
        User::factory()->administrador()->create([
            'username' => 'admin',
            'email' => 'admin@example.com',
        ]);

        $this->call(CategoriaSeeder::class);
    }
}
