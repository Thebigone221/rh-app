<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('key_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('objectif_id')->constrained()->cascadeOnDelete();
            $table->string('titre');
            $table->decimal('valeur_cible', 12, 2);
            $table->decimal('valeur_actuelle', 12, 2)->default(0);
            $table->string('unite')->default('pourcentage');
            $table->integer('poids')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('key_results');
    }
};
