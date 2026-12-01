<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('besoins_paniers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('structure_id')->index()->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('periode_id');
            $table->unsignedBigInteger('type_panier_id');
            $table->unsignedInteger('nombre_paniers');
            $table->timestampsTz();

            $table->foreign(['periode_id', 'structure_id'])
                ->references(['id', 'structure_id'])->on('periodes')->cascadeOnDelete();
            $table->foreign(['type_panier_id', 'structure_id'])
                ->references(['id', 'structure_id'])->on('types_paniers')->restrictOnDelete();

            $table->unique(['periode_id', 'type_panier_id']);
        });

        DB::statement('ALTER TABLE besoins_paniers ADD CONSTRAINT besoins_paniers_nombre_positif CHECK (nombre_paniers > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('besoins_paniers');
    }
};
