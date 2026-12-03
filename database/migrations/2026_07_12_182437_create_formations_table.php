<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('formations', function (Blueprint $table) {
            $table->id();
            $table->string('titre');
            $table->text('description')->nullable();
            $table->string('formateur')->nullable();
            $table->enum('type', ['interne', 'externe', 'en_ligne'])->default('interne');
            $table->date('date_debut');
            $table->date('date_fin')->nullable();
            $table->integer('duree_heures')->nullable();
            $table->enum('statut', ['planifiee', 'en_cours', 'terminee', 'annulee'])->default('planifiee');
            $table->decimal('cout', 12, 2)->nullable();
            $table->string('lieu')->nullable();
            $table->timestamps();
        });

        Schema::create('formation_employe', function (Blueprint $table) {
            $table->id();
            $table->foreignId('formation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employe_id')->constrained()->cascadeOnDelete();
            $table->enum('statut', ['inscrit', 'present', 'absent', 'termine'])->default('inscrit');
            $table->decimal('note', 5, 2)->nullable();
            $table->timestamp('date_inscription')->useCurrent();
            $table->timestamps();

            $table->unique(['formation_id', 'employe_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('formation_employe');
        Schema::dropIfExists('formations');
    }
};
