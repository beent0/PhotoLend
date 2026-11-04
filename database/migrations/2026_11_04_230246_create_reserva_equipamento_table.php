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
        Schema::create('reserva_equipamento', function (Blueprint $table) {
            $table->foreignId('reservation_id')->constrained('reservas', 'reservation_id')->cascadeOnDelete();
            $table->foreignId('equipment_id')->constrained('equipamentos', 'equipment_id')->cascadeOnDelete();
            $table->primary(['reservation_id', 'equipment_id']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reserva_equipamento');
    }
};
