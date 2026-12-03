<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offboardings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employe_id')->constrained()->cascadeOnDelete();
            $table->string('type')->nullable();
            $table->string('statut')->default('planifie');
            $table->json('etapes')->nullable();
            $table->json('progression')->nullable();
            $table->date('date_depart')->nullable();
            $table->date('date_fin')->nullable();
            $table->text('motif')->nullable();
            $table->text('notes')->nullable();
            $table->json('documents_rendus')->nullable();
            $table->foreignId('cree_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offboardings');
    }
};
