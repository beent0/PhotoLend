<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Equipamento;
use App\Models\Manutencao;
use Illuminate\Database\Seeder;

class EquipamentoSeeder extends Seeder
{
    public function run(): void
    {
        // Category name => [brand, model, description].
        $catalogo = [
            'Câmaras' => [
                ['Canon', 'EOS R6', 'Mirrorless full frame, 20 MP.'],
                ['Sony', 'A7 IV', 'Mirrorless full frame, 33 MP.'],
                ['Nikon', 'Z6 II', 'Mirrorless full frame, 24 MP.'],
            ],
            'Lentes' => [
                ['Canon', 'RF 24-70mm f/2.8', 'Zoom padrão luminoso.'],
                ['Sigma', '35mm f/1.4 Art', 'Objetiva fixa para retrato e reportagem.'],
                ['Sony', 'FE 85mm f/1.8', 'Objetiva fixa para retrato.'],
            ],
            'Iluminação' => [
                ['Godox', 'SL60W', 'Luz LED contínua de 60 W.'],
                ['Aputure', 'Amaran 200d', 'Luz LED contínua de 200 W.'],
                ['Neewer', '660 LED panel', 'Painel LED bicolor, fora de serviço.'],
            ],
            'Áudio' => [
                ['Rode', 'VideoMic Pro+', 'Microfone shotgun para câmara.'],
                ['Zoom', 'H5', 'Gravador portátil de quatro pistas.'],
                ['Sennheiser', 'EW 112P G4', 'Microfone de lapela sem fios.'],
            ],
        ];

        foreach ($catalogo as $categoryName => $items) {
            $categoria = Categoria::where('category_name', $categoryName)->firstOrFail();

            foreach ($items as [$brand, $model, $description]) {
                $equipamento = Equipamento::factory()->create([
                    'category_id' => $categoria->category_id,
                    'brand' => $brand,
                    'model' => $model,
                    'description' => $description,
                    'state' => $model === '660 LED panel' ? 'inativo' : 'disponivel',
                ]);

                // Closed past maintenance on a camera that stays disponivel.
                if ($model === 'A7 IV') {
                    Manutencao::factory()->create([
                        'equipment_id' => $equipamento->equipment_id,
                        'start_date' => now()->subDays(30),
                        'end_date' => now()->subDays(25),
                        'motive' => 'Limpeza do sensor.',
                    ]);
                }
            }
        }
    }
}
