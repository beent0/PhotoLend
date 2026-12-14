<?php

namespace App\Services;

use App\Models\Equipamento;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Photos of an equipment, from the admin form (#38): add new ones, remove and reorder.
 *
 * The form sends the new files as imagens[] and the final order as ordem[], where each
 * entry is "e:<image_id>" for a photo already saved or "n:<index in imagens[]>" for a new
 * one. A saved photo left out of ordem[] is removed. The first in the order is the cover.
 * Without JavaScript there is no ordem[]: the saved photos keep their order and the new
 * ones go after them.
 */
class ImagensEquipamento
{
    public const MAXIMO = 10;

    // KB. The PHP default for upload_max_filesize is 2M, so a bigger file would never arrive.
    public const TAMANHO_MAXIMO = 2048;

    /**
     * @return array<string, mixed>
     */
    public static function regras(): array
    {
        return [
            'imagens' => ['nullable', 'array', 'max:'.self::MAXIMO],
            'imagens.*' => ['file', 'image', 'mimes:jpeg,jpg,png', 'max:'.self::TAMANHO_MAXIMO],
            'ordem' => ['nullable', 'array', 'max:'.(self::MAXIMO * 2)],
            'ordem.*' => ['string', 'regex:/^[en]:\d+$/'],
            'com_ordem' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function mensagens(): array
    {
        return [
            'imagens.max' => 'No máximo '.self::MAXIMO.' imagens por equipamento.',
            'imagens.*.image' => 'A :position.ª imagem tem de ser PNG ou JPEG.',
            'imagens.*.mimes' => 'A :position.ª imagem tem de ser PNG ou JPEG.',
            'imagens.*.max' => 'A :position.ª imagem tem mais de 2 MB.',
            'imagens.*.uploaded' => 'Não foi possível enviar uma das imagens. Cada imagem pode ter até 2 MB.',
        ];
    }

    public static function validar(Request $request): void
    {
        $request->validate(self::regras(), self::mensagens());
    }

    /**
     * The order from the form, or null without JavaScript (then nothing is removed).
     * com_ordem is only sent by the JavaScript form, so an empty ordem[] there means every photo was removed.
     *
     * @return list<string>|null
     */
    public static function ordemDoPedido(Request $request): ?array
    {
        return $request->boolean('com_ordem') ? array_values((array) $request->input('ordem', [])) : null;
    }

    /**
     * @param  list<UploadedFile>  $novas
     * @param  list<string>|null  $ordem
     */
    public function guardar(Equipamento $equipamento, array $novas, ?array $ordem): void
    {
        $guardadas = $equipamento->imagens()->get()->keyBy('image_id');

        $ordem ??= [
            ...$guardadas->keys()->map(fn ($id) => "e:$id"),
            ...array_map(fn ($i) => "n:$i", array_keys($novas)),
        ];

        // Keep only real entries, each once; a new file missing from the order goes at the end
        $final = [];
        foreach ($ordem as $entrada) {
            [$tipo, $numero] = explode(':', $entrada);
            $valida = $tipo === 'e' ? $guardadas->has((int) $numero) : isset($novas[(int) $numero]);
            if ($valida && ! in_array($entrada, $final, true)) {
                $final[] = $entrada;
            }
        }
        foreach (array_keys($novas) as $i) {
            if (! in_array("n:$i", $final, true)) {
                $final[] = "n:$i";
            }
        }

        if (count($final) > self::MAXIMO) {
            throw ValidationException::withMessages([
                'imagens' => 'No máximo '.self::MAXIMO.' imagens por equipamento. Remova algumas antes de juntar mais.',
            ]);
        }

        DB::transaction(function () use ($equipamento, $guardadas, $novas, $final) {
            $manter = [];

            foreach ($final as $posicao => $entrada) {
                [$tipo, $numero] = explode(':', $entrada);

                if ($tipo === 'e') {
                    $guardadas[(int) $numero]->update(['position' => $posicao]);
                    $manter[] = (int) $numero;
                } else {
                    $equipamento->imagens()->create([
                        'path' => $novas[(int) $numero]->store('equipamentos/'.$equipamento->equipment_id, 'public'),
                        'position' => $posicao,
                    ]);
                }
            }

            // Saved photos left out of the order were removed in the form (the file goes with the row)
            $guardadas->except($manter)->each->delete();
        });

        $equipamento->unsetRelation('imagens');
    }
}
