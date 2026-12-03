<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('predictions_ia', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employe_id')->constrained()->cascadeOnDelete();
            $table->enum('type_prediction', ['turnover', 'performance', 'absentisme']);
            $table->date('date_prediction');
            $table->decimal('valeur', 5, 2);
            $table->decimal('niveau_confidence', 5, 2)->nullable();
            $table->json('facteurs_risque')->nullable();
            $table->json('recommandations')->nullable();
            $table->date('date_validation')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('predictions_ia');
    }
};
