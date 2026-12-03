<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bulletins_de_paie', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employe_id')->constrained('employes')->cascadeOnDelete();
            $table->integer('mois');
            $table->integer('annee');
            $table->decimal('salaire_base', 10, 2);
            $table->json('primes')->nullable();
            $table->json('deductions')->nullable();
            $table->decimal('net_a_payer', 10, 2);
            $table->string('statut')->default('genere');
            $table->string('pdf_path')->nullable();
            $table->date('date_generation');
            $table->timestamps();

            $table->unique(['employe_id', 'mois', 'annee']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bulletins_de_paie');
    }
};
