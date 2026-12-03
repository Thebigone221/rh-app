<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('taches', function (Blueprint $table) {
            $table->id();
            $table->string('titre');
            $table->text('description')->nullable();
            $table->enum('statut', ['a_faire', 'en_cours', 'en_revue', 'termine'])->default('a_faire');
            $table->enum('priorite', ['haute', 'moyenne', 'basse'])->default('moyenne');
            $table->foreignId('assignee_id')->nullable()->constrained('employes')->nullOnDelete();
            $table->date('date_echeance')->nullable();
            $table->foreignId('cree_par')->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('taches');
    }
};
