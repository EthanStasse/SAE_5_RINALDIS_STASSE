<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('periodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('structure_id')->index()->constrained()->restrictOnDelete();
            $table->string('type', 10);
            $table->date('debut');
            $table->date('fin');
            $table->decimal('tolerance_pourcent', 5, 2)->default(10);
            $table->timestampsTz();

            $table->unique(['structure_id', 'type', 'debut']);
            $table->unique(['id', 'structure_id']);
        });

        DB::statement("ALTER TABLE periodes ADD CONSTRAINT periodes_type_connu CHECK (type IN ('semaine', 'mois'))");
        DB::statement('ALTER TABLE periodes ADD CONSTRAINT periodes_fin_apres_debut CHECK (fin >= debut)');
        DB::statement('ALTER TABLE periodes ADD CONSTRAINT periodes_tolerance_valide CHECK (tolerance_pourcent >= 0 AND tolerance_pourcent <= 100)');
    }

    public function down(): void
    {
        Schema::dropIfExists('periodes');
    }
};
