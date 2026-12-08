<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // periods are [start, end): equal dates are empty. shortcut: MySQL only (SQLite cannot alter CHECK), app validation still required
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE reservas DROP CONSTRAINT chk_reservas_dates');
            DB::statement('ALTER TABLE reservas ADD CONSTRAINT chk_reservas_dates CHECK (end_date > start_date)');
            DB::statement('ALTER TABLE manutencoes DROP CONSTRAINT chk_manutencoes_dates');
            DB::statement('ALTER TABLE manutencoes ADD CONSTRAINT chk_manutencoes_dates CHECK (end_date IS NULL OR end_date > start_date)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE reservas DROP CONSTRAINT chk_reservas_dates');
            DB::statement('ALTER TABLE reservas ADD CONSTRAINT chk_reservas_dates CHECK (end_date >= start_date)');
            DB::statement('ALTER TABLE manutencoes DROP CONSTRAINT chk_manutencoes_dates');
            DB::statement('ALTER TABLE manutencoes ADD CONSTRAINT chk_manutencoes_dates CHECK (end_date IS NULL OR end_date >= start_date)');
        }
    }
};
