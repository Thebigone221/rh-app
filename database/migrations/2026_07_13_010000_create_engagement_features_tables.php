<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reconnaissances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('emetteur_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('destinataire_id')->constrained('employes')->cascadeOnDelete();
            $table->string('message');
            $table->string('badge')->default('superstar');
            $table->timestamps();
        });

        Schema::create('skills', function (Blueprint $table) {
            $table->id();
            $table->string('nom');
            $table->string('categorie');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('employe_skill', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employe_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained()->cascadeOnDelete();
            $table->enum('niveau', ['debutant', 'intermediaire', 'avance', 'expert'])->default('intermediaire');
            $table->boolean('certifie')->default(false);
            $table->timestamps();
            $table->unique(['employe_id', 'skill_id']);
        });

        Schema::create('pulse_surveys', function (Blueprint $table) {
            $table->id();
            $table->string('titre');
            $table->json('questions');
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });

        Schema::create('pulse_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pulse_survey_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employe_id')->constrained()->cascadeOnDelete();
            $table->json('reponses');
            $table->timestamp('submitted_at');
            $table->unique(['pulse_survey_id', 'employe_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pulse_responses');
        Schema::dropIfExists('pulse_surveys');
        Schema::dropIfExists('employe_skill');
        Schema::dropIfExists('skills');
        Schema::dropIfExists('reconnaissances');
    }
};
