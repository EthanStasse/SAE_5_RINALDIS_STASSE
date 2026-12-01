<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('legumes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('structure_id')->index()->constrained()->restrictOnDelete();
            $table->string('nom', 100);
            $table->string('unite', 20);
            $table->decimal('prix_unitaire', 8, 2);
            $table->decimal('pas', 8, 3)->default(1);
            $table->timestampsTz();

            $table->unique(['structure_id', 'nom']);
            $table->unique(['id', 'structure_id']);
        });

        DB::statement('ALTER TABLE legumes ADD CONSTRAINT legumes_prix_positif CHECK (prix_unitaire > 0)');
        DB::statement('ALTER TABLE legumes ADD CONSTRAINT legumes_pas_positif CHECK (pas > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('legumes');
    }
};
