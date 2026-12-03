# RH Sonatel — Application SaaS RH

## 1. Vision

Application SaaS RH complète couvrant la gestion du cycle de vie employé : recrutement, onboarding, contrats, congés, paie, évaluations, formations, carrière, communication interne, et analytics — le tout avec contrôle d'accès par rôles (Admin, RH, Manager, Employé).

---

## 2. Architecture Technique

| Couche | Stack |
|--------|-------|
| Backend | Laravel 11 + Sanctum (SPA auth) |
| Frontend | Vue 3 + TypeScript + Vite + Pinia |
| Auth | Sanctum (session cookie), SPA |
| Rôles | Spatie Permission (Admin, RH, Manager, Employe) |
| Base de données | MySQL (40 migrations) |
| IA | Gemini 2.0 Flash (fallback rule-based) |
| Notifications | Database + Mail |
| Planification | Laravel Schedule (console commands) |
| Frontend port | 5175 |

## 3. Entités et Relations

```
User (1) ——— (1) Employé (n) ——— (1) Département
                  │
           ┌──────┼──────────┬──────────────┬──────────┬────────┐
         Contrat Conge  Evaluation  BulletinPaie  Document  Tache
                  │                              │
           ┌──────┴──────┐               Formation (pivot)
      CongeBalance   Reconnaissance
                  │
             Feedback
                  │
               PulseResponse
                  │
                  Skill (pivot)
```

### Modèle central : **Employe** (97 lignes, 11 relations)
- Lié à `User` (1:1, optionnel)
- Lié à `Departement` (N:1)
- Lié à `Manager` (User, N:1)
- Possède `Contrats`, `Conges`, `Evaluations`, `Bulletins`, `Documents`, `Taches`, `Reconnaissances`, `Feedbacks`
- Skills via pivot `employe_skill` (avec niveau, certifié)
- Formations via pivot `formation_employe` (avec statut, note)

---

## 4. Contrôle d'Accès (Middleware `RoleMiddleware`)

| Rôle | Périmètre |
|------|-----------|
| **Admin** | Tout : CRUD users, sécurité, analytics, suppression, exports |
| **RH** | Gestion employés, congés, contrats, évaluations, formations, recrutement, exports, analytics |
| **Manager** | Données de son équipe uniquement (employés, congés, évaluations) |
| **Employe** | Ses propres données (profil, congés, bulletins, évaluations, tâches) |

Règles :
- Un utilisateur **ne peut pas approuver/refuser son propre congé**
- Un Manager ne voit que les employés dont il est `manager_id`
- Un Employé ne voit que ses propres données (filtering dans chaque controller)

---

## 5. Modules Fonctionnels

### 5.1 Authentification & Profil (`AuthController`)
- **Login / Register** (throttled)
- **Logout** (révocation session Sanctum)
- **Profil** : GET/PUT `/user`, upload avatar, changement mot de passe
- **Préférences notifications** : PUT `/user/notifications` (stockage JSON)

### 5.2 Gestion des Utilisateurs (`AdminUserController`) — Admin only
- CRUD complet des comptes User
- Création avec mot de passe généré ou personnalisé
- Reset password individuel
- Toggle statut (Actif/Inactif via `email_verified_at`)
- Protection : Admin ne peut pas se supprimer/desactiver/reset lui-même

### 5.3 Employés (`EmployeController`) — Admin/RH/Manager
- CRUD complet avec filtrage par rôle (Manager voit son équipe)
- Fiche employé détaillée (infos perso, poste, département, compétences, langues)
- Évaluation directe depuis la fiche (storeEvaluation)
- Invitation email (création User + envoi mot de passe)
- Export CSV/PDF individuel ou liste
- Statuts : actif, conge, suspendu, termine

### 5.4 Contrats (`ContratController`) — Admin/RH/Manager
- CRUD par employé
- Types validés : CDI, CDD, Stage, Freelance
- Durée, salaire
- Référentiel des types via `Referentiel`

### 5.5 Congés (`CongeController`) — Tous (scoping par rôle)
- **Types** : annuel, maladie, maternite, exceptionnel, sans_solde
- **Soumission** : auto-notification `CongeSoumis` au manager/RH
- **Approbation/Refus** (updateStatus) : 
  - Vérifie que l'approbateur n'est pas le demandeur
  - Vérifie que le statut a changé (évite double consommation)
  - Consomme le solde (`CongeBalanceService::consommer`) si approuvé
  - Restitue le solde si on passe de `approuve` à `refuse`
  - Notification `CongeApprouve` / `CongeRefuse`
- **Soldes** : 
  - Annuel : 2j/mois acquis, avec bonus ancienneté (1j à 10ans → 7j à 25+)
  - Exceptionnel : 10j/an max
  - Enfant à charge : jours supplémentaires pour employées femme
- **Balance** : `CongeBalance` (employe_id, acquis, pris, reportés, exceptionnel, enfant)
- Commandes planifiées :
  - `conge:acquerir` → 1er du mois à 00:00 (acquisition mensuelle)
  - `conge:notifier-fin` → chaque jour à 08:00 (alerte J-2 avant fin)

### 5.6 Évaluations de Performance
- **`EvaluationListController`** : liste globale, CRUD
- **`EmployeController::storeEvaluation`** : évaluation rapide depuis fiche
- **`EvaluationCycleController`** : cycles d'évaluation (annuel, semestriel, trimestriel)
- Score : 0–100
- Objectifs (commentaires) stockés en JSON
- Notification `EvaluationAFaire` aux évaluateurs désignés

### 5.7 Objectifs & Key Results (OKRs) — `ObjectifController`
- CRUD objectifs par employé
- Catégories, progression
- Key Results liés (avec poids, valeur cible/actuelle)
- Recalcul automatique de la progression pondérée
- Si progression ≥ 100 → statut passe à "atteint"

### 5.8 Recrutement (`RecrutementController`) — Admin/RH
- Offres d'emploi (CRUD) avec description, contrat, département, compétences requises
- Candidats (soumission, statut suivi, score matching, analyse IA)
- Analyse IA de l'offre (via Gemini) pour suggestions d'amélioration
- Mes candidatures : l'employé voit ses propres candidatures

### 5.9 IA & Prédictions (`IAController`) — Admin/RH
- **Prédiction Turnover** : calcule risque de départ basé sur ancienneté, performances, discipline
- **Prédiction Performance** : basée sur historique des scores et formations
- **Match CV** : compare CV candidat vs description offre
- **Chatbot RH** : posez des questions RH (règles internes)
- **Voice Assistant** : commande vocale
- Provider Gemini 2.0 Flash, fallback règle métier si quota dépassé

### 5.10 Documents (`DocumentController`)
- **CRUD documents** : upload fichiers (tous utilisateurs)
- **Génération PDF** : documents administratifs (contrat, attestation, etc.)
  - Route : `employes/{employe}/documents/{type}`
  - Utilise `PDFService` (via barryvdh/laravel-dompdf ou similaire)
  - Types : contrat, attestation_travail, fiche_employe, etc.
- Filtrage par catégorie
- Recherche texte sur nom/prénom employé

### 5.11 Paie (`BulletinPaieController`)
- CRUD bulletins de paie (Admin/RH)
- Consultation (tous : ses propres bulletins)
- Téléchargement PDF individuel
- Mois/année, salaire base, primes, déductions

### 5.12 Formations (`FormationController`)
- CRUD formations avec formateur, dates, durée, coût
- Inscription des employés (pivot `formation_employe`)
- Suivi statut (inscrit, en_cours, termine, abandon)
- Note de satisfaction

### 5.13 Communications (`CommunicationController`) — tous
- Création de communications avec :
  - Titre, message, type
  - **Destinataires** : multi-sélection de rôles (Admin,RH,Manager,Employe)
  - **Priorité** : haute, normale, basse
  - **Programmation** : date/heure d'envoi différé
- Liste avec badges de priorité
- Commande `communication:envoyer` (toutes les minutes) envoie les programmées
- Notification `CommunicationEnvoyee` aux rôles ciblés

### 5.14 Feedback Continu (`FeedbackController`) — Admin/RH/Manager
- Feedback avec note, message, type (positif, constructif, reconnaissance)
- Statistiques par employé
- Modèle : `Feedbacks` (table personnalisée `feedbacks`)

### 5.15 Reconnaissance Peer-to-Peer (`ReconnaissanceController`) — tous
- Envoi de reconnaissance entre collègues
- Badges prédéfinis
- Pas de modération (tous les utilisateurs authentifiés)

### 5.16 Pulse Surveys (`PulseSurveyController`) — tous
- Création de sondages rapides (Admin/RH)
- Questions JSON
- Réponses anonymes par employé
- Résultats consolidés

### 5.17 Skills (`SkillController`) — Admin/RH
- CRUD compétences (nom, catégorie, description)
- Attachement aux employés avec niveau (1-5) et certification
- Catégories : technique, management, linguistique, etc.

### 5.18 Talents & Career Plans (`TalentController`) — Admin/RH
- Identification des talents (index)
- Plans de carrière : poste actuel → poste cible, objectifs, statut
- Suivi de progression

### 5.19 Enquêtes (`EnqueteController`) — Admin/RH
- Sondages RH (climat social, satisfaction)
- Type, dates, statut

### 5.20 Discipline (`DisciplineController`) — tous
- Enregistrement des incidents disciplinaires
- Types (avertissement, blâme, mise à pied, licenciement)
- Sanction, motif, date

### 5.21 Tâches (`TacheController`) — tous
- CRUD tâches avec assignation à un employé
- Priorité, date échéance
- Changement de statut

### 5.22 Calendrier (`CalendarController`) — tous
- Vue unifiée des événements :
  - Conges (approuvés)
  - Evaluations planifiées
  - Formations
  - Objectifs avec dates
  - Tâches avec échéance
- Filtrage par rôle

### 5.23 Présences (`AttendanceController`) — tous
- Vue des présences du jour
- Statuts : present, absent, conge
- Stats globales

### 5.24 Départements (`DepartementController`) — Admin/RH
- CRUD départements avec responsable
- Organigramme hiérarchique

### 5.25 Référentiels (`ReferentielController`) — Admin/RH
- Tables de référence génériques (type de contrat, type de document, etc.)
- CRUD par type

### 5.26 Postes (`PositionController`) — Admin/RH
- Définition des postes dans l'organigramme

### 5.27 Onboarding / Offboarding
- **OnboardingTemplate** : templates d'intégration (étapes, département)
- **Onboarding** : suivi d'intégration par employé (progression, étapes)
- **Offboarding** : suivi de départ (type, étapes, documents rendus)

### 5.28 Signatures Électroniques (`SignatureController`)
- Signature stockée (image data)
- Demandes de signature (titre, fichier, signataire)
- Signer / Refuser une demande
- Suivi des demandes

### 5.29 Rapports & Exports (`RapportController`) — Admin/RH/Manager
- Rapports : employés, performance, turnover, congés
- Export CSV liste employés
- Export PDF fiche individuelle et liste

### 5.30 Analytics (`AnalyticsController`) — Admin/RH
- Stats globales : total employés, actifs, congés en attente, bulletins, évaluations
- Performances moyennes par département
- Total prédictions IA

### 5.31 Tableau de Bord (`DashboardController`) — tous
- Dashboard personnalisé par rôle :
  - **Admin** : stats globales, derniers inscrits, congés en attente, alertes sécurité
  - **Manager** : stats équipe, congés en attente, évaluations à faire
  - **Employé** : prochain congé, solde, notifications récentes, tâches

### 5.32 Audit Logs (`AuditLogController`) — Admin/RH
- Traçabilité de toutes les actions CRUD (created, updated, deleted)
- Filtres : action, model_type, model_id, user_id
- Pagination (50 par défaut)

### 5.33 Sécurité (`SecurityController`) — Admin/RH
- Historique des connexions (sessions)
- Sessions actives
- Révocation de session
- Politique de mot de passe (min_length, uppercase, lowercase, numbers, special, max_age)

### 5.34 Notifications (`NotificationController`) — tous
- Liste des notifications (database)
- Compteur non lues
- Marquage lecture individuelle / tout marquer lu

---

## 6. Règles Métier Transverses

| Règle | Détail |
|-------|--------|
| **Auto-approbation impossible** | Un employé ne peut pas valider son propre congé, évaluation, etc. |
| **Filtrage Manager** | Manager ne voit que les employés avec `manager_id = son user_id` |
| **Filtrage Employé** | L'employé ne voit que ses propres données |
| **Statuts Congé** | en_attente → approuve / refuse (pas de retour en arrière vers en_attente) |
| **Double consommation** | `updateStatus` vérifie que le statut a changé avant d'agir |
| **Remboursement conditionnel** | Ne restitue le solde que si l'ancien statut était `approuve` |
| **Programmation communication** | Les communications non programmées (`date_envoi = null`) sont envoyées immédiatement |
| **Acquisition mensuelle** | 2j/mois le 1er, bonus anniversaire d'ancienneté |
| **Protection Admin** | Le compte Admin ne peut pas être supprimé, désactivé ou reset |
| **Accès Feedbacks** | Uniquement Admin, RH, Manager (pas les Employés) |

---

## 7. Commandes Planifiées (Laravel Schedule)

| Commande | Signature | Fréquence | Action |
|----------|-----------|-----------|--------|
| `CongeAcquerir` | `conge:acquerir` | 1er du mois 00:00 | Ajoute 2j de congé aux employés actifs (+ bonus ancienneté) |
| `CongeNotifierFin` | `conge:notifier-fin` | Quotidien 08:00 | Notifie les employés dont le congé se termine dans 2 jours |
| `CommunicationEnvoyer` | `communication:envoyer` | Toutes les minutes | Envoie les communications programmées dont l'heure est arrivée |
| Nettoyage | `sanctum:prune-expired` | Quotidien | Purge les tokens Sanctum expirés |

---

## 8. Notifications (Database + Mail)

| Notification | Déclencheur | Canaux | Destinataire |
|-------------|-------------|--------|--------------|
| `CongeSoumis` | Nouvelle demande de congé | database, mail | Manager/RH de l'employé |
| `CongeApprouve` | Congé approuvé | database, mail | Demandeur |
| `CongeRefuse` | Congé refusé | database, mail | Demandeur |
| `CongeFinProche` | J-2 avant fin de congé | database | Employé concerné |
| `CommunicationEnvoyee` | Communication publiée | database | Rôles ciblés |
| `EmployeInvite` | Invitation RH | mail | Nouvel employé |
| `EvaluationAFaire` | Évaluation assignée | database, mail | Évaluateur désigné |

---

## 9. Routes Frontend (53 vues, 54 routes)

```
/ → /dashboard
/login /register
/dashboard                        # Tableau de bord personnalisé par rôle
/calendar                         # Calendrier unifié (congés, évaluations, tâches, formations)
/employes                         # Liste employés (+ CRUD, détail, évaluations)
/conges                           # Gestion congés (+ formulaire, solde)
/attendance                       # Présences du jour
/performance                      # Évaluations de performance
/talent-management                # Talents et plans de carrière
/surveys                          # Pulse surveys
/tasks                            # Tâches
/bulletins                        # Bulletins de paie
/documents                        # Documents (upload + PDF générés)
/formations                       # Formations
/departements /organigramme       # Structure organisationnelle
/services /positions              # Services et postes
/reference-tables                 # Tables de références
/contracts /discipline            # Contrats et discipline
/communication                    # Communications internes
/offres /applications             # Recrutement (offres + candidatures)
/my-applications                  # Mes candidatures (Employé)
/analytics /ia-dashboard          # Analytics & IA Dashboard
/ia-chat /recruteur-ia            # Chatbot RH + Recruteur IA
/voice-assistant                  # Assistant vocal
/settings /security               # Configuration + Sécurité (Admin)
/admin/users                      # Gestion utilisateurs (Admin)
/profile                          # Profil personnel
/notifications                    # Centre notifications
/audit-logs                       # Journal d'audit
/onboarding-templates /onboardings /offboardings   # Parcours employé
/evaluation-cycles                # Cycles d'évaluation
/objectifs                        # OKRs
/signatures                       # Signatures électroniques
/reconnaissance                   # Reconnaissance peer-to-peer
/skills                           # Compétences
/feedback                         # Feedback continu
```

---

## 10. Schéma de Données (40 migrations)

**Tables principales (22)** :
`users`, `departements`, `employes`, `contrats`, `conges`, `conge_balances`, `offres_recrutement`, `candidats`, `evaluations`, `bulletins_de_paie`, `predictions_ia`, `formations`, `objectifs`, `key_results`, `documents`, `communications`, `disciplines`, `taches`, `career_plans`, `enquetes`, `feedbacks`, `referentiels`

**Tables pivot (3)** : `formation_employe`, `employe_skill`, `role_has_permissions` (Spatie)

**Tables support (SL)** : `audit_logs`, `signatures`, `demande_signatures`, `onboarding_templates`, `onboardings`, `offboardings`, `evaluation_cycles`, `pulse_surveys`, `pulse_responses`, `reconnaissances`, `skills`, `sessions`, `personal_access_tokens`, `notifications`, `cache`, `jobs`

---

## 11. Pistes d'Évolution

1. **Module avis d'imposition** (déclaration annuelle)
2. **Messagerie instantanée** (chat interne)
3. **Gestion des congés avancée** (validation hiérarchique multiple)
4. **Synchronisation Outlook/Google Calendar** pour les congés
5. **Workflow builder** (approbations personnalisées)
6. **Import massif Excel** (employees, contrats)
7. **Module temps & activité** (timesheets, pointage)
8. **Marketplace de formations** (catalogue externe)
9. **SIRH / DSN** export légal
10. **Tableau de bord RH temps réel** avec métriques clés
11. **API REST publique** pour intégration avec d'autres systèmes
12. **Application mobile** (PWA ou native)
13. **Gestion des tickets RH** (assistance)
14. **Calcul automatique des indemnités** (congés, préavis)
15. **Gestion des visites médicales et documents légaux**
