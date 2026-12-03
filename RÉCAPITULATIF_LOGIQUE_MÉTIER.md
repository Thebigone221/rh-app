# Récapitulatif — Logique Métier de l'Application RH Sonatel

---

## 1. Authentification & Rôles

### Les 4 rôles

| Rôle | Description | Créé par |
|------|-------------|----------|
| **Admin** | Super-utilisateur, accès total | Seeder (`admin@sonatel.sn`) |
| **RH** | Gestion RH complète (hors admin système) | Seeder (`rh@sonatel.sn`) |
| **Manager** | Gère son équipe uniquement | Seeder (`manager@sonatel.sn`) |
| **Employé** | Accès restreint à son propre dossier | Seeder + inscription publique |

### Backend (Laravel — Spatie Permission)

La vérification se fait à deux niveaux :

1. **Middleware `role:X,Y,Z`** sur les routes API (fichier `routes/api.php`). Exemple :
   - `Route::middleware('role:Admin,RH')` → routes d'audit, onboarding, offboarding, recrutement, IA
   - `Route::middleware('role:Admin,RH,Manager')` → liste employés, cycles d'évaluation
   - `Route::middleware('auth:sanctum')` (sans rôle spécifique) → congés, notifications, bulletins

2. **Scoping manuel dans les contrôleurs** (voir section "Employés" ci-dessous). Les méthodes `show`, `index`, `store` vérifient les droits au cas par cas via :
   - `$user->hasRole('Employe')` — restreint à soi-même
   - `$user->hasRole('Manager')` — restreint à son équipe
   - `$user->hasRole('Admin')` ou `'RH'` — pas de restriction

### Frontend (Vue Router)

- Route guard `beforeEach` : vérifie `requiresAuth` + `requiresRole` dans le `meta` de chaque route
- `AppLayout.vue` : filtre les entrées de la barre latérale selon les rôles de l'utilisateur connecté
- Auth store Pinia : `fetchUser()` appelé automatiquement par le route guard à chaque rafraîchissement

### Inscription publique

Tout utilisateur peut s'inscrire via `POST /api/register`. Un compte est créé avec le rôle `Employe` par défaut. Aucune vérification d'email.

---

## 2. Gestion des Employés

### Données stockées

- Identité : `nom`, `prenom`, `email`, `telephone`, `sexe`, `date_naissance`, `nationalite`
- Professionnel : `matricule`, `poste`, `departement_id`, `type_contrat`, `date_embauche`, `statut`, `salaire_base`
- Compétences : `competences[]`, `certifications[]`, `langues[]`
- IA : `score_performance`, `score_turnover`, `derniere_evaluation`

### Scoping (qui voit qui)

| Rôle | Liste visibles | Détail |
|------|---------------|--------|
| Admin | Tous | Tous |
| RH | Tous | Tous |
| Manager | Son équipe uniquement (`manager_id`) | Son équipe uniquement |
| Employé | Lui-même | Lui-même (via `user_id`) |

### "Suppression" d'un employé

Le `destroy()` ne supprime pas la ligne en base : il passe `statut = 'termine'`. Par défaut, la liste exclut les employés `termine` pour ne pas les réafficher. C'est une désactivation logique.

### Limites actuelles

- Pas de réactivation d'un employé `termine`
- Pas d'upload de photo/avatar
- Les compétences sont une simple liste de chaînes, sans niveau associé
- Pas de gestion de l'arbre hiérarchique avancée (manager limité à un niveau)

---

## 3. Congés

### Types de congés

`annuel`, `maladie`, `maternite`, `exceptionnel`, `sans_solde`

### Workflow

```
Employé/Manager crée une demande (statut = 'en_attente')
    ↓
Notification envoyée aux RH + Admin + Manager concerné(s)
    ↓
Approbation ou refus par updateStatus()
    ↓
Si approuvé → statut employé passe à 'conge'
              → notification CongeApprouve à l'employé
Si refusé   → notification CongeRefuse à l'employé
```

### Règles métier

- **Pas d'auto-approbation** : un utilisateur ne peut pas valider sa propre demande (vérifié par `$conge->employe->user_id === $user->id`)
- Un Manager ne peut approuver/refuser que les congés des membres de son équipe
- L'Employé ne peut créer une demande que pour lui-même
- La durée (`duree`) est calculée automatiquement : `diffInDays(date_debut, date_fin) + 1`

### Limites actuelles

- Pas de solde de congés (pas de compteur annuel)

---

## 4. Recrutement

### Offres d'emploi

CRUD complet accessible à Admin et RH uniquement. Champs :
`titre`, `description`, `departement_id`, `type_contrat`, `experience_requise`, `competences_requises[]`, `salaire_propose`, `statut` (ouvert/ferme/annule)

### Candidats

- Postulation sur une offre (avec upload CV + lettre de motivation)
- Consultation de la liste des candidats par offre
- `analyzeOffre()` : endpoint déclenché mais l'analyse IA n'est pas encore implémentée côté Python

### Matching IA

- `POST /ia/match/cv` : envoie le texte du CV + description de l'offre au service Python
- Fallback aléatoire si le service IA est indisponible (`score_matching` aléatoire)

### Limites actuelles

- Pas de workflow de recrutement complet (pré-sélection → entretien → décision)
- Pas de calendrier d'entretiens
- Analyse IA basique (fallback random)

---

## 5. IA & Analytics

### Architecture

Le service IA est un micro-service Python externe (URL configurée par `IA_SERVICE_URL`, par défaut `http://127.0.0.1:8001`). Le `PredictionService` Laravel fait un appel HTTP et tombe en fallback local si le service est injoignable.

### Prédiction de Turnover

- Entrées : âge, ancienneté, salaire, département, évaluations passées
- Sortie : `score_turnover` (0-1), `facteurs_risque[]`, `recommandations[]`
- Fallback : valeur aléatoire + message "Données insuffisantes"

### Prédiction de Performance

- Entrées : évaluations antérieures, compétences
- Sortie : `score_performance_predit` (0-1), `suggestions[]`
- Fallback : score aléatoire entre 50-100%

### Matching CV

- Entrées : texte du CV, description de l'offre, compétences requises
- Sortie : `score_matching` (0-1), compétences trouvées/manquantes
- Fallback : score aléatoire 40-90%

### Chatbot RH

- Endpoint conversationnel : `POST /ia/chatbot`
- Fallback : message "service indisponible"

### Dashboard Analytics

- Agrège : total employés, actifs, en congé, turnover moyen, performance moyenne, employés à risque
- Liste des 10 prédictions récentes
- Fallback : données vides

### Limites actuelles

- Service Python non développé → tout est en fallback aléatoire
- Prédictions non persistées dans un modèle ML
- `niveau_confidence` est un `rand(70,95)%` fixe
- Pas de ré-entraînement possible

---

## 6. Bulletins de Paie

### Création

- Réservé à Admin et RH
- Champs : `employe_id`, `mois`, `annee`, `salaire_base`, `primes[]`, `deductions[]`, `net_a_payer`, `date_generation`
- Statuts : `genere` → `envoye` → `paye`

### Consultation

| Rôle | Accès |
|------|-------|
| Admin/RH | Tous les bulletins |
| Manager | Bulletins de son équipe uniquement |
| Employé | Ses propres bulletins uniquement |

### Notification

À la création d'un bulletin, l'employé reçoit une notification `BulletinDisponible`.

### Limites actuelles

- Pas de génération PDF automatique du bulletin (le champ `pdf_path` existe mais n'est pas rempli)
- Pas de calcul automatique des charges sociales/impôts
- Les primes et déductions sont des tableaux libres, sans validation de structure

---

## 7. Notifications

### Canaux

- **In-app** : notifications Laravel stockées en base (`notifications` table), lues via `GET /api/notifications`
- **Email** : templates Blade pour chaque type de notification (expéditeur générique)

### Événements notifiés

| Événement | Notification | Destinataires |
|-----------|-------------|---------------|
| Demande de congé soumise | `CongeSoumis` | Admin + RH + Manager concerné |
| Congé approuvé | `CongeApprouve` | L'employé demandeur |
| Congé refusé | `CongeRefuse` | L'employé demandeur |
| Évaluation à faire | `EvaluationAFaire` | L'employé concerné |
| Bulletin disponible | `BulletinDisponible` | L'employé concerné |

### Endpoints frontend

- `GET /notifications` — liste paginée des notifications
- `GET /notifications/unread-count` — compteur non lues (pour le badge)
- `PUT /notifications/{id}/read` — marquer comme lue
- `PUT /notifications/read-all` — tout marquer comme lu

### Limites actuelles

- Pas de notifications push temps réel (WebSocket/Pusher)
- Pas de préférences de notification par canal

---

## 8. Journal d'Audit

### Ce qui est tracé

Toutes les actions CRUD sur les modules suivants :
- Employés (création, modification, désactivation)
- Congés (création, modification, validation/refus)
- Offres de recrutement
- Candidats
- Bulletins de paie
- Onboarding/Offboarding
- Cycles d'évaluation
- Documents PDF générés

### Structure d'une entrée

`user_id`, `action` (created/updated/deleted), `model_type`, `model_id`, `old_values`, `new_values`, `ip_address`, `user_agent`

### Consultation

- Réservé aux rôles Admin et RH
- Filtrage par action, model_type, model_id, user_id
- Tri par date décroissante

### Limites actuelles

- Pas de rétention/configurable (pas de purge automatique)
- Pas d'export CSV/PDF du journal

---

## 9. Onboarding / Offboarding

### Onboarding

1. **Templates** : CRUD de modèles d'onboarding contenant des `etapes[]` (titre, description, durée en jours). Filtrables par département.
2. **Onboarding** : Créé pour un employé, avec ou sans template associé. Si un template est choisi, ses étapes sont copiées automatiquement.
   - Statuts : `en_attente`, `en_cours`, `termine`, `annule`
   - La progression est un tableau JSON libre

### Offboarding

- Créé pour un employé qui quitte l'entreprise
- Champs : type (démission, licenciement, retraite...), étapes, progression, documents rendus, motif
- Mêmes statuts que l'onboarding

### Limites actuelles

- Pas de checklist automatique (les étapes sont descriptives, pas de cases à cocher avec validation)
- Pas de déclenchement automatique (ex : offboarding automatique quand statut = termine)
- Progression manuelle (tableau JSON libre, pas de % calculé)

---

## 10. Cycles d'Évaluation

### Définition

Un cycle d'évaluation est une campagne :
- `titre`, `description`, `type` (trimestriel/semestriel/annuel)
- `date_debut`, `date_fin`, `statut` (planifie/en_cours/termine/annule)
- Créé par un Admin ou RH

### Fonctionnement

- Les évaluations individuelles sont liées à un cycle via `cycle_id`
- Un cycle peut contenir plusieurs évaluations (une par employé)
- Consultation des employés d'un cycle : `GET /evaluation-cycles/{id}/employees`

### Évaluations individuelles

Créées via `POST /employes/{employe}/evaluation` par un Admin, RH ou Manager :
- `date`, `objectifs[]`, `commentaires`, `score` (0-100)
- Met à jour `score_performance` et `derniere_evaluation` de l'employé
- Déclenche une notification `EvaluationAFaire` à l'employé

### Limites actuelles

- Pas d'auto-évaluation (seulement évaluation par le manager)
- Pas de workflow d'approbation de l'évaluation
- Pas de grille d'évaluation standardisée
- Les objectifs sont un tableau libre

---

## 11. Documents Administratifs

### Documents générables (PDF)

9 types de documents, générés via des templates Blade + Barryvdh/Dompdf :

| Document | Motif requis ? | Champs supplémentaires |
|----------|---------------|----------------------|
| Contrat de Travail | Non | — |
| Attestation de Travail | Non | — |
| Certificat d'Emploi | Non | — |
| Lettre d'Embauche | Non | — |
| Lettre de Fin de Contrat | Oui | date_effet*, date_entretien |
| Lettre d'Avertissement | Oui | date_effet |
| Lettre de Promotion | Oui | nouveau_poste*, nouveau_salaire, date_effet |
| Lettre de Mutation | Oui | nouveau_poste*, nouveau_departement, nouveau_lieu, date_effet |
| Lettre Disciplinaire | Oui | sanction*, date_entretien, date_effet |

- Les champs marqués * sont obligatoires côté backend
- Validation conditionnelle dans `DocumentController` selon le type
- Génération avec en-tête et pied de page professionnels (logo Sonatel)
- Téléchargement direct en PDF
- Chaque génération est tracée dans le journal d'audit

### Accès

- Génération : Admin et RH uniquement
- Frontend : onglet "Documents" dans la fiche employé (visible seulement pour Admin/RH)

### Limites actuelles

- Pas de stockage des documents générés (téléchargement direct uniquement)
- Pas de signature électronique
- Pas de template personnalisable depuis l'UI

---

## Résumé des permissions (Backend)

```
PUBLIC (sans auth) :
  POST /api/login
  POST /api/register

AUTH (tous rôles) :
  GET/POST /api/logout, /api/user
  CRUD /api/conges (avec scoping Employé/Manager)
  GET /api/notifications, /api/bulletins (avec scoping)
  GET /api/departements

Admin + RH + Manager :
  GET/POST/PUT /api/employes (sauf DELETE)
  GET /api/reports/*
  GET /api/evaluation-cycles (consultation)
  GET /api/employes/{id}/evaluations

Admin + RH uniquement :
  DELETE /api/employes
  CRUD /api/offres, /api/candidats
  CRUD /api/bulletins
  GET /api/audit-logs
  CRUD /api/onboarding-templates, /api/onboardings, /api/offboardings
  CRUD /api/evaluation-cycles
  GET/POST /api/employes/{id}/documents/{type}
  GET/POST /api/ia/*
```

---

## Technologies utilisées

| Couche | Technologie |
|--------|------------|
| Backend | Laravel 12 (PHP 8.4) + SQLite |
| Auth | Sanctum (SPA, cookie-based) |
| Rôles | Spatie Laravel Permission |
| Frontend | Vue 3 + TypeScript + Pinia + Vue Router |
| UI | CSS personnalisé + Lucide Icons |
| Build | Vite 8 |
| PDF | Barryvdh/Dompdf |
| Notifications | Laravel Notification (base de données + email) |
| Service IA | Appel HTTP vers service Python (fallback local) |
