<?php

namespace App\Models;

use Database\Factories\CategoriaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['category_name', 'description'])]
class Categoria extends Model
{
    /** @use HasFactory<CategoriaFactory> */
    use HasFactory;

    protected $table = 'categorias';

    protected $primaryKey = 'category_id';

    /**
     * @return HasMany<Equipamento, $this>
     */
    public function equipamentos(): HasMany
    {
        return $this->hasMany(Equipamento::class, 'category_id', 'category_id');
    }

    /**
     * The FK equipamentos.category_id cascades on delete, so deleting a category
     * would delete its equipment (and their reservations). Only empty ones go.
     */
    public function canBeDeleted(): bool
    {
        return ! $this->equipamentos()->exists();
    }
}
