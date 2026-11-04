<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('equipamentos', function (Blueprint $table) {
            $table->id('equipment_id');
            $table->foreignId('category_id')->constrained('categorias', 'category_id')->cascadeOnDelete();
            $table->string('serial_number')->unique();
            $table->string('brand');
            $table->string('model');
            $table->string('state')->default('disponivel');
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('equipamentos');
    }
};
