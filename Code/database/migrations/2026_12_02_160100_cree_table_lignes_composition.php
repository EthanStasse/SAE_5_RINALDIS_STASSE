<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lignes_composition', function (Blueprint $table) {
            $table->id();
            $table->foreignId('structure_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('composition_id');
            $table->unsignedBigInteger('type_panier_id');
            $table->unsignedBigInteger('legume_id');
            $table->decimal('quantite', 10, 3);
            $table->unsignedInteger('nombre_paniers');
            $table->decimal('prix_cible', 10, 2);
            $table->decimal('prix_unitaire', 10, 2);
            $table->timestampsTz();

            $table->foreign(['composition_id', 'structure_id'])
                ->references(['id', 'structure_id'])->on('compositions')->cascadeOnDelete();
            $table->foreign(['type_panier_id', 'structure_id'])
                ->references(['id', 'structure_id'])->on('types_paniers')->restrictOnDelete();
            $table->foreign(['legume_id', 'structure_id'])
                ->references(['id', 'structure_id'])->on('legumes')->restrictOnDelete();
            $table->unique(['composition_id', 'type_panier_id', 'legume_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lignes_composition');
    }
};
