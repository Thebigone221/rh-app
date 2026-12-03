<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('meetings');

        Schema::create('meetings', function (Blueprint $table) {
            $table->id();
            $table->string('titre');
            $table->text('description')->nullable();
            $table->date('date');
            $table->time('heure')->nullable();
            $table->string('lieu')->nullable();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('statut', ['planifiee', 'terminee', 'annulee'])->default('planifiee');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meetings');

        Schema::create('meetings', function (Blueprint $table) {
            $table->id();
            $table->string('titre');
            $table->text('description')->nullable();
            $table->date('date');
            $table->time('heure')->nullable();
            $table->string('lieu')->nullable();
            $table->foreignId('organisateur_id')->constrained('employes')->cascadeOnDelete();
            $table->enum('statut', ['planifiee', 'terminee', 'annulee'])->default('planifiee');
            $table->timestamps();
        });
    }
};
