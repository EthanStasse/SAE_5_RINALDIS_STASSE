<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lignes_stock', function (Blueprint $table) {
            $table->id();
            $table->foreignId('structure_id')->index()->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('periode_id');
            $table->unsignedBigInteger('legume_id');
            $table->decimal('quantite', 10, 3);
            $table->timestampsTz();

            $table->foreign(['periode_id', 'structure_id'])
                ->references(['id', 'structure_id'])->on('periodes')->cascadeOnDelete();
            $table->foreign(['legume_id', 'structure_id'])
                ->references(['id', 'structure_id'])->on('legumes')->restrictOnDelete();

            $table->unique(['periode_id', 'legume_id']);
        });

        DB::statement('ALTER TABLE lignes_stock ADD CONSTRAINT lignes_stock_quantite_positive CHECK (quantite >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('lignes_stock');
    }
};
