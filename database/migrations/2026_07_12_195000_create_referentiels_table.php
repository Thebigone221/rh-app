<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('referentiels', function (Blueprint $table) {
            $table->id();
            $table->string('type');
            $table->string('code');
            $table->string('libelle');
            $table->timestamps();

            $table->unique(['type', 'code']);
        });

        DB::table('referentiels')->insert([
            // Types de contrat
            ['type' => 'types_contrat', 'code' => 'CDI', 'libelle' => 'Contrat à durée indéterminée'],
            ['type' => 'types_contrat', 'code' => 'CDD', 'libelle' => 'Contrat à durée déterminée'],
            ['type' => 'types_contrat', 'code' => 'Stage', 'libelle' => 'Stage'],
            ['type' => 'types_contrat', 'code' => 'Freelance', 'libelle' => 'Freelance / Prestation'],
            // Types de congé
            ['type' => 'types_conge', 'code' => 'annuel', 'libelle' => 'Congé annuel'],
            ['type' => 'types_conge', 'code' => 'maladie', 'libelle' => 'Congé maladie'],
            ['type' => 'types_conge', 'code' => 'maternite', 'libelle' => 'Congé maternité'],
            ['type' => 'types_conge', 'code' => 'exceptionnel', 'libelle' => 'Congé exceptionnel'],
            ['type' => 'types_conge', 'code' => 'sans_solde', 'libelle' => 'Congé sans solde'],
            // Motifs de départ
            ['type' => 'motifs_depart', 'code' => 'demission', 'libelle' => 'Démission'],
            ['type' => 'motifs_depart', 'code' => 'licenciement', 'libelle' => 'Licenciement'],
            ['type' => 'motifs_depart', 'code' => 'retraite', 'libelle' => 'Départ à la retraite'],
            ['type' => 'motifs_depart', 'code' => 'fin_contrat', 'libelle' => 'Fin de contrat'],
            ['type' => 'motifs_depart', 'code' => 'mutation', 'libelle' => 'Mutation interne'],
            // Catégories
            ['type' => 'categories', 'code' => 'cadre', 'libelle' => 'Cadre'],
            ['type' => 'categories', 'code' => 'non_cadre', 'libelle' => 'Non-cadre'],
            ['type' => 'categories', 'code' => 'technicien', 'libelle' => 'Technicien'],
            ['type' => 'categories', 'code' => 'ouvrier', 'libelle' => 'Ouvrier'],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('referentiels');
    }
};
