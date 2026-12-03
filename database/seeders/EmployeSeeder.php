<?php

namespace Database\Seeders;

use App\Models\Departement;
use App\Models\Employe;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class EmployeSeeder extends Seeder
{
    public function run(): void
    {
        $departements = Departement::pluck('id', 'nom')->toArray();

        $employes = [
            ['prenom' => 'Fatou', 'nom' => 'Diop', 'email' => 'fatou.diop@sonatel.sn', 'departement' => 'Direction Générale', 'poste' => 'Assistante de Direction'],
            ['prenom' => 'Moussa', 'nom' => 'Fall', 'email' => 'moussa.fall@sonatel.sn', 'departement' => 'Ressources Humaines', 'poste' => 'Responsable RH'],
            ['prenom' => 'Aminata', 'nom' => 'Sow', 'email' => 'aminata.sow@sonatel.sn', 'departement' => 'Ressources Humaines', 'poste' => 'Chargée de Recrutement'],
            ['prenom' => 'Ibrahima', 'nom' => 'Ndiaye', 'email' => 'ibrahima.ndiaye@sonatel.sn', 'departement' => 'Technologies de l\'Information', 'poste' => 'Ingénieur Réseaux'],
            ['prenom' => 'Khadija', 'nom' => 'Sy', 'email' => 'khadija.sy@sonatel.sn', 'departement' => 'Technologies de l\'Information', 'poste' => 'Développeuse Full Stack'],
            ['prenom' => 'Ousmane', 'nom' => 'Gueye', 'email' => 'ousmane.gueye@sonatel.sn', 'departement' => 'Technologies de l\'Information', 'poste' => 'Administrateur Système'],
            ['prenom' => 'Mariama', 'nom' => 'Ba', 'email' => 'mariama.ba@sonatel.sn', 'departement' => 'Finance et Comptabilité', 'poste' => 'Comptable'],
            ['prenom' => 'Seydou', 'nom' => 'Diallo', 'email' => 'seydou.diallo@sonatel.sn', 'departement' => 'Finance et Comptabilité', 'poste' => 'Contrôleur de Gestion'],
            ['prenom' => 'Awa', 'nom' => 'Camara', 'email' => 'awa.camara@sonatel.sn', 'departement' => 'Marketing et Communication', 'poste' => 'Community Manager'],
            ['prenom' => 'Mamadou', 'nom' => 'Sarr', 'email' => 'mamadou.sarr@sonatel.sn', 'departement' => 'Marketing et Communication', 'poste' => 'Chef de Produit'],
            ['prenom' => 'Binta', 'nom' => 'Thiam', 'email' => 'binta.thiam@sonatel.sn', 'departement' => 'Commercial', 'poste' => 'Commerciale'],
            ['prenom' => 'Babacar', 'nom' => 'Mbaye', 'email' => 'babacar.mbaye@sonatel.sn', 'departement' => 'Commercial', 'poste' => 'Chargé des Ventes Entreprises'],
            ['prenom' => 'Rokhaya', 'nom' => 'Diagne', 'email' => 'rokhaya.diagne@sonatel.sn', 'departement' => 'Commercial', 'poste' => 'Responsable Service Client'],
            ['prenom' => 'Papa', 'nom' => 'Kane', 'email' => 'papa.kane@sonatel.sn', 'departement' => 'Juridique', 'poste' => 'Juriste'],
            ['prenom' => 'Ndeye', 'nom' => 'Sene', 'email' => 'ndeye.sene@sonatel.sn', 'departement' => 'Juridique', 'poste' => 'Conseillère Juridique'],
            ['prenom' => 'Thierno', 'nom' => 'Baldé', 'email' => 'thierno.balde@sonatel.sn', 'departement' => 'Technologies de l\'Information', 'poste' => 'Data Analyst'],
            ['prenom' => 'Aissatou', 'nom' => 'Ly', 'email' => 'aissatou.ly@sonatel.sn', 'departement' => 'Finance et Comptabilité', 'poste' => 'Auditrice Interne'],
            ['prenom' => 'Cheikh', 'nom' => 'Toure', 'email' => 'cheikh.toure@sonatel.sn', 'departement' => 'Commercial', 'poste' => 'Responsable Grands Comptes'],
            ['prenom' => 'Mame', 'nom' => 'Diouf', 'email' => 'mame.diouf@sonatel.sn', 'departement' => 'Marketing et Communication', 'poste' => 'Graphiste'],
            ['prenom' => 'Alassane', 'nom' => 'Faye', 'email' => 'alassane.faye@sonatel.sn', 'departement' => 'Ressources Humaines', 'poste' => 'Assistant RH'],
        ];

        $typeContrats = ['CDI', 'CDD', 'Stage', 'Freelance'];
        $statuts = ['actif', 'actif', 'actif', 'conge', 'actif'];
        $sexes = ['M', 'F'];
        $nationalites = ['Sénégalaise', 'Sénégalaise', 'Sénégalaise', 'Malienne', 'Ivoirienne'];

        foreach ($employes as $i => $data) {
            $user = User::firstOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['prenom'] . ' ' . $data['nom'],
                    'password' => Hash::make('password'),
                ]
            );
            $user->syncRoles(['Employe']);

            $matricule = 'EMP-' . str_pad((string)($i + 1), 4, '0', STR_PAD_LEFT);
            $dateEmbauche = now()->subMonths(rand(3, 48))->subDays(rand(0, 28));

            Employe::create([
                'user_id' => $user->id,
                'matricule' => $matricule,
                'nom' => $data['nom'],
                'prenom' => $data['prenom'],
                'email' => $data['email'],
                'telephone' => '+221 77 ' . str_pad((string)rand(100, 999), 3, '0', STR_PAD_LEFT) . ' ' . str_pad((string)rand(10, 99), 2, '0', STR_PAD_LEFT) . ' ' . str_pad((string)rand(10, 99), 2, '0', STR_PAD_LEFT),
                'date_naissance' => now()->subYears(rand(22, 55))->subDays(rand(0, 365)),
                'sexe' => $sexes[array_rand($sexes)],
                'nationalite' => $nationalites[array_rand($nationalites)],
                'adresse' => rand(1, 200) . ' Avenue ' . ['de la République', 'Cheikh Anta Diop', 'Pompidou', 'Bourguiba', 'des Ambassades', 'Seydou Nourou Tall'][array_rand([0,1,2,3,4,5])],
                'ville' => ['Dakar', 'Dakar', 'Dakar', 'Thiès', 'Saint-Louis', 'Diamniadio'][array_rand([0,1,2,3,4,5])],
                'pays' => 'Sénégal',
                'date_embauche' => $dateEmbauche,
                'statut' => $statuts[array_rand($statuts)],
                'poste' => $data['poste'],
                'departement_id' => $departements[$data['departement']],
                'salaire_base' => rand(250000, 2500000),
                'type_contrat' => $typeContrats[array_rand($typeContrats)],
                'competences' => ['PHP', 'Laravel', 'Gestion', 'Communication'],
                'langues' => ['Français', 'Wolof'],
            ]);
        }
    }
}
