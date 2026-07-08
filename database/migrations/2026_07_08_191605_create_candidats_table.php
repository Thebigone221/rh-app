<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('candidats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('offre_id')->constrained('offres_recrutement')->cascadeOnDelete();
            $table->string('nom');
            $table->string('prenom');
            $table->string('email');
            $table->string('telephone')->nullable();
            $table->string('cv_path')->nullable();
            $table->string('lettre_path')->nullable();
            $table->enum('statut', ['candidature', 'retenu', 'entretien', 'refuse'])->default('candidature');
            $table->decimal('score_matching', 5, 2)->nullable();
            $table->json('analyse_ia')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('candidats');
    }
};
