<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('communications', function (Blueprint $table) {
            $table->json('destinataires')->nullable()->after('type');
            $table->string('priorite')->default('normale')->after('statut');
        });

        Schema::table('communications', function (Blueprint $table) {
            $table->dateTime('date_envoi')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('communications', function (Blueprint $table) {
            $table->dropColumn('destinataires');
            $table->dropColumn('priorite');
            $table->date('date_envoi')->nullable()->change();
        });
    }
};
