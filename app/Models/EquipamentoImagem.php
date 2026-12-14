<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * One photo of an equipment. The one with the lowest position is the cover.
 */
#[Fillable(['path', 'position'])]
class EquipamentoImagem extends Model
{
    protected $table = 'equipamento_imagens';

    protected $primaryKey = 'image_id';

    protected static function booted(): void
    {
        // The row goes, so the file goes too
        static::deleted(fn (EquipamentoImagem $imagem) => Storage::disk('public')->delete($imagem->path));
    }

    public function url(): string
    {
        return Storage::disk('public')->url($this->path);
    }

    /**
     * @return BelongsTo<Equipamento, $this>
     */
    public function equipamento(): BelongsTo
    {
        return $this->belongsTo(Equipamento::class, 'equipment_id', 'equipment_id');
    }
}
