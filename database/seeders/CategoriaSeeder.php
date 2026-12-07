<?php

namespace Database\Seeders;

use App\Models\Categoria;
use Illuminate\Database\Seeder;

class CategoriaSeeder extends Seeder
{
    public function run(): void
    {
        $categorias = [
            'Câmaras' => 'Câmaras fotográficas e de vídeo.',
            'Lentes' => 'Objetivas para as câmaras do catálogo.',
            'Iluminação' => 'Projetores, painéis LED e refletores.',
            'Áudio' => 'Microfones, gravadores e acessórios de som.',
        ];

        foreach ($categorias as $name => $description) {
            Categoria::firstOrCreate(['category_name' => $name], ['description' => $description]);
        }
    }
}
