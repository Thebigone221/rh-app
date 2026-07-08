<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('matricule')->unique();
            $table->string('nom');
            $table->string('prenom');
            $table->string('email')->unique();
            $table->string('telephone')->nullable();
            $table->date('date_naissance')->nullable();
            $table->string('lieu_naissance')->nullable();
            $table->enum('sexe', ['M', 'F'])->nullable();
            $table->string('nationalite')->nullable();
            $table->string('adresse')->nullable();
            $table->string('ville')->nullable();
            $table->string('pays')->nullable();
            $table->date('date_embauche');
            $table->enum('statut', ['actif', 'conge', 'suspendu', 'termine'])->default('actif');
            $table->string('poste');
            $table->foreignId('departement_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('salaire_base', 12, 2)->default(0);
            $table->enum('type_contrat', ['CDI', 'CDD', 'Stage', 'Freelance'])->default('CDI');
            $table->json('competences')->nullable();
            $table->json('certifications')->nullable();
            $table->json('langues')->nullable();
            $table->decimal('score_performance', 5, 2)->nullable();
            $table->decimal('score_turnover', 5, 2)->nullable();
            $table->date('derniere_evaluation')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employes');
    }
};
