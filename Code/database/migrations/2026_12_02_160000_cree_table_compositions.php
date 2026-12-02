<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compositions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('structure_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('periode_id');
            $table->decimal('tolerance_pourcent', 5, 2);
            $table->timestampTz('valide_le')->nullable();
            $table->foreignId('valide_par')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampsTz();

            $table->foreign(['periode_id', 'structure_id'])
                ->references(['id', 'structure_id'])->on('periodes')->restrictOnDelete();
            $table->unique(['id', 'structure_id']);
        });

        DB::statement('CREATE UNIQUE INDEX compositions_une_validee_par_periode ON compositions (periode_id) WHERE valide_le IS NOT NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('compositions');
    }
};
