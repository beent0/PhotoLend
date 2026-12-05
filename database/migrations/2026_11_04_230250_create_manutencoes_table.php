<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('manutencoes', function (Blueprint $table) {
            $table->id('maintenance_id');
            $table->foreignId('equipment_id')->constrained('equipamentos', 'equipment_id')->cascadeOnDelete();
            $table->dateTime('start_date');
            $table->dateTime('end_date')->nullable(); // null = open-ended maintenance
            $table->text('motive');
            $table->timestamps();
        });

        // shortcut: MySQL only (SQLite cannot add CHECK via ALTER), app validation still required
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE manutencoes ADD CONSTRAINT chk_manutencoes_dates CHECK (end_date IS NULL OR end_date >= start_date)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('manutencoes');
    }
};
