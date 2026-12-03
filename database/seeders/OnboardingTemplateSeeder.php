<?php

namespace Database\Seeders;

use App\Models\OnboardingTemplate;
use Illuminate\Database\Seeder;

class OnboardingTemplateSeeder extends Seeder
{
    public function run(): void
    {
        OnboardingTemplate::firstOrCreate(
            ['titre' => 'Onboarding Standard'],
            [
                'description' => "Processus d'intégration standard pour les nouveaux employés",
                'departement' => null,
                'etapes' => [
                    ['titre' => 'Accueil et remise des documents', 'description' => "Remise du contrat, badge d'accès, et documents administratifs", 'duree_jours' => 1],
                    ['titre' => 'Installation poste de travail', 'description' => 'Configuration du matériel informatique, téléphone, et accès réseau', 'duree_jours' => 1],
                    ['titre' => 'Présentation équipe', 'description' => "Rencontre avec l'équipe et les principaux interlocuteurs", 'duree_jours' => 1],
                    ['titre' => "Formation outils internes", 'description' => "Prise en main des outils de travail (ERP, messagerie, etc.)", 'duree_jours' => 3],
                    ['titre' => "Briefing culture d'entreprise", 'description' => "Présentation des valeurs, politique RH et règlement intérieur", 'duree_jours' => 1],
                    ['titre' => "Évaluation à 30 jours", 'description' => "Point avec le manager sur l'intégration et les premiers objectifs", 'duree_jours' => 1],
                ],
                'est_actif' => true,
            ]
        );

        OnboardingTemplate::firstOrCreate(
            ['titre' => 'Onboarding Technique'],
            [
                'description' => "Processus d'intégration pour les profils techniques (développeurs, ingénieurs)",
                'departement' => null,
                'etapes' => [
                    ['titre' => 'Accueil et documents', 'description' => "Remise des documents et badge d'accès", 'duree_jours' => 1],
                    ['titre' => 'Setup environnement technique', 'description' => 'Configuration IDE, repositories, accès serveurs', 'duree_jours' => 2],
                    ['titre' => "Présentation architecture", 'description' => "Overview de l'architecture technique et des projets en cours", 'duree_jours' => 1],
                    ['titre' => 'Formation outils DevOps', 'description' => 'CI/CD, Docker, monitoring', 'duree_jours' => 2],
                    ['titre' => "Première mission", 'description' => "Mise en situation sur un ticket réel avec mentor", 'duree_jours' => 5],
                    ['titre' => "Revue à 30 jours", 'description' => "Point technique et ajustements", 'duree_jours' => 1],
                ],
                'est_actif' => true,
            ]
        );
    }
}
