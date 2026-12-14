<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Equipamento;
use App\Models\Manutencao;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class EquipamentoSeeder extends Seeder
{
    public function run(): void
    {
        // Category name => [brand, model, description, photo in database/seeders/imagens].
        // Where the photos come from: database/seeders/imagens/CREDITOS.md.
        $catalogo = [
            'Câmaras' => [
                ['Canon', 'EOS R6', 'Mirrorless full frame, 20 MP.', 'canon-eos-r6.jpg'],
                ['Sony', 'A7 IV', 'Mirrorless full frame, 33 MP.', 'sony-a7-iv.jpg'],
                ['Nikon', 'Z6 II', 'Mirrorless full frame, 24 MP.', 'nikon-z6-ii.jpg'],
            ],
            'Lentes' => [
                ['Canon', 'RF 24-70mm f/2.8', 'Zoom padrão luminoso.', 'canon-rf-24-70.jpg'],
                ['Sigma', '35mm f/1.4 Art', 'Objetiva fixa para retrato e reportagem.', 'sigma-35-art.jpg'],
                ['Sony', 'FE 85mm f/1.8', 'Objetiva fixa para retrato.', 'sony-fe-85.jpg'],
            ],
            'Iluminação' => [
                ['Godox', 'SL60W', 'Luz LED contínua de 60 W.', 'godox-sl60w.jpg'],
                ['Aputure', 'Amaran 200d', 'Luz LED contínua de 200 W.', 'aputure-amaran-200d.jpg'],
                ['Neewer', '660 LED panel', 'Painel LED bicolor, fora de serviço.', 'neewer-660.jpg'],
            ],
            'Áudio' => [
                ['Rode', 'VideoMic Pro+', 'Microfone shotgun para câmara.', 'rode-videomic-pro-plus.jpg'],
                ['Zoom', 'H5', 'Gravador portátil de quatro pistas.', 'zoom-h5.jpg'],
                ['Sennheiser', 'EW 112P G4', 'Microfone de lapela sem fios.', 'sennheiser-ew-112p.jpg'],
            ],
        ];

        foreach ($catalogo as $categoryName => $items) {
            $categoria = Categoria::where('category_name', $categoryName)->firstOrFail();

            foreach ($items as [$brand, $model, $description, $foto]) {
                $equipamento = Equipamento::factory()->create([
                    'category_id' => $categoria->category_id,
                    'brand' => $brand,
                    'model' => $model,
                    'description' => $description,
                    'state' => $model === '660 LED panel' ? 'inativo' : 'disponivel',
                ]);

                // Copy the photo to the public disk, in the same folder the admin form uses. It is the cover (position 0).
                $path = 'equipamentos/'.$equipamento->equipment_id.'/'.$foto;
                Storage::disk('public')->put($path, file_get_contents(database_path('seeders/imagens/'.$foto)));
                $equipamento->imagens()->create(['path' => $path, 'position' => 0]);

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
