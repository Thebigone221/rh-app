<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conge_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employe_id')->constrained()->cascadeOnDelete()->unique();
            $table->decimal('jours_acquis_annuel', 5, 1)->default(0);
            $table->decimal('jours_pris_annuel', 5, 1)->default(0);
            $table->decimal('jours_reportes', 5, 1)->default(0);
            $table->decimal('jours_exceptionnels_pris', 5, 1)->default(0);
            $table->unsignedTinyInteger('enfant_a_charge')->default(0);
            $table->date('dernier_acquis')->nullable();
            $table->unsignedSmallInteger('annee_courante')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conge_balances');
    }
};
