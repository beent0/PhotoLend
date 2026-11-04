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
        Schema::create('emprestimos', function (Blueprint $table) {
            $table->id('loan_id');
            $table->foreignId('reservation_id')->unique()->constrained('reservas', 'reservation_id')->cascadeOnDelete();
            $table->foreignId('manager_id')->constrained('users', 'user_id')->cascadeOnDelete();
            $table->dateTime('picked_up_at');
            $table->dateTime('due_date');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('emprestimos');
    }
};
