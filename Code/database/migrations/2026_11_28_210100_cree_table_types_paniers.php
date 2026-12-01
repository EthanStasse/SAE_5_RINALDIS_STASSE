<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('types_paniers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('structure_id')->index()->constrained()->restrictOnDelete();
            $table->string('nom', 100);
            $table->decimal('prix_cible', 8, 2);
            $table->timestampsTz();

            $table->unique(['structure_id', 'nom']);
            $table->unique(['id', 'structure_id']);
        });

        DB::statement('ALTER TABLE types_paniers ADD CONSTRAINT types_paniers_prix_cible_positif CHECK (prix_cible > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('types_paniers');
    }
};
