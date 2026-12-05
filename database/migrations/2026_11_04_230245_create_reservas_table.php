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
        Schema::create('reservas', function (Blueprint $table) {
            $table->id('reservation_id');
            $table->foreignId('user_id')->constrained('users', 'user_id')->cascadeOnDelete();
            $table->dateTime('start_date');
            $table->dateTime('end_date');
            $table->string('state')->default('pendente');
            $table->text('observations')->nullable();
            $table->timestamps();
        });

        // RN03. shortcut: MySQL only (SQLite cannot add CHECK via ALTER), app validation still required
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE reservas ADD CONSTRAINT chk_reservas_dates CHECK (end_date >= start_date)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reservas');
    }
};
