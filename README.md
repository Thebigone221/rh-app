# RH Sonatel

RH Sonatel est une application web de gestion des ressources humaines. Elle centralise les données des employés et accompagne leur parcours dans l'entreprise, de leur recrutement et intégration jusqu'au suivi de leur carrière.

L'application comprend une interface web, une API sécurisée et un service IA optionnel.

## Fonctionnalités

- **Employés et organisation** : profils, départements, postes, contrats et organigramme.
- **Congés et absences** : demandes, approbations, suivi des soldes et notifications.
- **Recrutement** : offres, candidatures et suivi des candidats.
- **Développement** : évaluations, cycles, objectifs (OKR), compétences et formations.
- **Vie de l'entreprise** : onboarding/offboarding, communications, réunions, tâches et enquêtes.
- **Documents et paie** : gestion documentaire et consultation des bulletins de paie.
- **Pilotage** : tableaux de bord, analytics et journaux d'audit.
- **IA RH** : assistant conversationnel, analyse de CV et prédictions de turnover et de performance.
- **Notifications** : notifications dans l'application, avec prise en charge du courriel et du temps réel.

L'accès aux données est contrôlé par rôle : **Admin**, **RH**, **Manager** et **Employé**. Les permissions et le périmètre des données disponibles dépendent du rôle de la personne connectée.

## Technologies

| Composant | Technologies |
| --- | --- |
| API et logique métier | PHP 8.3+, Laravel, Sanctum |
| Interface web | Vue 3, TypeScript, Vite, Pinia |
| Données | SQLite par défaut en local; MySQL également pris en charge |
| Permissions | Spatie Laravel Permission |
| IA | Service Python/FastAPI distinct, avec modèles et fonctions RH |
| Tests backend | PHPUnit |

## Prérequis

Pour le développement local :

- PHP 8.3 ou plus récent et Composer
- Node.js 22.18+ (ou 24.12+) et npm
- L'extension SQLite de PHP pour la configuration locale par défaut

Docker Compose est une alternative pour lancer l'application avec MySQL, Redis et les services conteneurisés.

## Démarrage local

Les commandes ci-dessous sont prévues pour PowerShell. À la racine du dépôt :

1. Installer les dépendances PHP et créer le fichier d'environnement si nécessaire :

   ```powershell
   composer install
   if (-not (Test-Path .env)) { Copy-Item .env.example .env }
   php artisan key:generate
   ```

2. Vérifier que `database/database.sqlite` existe. Si nécessaire, le créer :

   ```powershell
   if (-not (Test-Path database/database.sqlite)) {
       New-Item -ItemType File -Path database/database.sqlite | Out-Null
   }
   ```

   La configuration `.env.example` utilise SQLite. Si vous choisissez une autre base de données, configurez ses paramètres `DB_*` dans `.env` avant les migrations.

3. Créer les tables et, facultativement, charger les données prévues par les seeders :

   ```powershell
   php artisan migrate
   # Facultatif : php artisan db:seed
   ```

4. Installer les dépendances du frontend :

   ```powershell
   Set-Location frontend
   npm install
   ```

5. Démarrer le backend dans un terminal, à la racine du dépôt :

   ```powershell
   php artisan serve --host=127.0.0.1 --port=8000
   ```

6. Démarrer le frontend dans un autre terminal :

   ```powershell
   Set-Location frontend
   npm run dev
   ```

   Ouvrir l'adresse affichée par Vite, généralement [http://localhost:5174](http://localhost:5174). Le serveur de développement transmet les requêtes `/api`, `/sanctum` et `/storage` au backend local sur le port 8000.

### Service IA (facultatif)

Le service IA Python peut être lancé séparément. Depuis la racine du dépôt :

```powershell
python -m venv .venv
.\.venv\Scripts\Activate.ps1
python -m pip install -r ia-service/requirements.txt
python -m uvicorn app:app --app-dir ia-service --reload --host 127.0.0.1 --port 8001
```

Le point de contrôle du service est disponible à [http://127.0.0.1:8001/health](http://127.0.0.1:8001/health). La connexion entre Laravel et ce service doit être configurée selon l'environnement de déploiement.

### Démarrage avec Docker Compose

À la racine du dépôt, Docker Compose peut lancer la pile conteneurisée :

```powershell
docker compose up --build
```

Le frontend est exposé sur le port **3000**, l'API Laravel sur le port **8000** et le service IA sur le port **8001**. MySQL et Redis sont également lancés par Compose.

## Tests et build

Depuis la racine du dépôt, lancer les tests backend :

```powershell
php artisan test
```

Vérifier le frontend :

```powershell
Set-Location frontend
npm run type-check
npm run build-only
```

## Structure du dépôt

```text
app/          API, modèles, notifications et services Laravel
database/     migrations, factories et seeders
routes/       routes HTTP et canaux de diffusion
frontend/     application Vue 3 et ses ressources
ia-service/   API Python pour les fonctions IA RH
resources/    vues Blade pour les courriels et documents PDF
tests/        tests backend
docs/         documentation fonctionnelle et diagrammes
```

## Configuration et sécurité

Les paramètres propres à l'environnement (clés API, accès aux bases de données, courriel, diffusion temps réel et notifications push) doivent être configurés dans `.env` ou dans l'environnement de déploiement. Ne publiez jamais ce fichier ni de véritables secrets dans le dépôt.

Pour modifier les rôles, les accès ou les modules, consultez les routes de l'API dans `routes/api.php` et la documentation fonctionnelle dans `docs/FONCTIONNALITES.md`.
