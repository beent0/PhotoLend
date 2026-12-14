<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Photos of each equipment, so the utilizador sees what they are reserving.
 * position 0 is the cover shown in the catalogue. The files live on the public disk.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipamento_imagens', function (Blueprint $table) {
            $table->id('image_id');
            $table->foreignId('equipment_id')->constrained('equipamentos', 'equipment_id')->cascadeOnDelete();
            $table->string('path');
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->index(['equipment_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipamento_imagens');
    }
};
