<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('objectifs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employe_id')->constrained()->cascadeOnDelete();
            $table->string('titre');
            $table->text('description')->nullable();
            $table->string('categorie')->default('performance');
            $table->date('date_debut');
            $table->date('date_fin')->nullable();
            $table->string('statut')->default('en_cours');
            $table->integer('progression')->default(0);
            $table->unsignedBigInteger('cree_par')->nullable();
            $table->timestamps();

            $table->foreign('cree_par')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('objectifs');
    }
};
