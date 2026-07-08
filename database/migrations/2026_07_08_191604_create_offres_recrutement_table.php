<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offres_recrutement', function (Blueprint $table) {
            $table->id();
            $table->string('titre');
            $table->text('description');
            $table->foreignId('departement_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('type_contrat', ['CDI', 'CDD', 'Stage', 'Freelance']);
            $table->string('experience_requise')->nullable();
            $table->json('competences_requises')->nullable();
            $table->decimal('salaire_propose', 12, 2)->nullable();
            $table->date('date_publication')->nullable();
            $table->date('date_limite')->nullable();
            $table->enum('statut', ['ouvert', 'ferme', 'annule'])->default('ouvert');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offres_recrutement');
    }
};
