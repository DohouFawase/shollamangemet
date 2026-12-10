# SchollFollow — dossier de passation du backend

Ce document est destiné à la personne qui reprendra l'API. Il décrit l'état du dépôt au 9 décembre 2026, les tables réellement définies par les migrations, les flux déjà câblés et les limites connues. Les tables très peu structurées sont explicitement signalées : leur présence ne signifie pas que le module métier est terminé.

## 1. Périmètre du dépôt

Le dépôt ne contient actuellement que le backend Laravel dans ce répertoire. Le frontend Next.js a été retiré à la demande du propriétaire du projet. Le travail doit donc porter sur l'API REST et ses tests.

- Framework : Laravel 13.17, PHP ^8.3, PHPUnit 12.
- Base visée : MySQL partagé entre établissements. Les tests utilisent SQLite en mémoire.
- API versionnée : routes sous `/api/v1`.
- Architecture visée : modular monolith, code métier regroupé par domaine sous `app/Models/Domain`, contrôleurs API sous `app/Http/Controllers/Api/V1`.
- Identifiants : UUID pour les entités applicatives et leurs relations. Les tables techniques Laravel conservent leurs clés conventionnelles.
- Tenancy : une ligne par établissement dans la base commune; les données scolaires sont séparées par `school_id`.

## 2. Démarrage et commandes de travail

Configurer `.env` depuis `.env.example`, choisir MySQL ou SQLite et renseigner la configuration mail. La résolution des sous-domaines utilise `SCHOOL_TENANT_BASE_DOMAIN` (valeur par défaut : `localhost`).

```sh
composer install
php artisan key:generate
php artisan jwt:secret
php artisan migrate
php artisan db:seed --class=RolesAndPermissionsSeeder
php artisan route:list
php artisan test
vendor/bin/pint --dirty
```

Les migrations ont été validées dans la suite de tests SQLite. Aucune migration n'a été exécutée sur la base MySQL de développement dans le cadre de cette passation. Vérifier sauvegardes, configuration et état de la base avant de lancer les migrations sur un environnement partagé.

## 3. Authentification et tenancy

### JWT — routes historiques et administration

Le guard `api` est configuré avec tymon/jwt-auth et le modèle global `User`. Les routes historiques sont :

| Méthode | Route | Usage |
|---|---|---|
| POST | `/api/v1/register` | Inscription |
| POST | `/api/v1/login` | Connexion et émission JWT |
| POST | `/api/v1/refresh` | Renouvellement JWT |
| POST | `/api/v1/logout` | Déconnexion JWT, authentification requise |
| GET | `/api/v1/me` | Compte courant, authentification requise |
| POST | `/api/v1/password/forgot` | Démarrage de récupération |
| POST | `/api/v1/password/reset` | Réinitialisation |
| POST | `/api/v1/email/verify` | Vérification par code email |
| POST | `/api/v1/email/verification-notification` | Renvoi du code |

Ces routes et opérations scolaires d'administration utilisent le guard JWT `auth:api`. L'administration est ciblée par l'UUID d'école dans `/schools/{school}`. Le middleware `school.context` charge l'école, vérifie qu'elle est active et confirme l'adhésion active, sauf pour le Super Admin; il définit ensuite l'équipe Spatie courante.

### Sanctum — portails parent et élève

Les espaces parent et élève utilisent des jetons Sanctum bearer stockés sous forme de hash dans `personal_access_tokens`. Chaque jeton porte une capacité dédiée (`student:portal` ou `parent:portal`). L'expiration est paramétrable avec `SANCTUM_TOKEN_EXPIRATION_MINUTES`, par défaut sept jours.

Les routes de portail sont liées au domaine `{schoolSlug}.{SCHOOL_TENANT_BASE_DOMAIN}`. `school.subdomain` résout le slug, refuse les écoles inactives, définit `current_school` dans la requête et le contexte d'équipe Spatie, puis restaure le contexte après la requête.

La connexion par identifiant scolaire est limitée à l'école où cet identifiant a été attribué. La connexion e-mail vérifie également l'inscription active dans l'école courante. Les réponses de connexion invalides restent génériques; les tentatives sont limitées et enregistrées sans stocker l'identifiant en clair (empreinte HMAC).

### Isolation à conserver

- Ne jamais faire confiance à un `school_id` fourni par le client.
- Toutes les recherches et écritures tenant doivent être filtrées par l'école courante, pas seulement autorisées par le rôle.
- Pour le portail élève, dériver l'élève de `request.user()->studentProfile->student`; le client ne choisit pas son dossier.
- Pour le parent, exiger à la fois un lien parent-enfant actif, une inscription active dans l'école courante et l'autorisation précise de la ressource. Le rôle Parent seul n'accorde jamais l'accès à tous les enfants.
- Conserver les inscriptions terminées/transférées et l'identité élève lors d'un changement d'établissement.

## 4. Inventaire des tables applicatives

Les champs ci-dessous décrivent les migrations présentes. Les tables qui ne comportent actuellement que `id` et timestamps sont des squelettes à compléter avant d'y implémenter un vrai flux.

### Identité, écoles et accès

| Table | Champs et rôle |
|---|---|
| `users` | `id` UUID, `name`, `email` unique, `email_verified_at`, `password` haché, `is_active`, `must_change_password`, `remember_token`, timestamps. Compte global unique. |
| `schools` | `id` UUID, `name`, `slug` unique, `status`, timestamps. |
| `school_memberships` | `id` UUID, `user_id`, `school_id`, `status`, `joined_at`, timestamps; unicité user+school. Adhésion d'un compte à un établissement. |
| `school_auth_settings` | `school_id` PK, activation login identifiant/e-mail, activation des comptes, changement du mot de passe provisoire obligatoire, dépôt des devoirs activé, timestamps. Une ligne par école. |
| `email_verification_codes` | `id` UUID, `user_id` unique, `code_hash`, `attempts`, timestamps. Le code brut n'est pas enregistré. |
| `student_login_events` | `id` UUID, `school_id`, `user_id` nullable, `identifier_hash`, résultat, IP, user-agent, date de création. Journal des tentatives. |
| `personal_access_tokens` | Table Sanctum : id numérique, morph relation tokenable UUID, nom, hash unique du jeton, capacités, dernière utilisation, expiration, timestamps. |

### Identités scolaires, parents, inscriptions

| Table | Champs et rôle |
|---|---|
| `students` | `id` UUID, `first_name`, `last_name`, `date_of_birth`, timestamps. Identité scolaire permanente, indépendante des inscriptions. |
| `student_profiles` | `id` UUID, `user_id` unique, `student_id` unique, `status`, timestamps. Relie un compte global à un seul dossier élève. Les suppressions physiques référencées sont restreintes. |
| `school_student_identifiers` | `id` UUID, `school_id`, `student_id`, `identifier`, `is_active`, timestamps; uniques school+identifier et school+student. Identifiant de connexion propre à une école. |
| `enrollments` | `id` UUID, `school_id`, `student_id`, `academic_year_id`, `school_class_id`, `status`, `started_at`, `ended_at`, timestamps; index school+student+status. Historique des passages scolaires. |
| `parent_profiles` | `id` UUID, `user_id` unique nullable, `status`, timestamps. Profil global du parent. |
| `parent_students` | `id` UUID, `parent_profile_id`, `student_id`, `relationship_type`, `relationship_details`, `status`, `created_by_user_id`, timestamps; unicité parent+élève. Relation familiale globale. |
| `parent_student_permissions` | `id` UUID, `parent_student_id`, `school_id`, permission, `allowed`, auteur de la dernière modification, timestamps; unicité relation+école+permission. Autorisations par enfant et établissement. |
| `parent_student_permission_histories` | `id` UUID, relation, école, permission, anciennes/nouvelles valeurs, auteur, motif, `created_at`. Journal append-only des changements effectifs. La suppression physique du lien parent-enfant est restreinte afin de préserver l'historique. |

Permissions parent enregistrées : `grades`, `bulletins`, `attendance`, `finance`, `homework`, `documents`.

### Scolarité et pédagogie

| Table | Champs et rôle |
|---|---|
| `academic_years` | `id` UUID, `school_id`, `name`, `starts_on`, `ends_on`, `status`, timestamps. |
| `academic_periods` | Pour l'instant `id` UUID et timestamps seulement. Pas encore de colonnes école/année/dates. |
| `school_classes` | `id` UUID, `school_id`, `academic_year_id`, `name`, `level`, `teacher_subject_limit` (1 par défaut, `null` sans limite), timestamps. |
| `subjects` | `id` UUID, `school_id`, `name`, `code`, timestamps. |
| `evaluations` | Pour l'instant `id` UUID et timestamps seulement; aucun lien évaluation-classe-matière défini en migration. |
| `grades` | `id` UUID, `school_id`, `enrollment_id`, `evaluation_id`, `score`, `maximum_score`, `recorded_at`, timestamps. Les relations vers classe, matière, période et enseignant restent à concevoir/valider. |
| `bulletins` | `id` UUID, `school_id`, `enrollment_id`, `file_path`, `published_at`, timestamps. Accès portail limité aux bulletins publiés. |
| `attendances` | `id` UUID, `school_id`, `enrollment_id`, `status`, `occurred_at`, `note`, timestamps. Les valeurs métier de status ne sont pas contraintes par enum en base. |

### Horaires, devoirs, documents

| Table | Champs et rôle |
|---|---|
| `timetables` | `id` UUID, `school_id`, `school_class_id`, `name`, `status`, timestamps. |
| `timetable_slots` | `id` UUID, `timetable_id`, `subject_id`, `day_of_week`, `starts_at`, `ends_at`, `room`, timestamps. |
| `homework` | `id` UUID, `school_id`, `school_class_id`, `title`, `instructions`, `due_at`, `allow_submissions`, timestamps. |
| `homework_submissions` | `id` UUID, `homework_id`, `enrollment_id`, `body`, `file_path`, `status`, `submitted_at`, timestamps; unicité devoir+inscription. |
| `documents` | `id` UUID, `school_id`, `student_id` nullable, `title`, `file_path`, booléens `parent_accessible` et `student_accessible`, timestamps. Le chemin de fichier doit pointer vers un stockage privé. |

### Finance, notifications, exports

| Table | Champs et rôle |
|---|---|
| `fees` | `id` UUID, `school_id`, `school_class_id` nullable, `name`, `amount`, `currency` (défaut XOF), `due_at`, timestamps. |
| `payments` | `id` UUID, `school_id`, `reference`, `amount`, `currency`, `status`, `paid_at`, timestamps. |
| `payment_allocations` | `id` UUID, `payment_id`, `fee_id` nullable, `enrollment_id`, `amount`, timestamps. |
| `notification_preferences` | Pour l'instant `id` UUID et timestamps seulement. |
| `notifications` | Table Laravel : `id` UUID, type, morph relation notifiable UUID, `data`, `read_at`, timestamps. Le portail filtre le JSON `data.school_id`. |
| `report_exports` | Pour l'instant `id` UUID et timestamps seulement. Aucun statut, format, chemin ou demandeur n'est encore défini en migration. |

### Tables Laravel et Spatie

| Table | Rôle |
|---|---|
| `roles` | Rôles Spatie UUID, guard, nom et `school_id` nullable pour activer le périmètre Teams. |
| `permissions` | Catalogue Spatie UUID, permission et guard; unicité nom+guard. |
| `model_has_roles` | Affectations polymorphes rôle/utilisateur et `school_id` d'équipe. |
| `model_has_permissions` | Affectations polymorphes directes de permissions, avec `school_id` d'équipe. |
| `role_has_permissions` | Pivot rôles-permissions. |
| `password_reset_tokens` | Tokens de réinitialisation Laravel, identifiant e-mail. |
| `sessions` | Sessions Laravel. |
| `cache`, `cache_locks` | Cache et verrous Laravel. |
| `jobs`, `job_batches`, `failed_jobs` | Files d'attente Laravel. |
| `migrations` | Journal technique des migrations. |

Les noms exacts Spatie sont pilotés par `config/permission.php`; les colonnes polymorphes et la clé d'équipe sont UUID et `school_id`.

## 5. Relations de référence

```text
User (global)
 ├── StudentProfile (0..1) ── Student (identité permanente)
 │                              ├── SchoolStudentIdentifier (0..1 par école)
 │                              └── Enrollment (0..n, historique par école/année)
 ├── ParentProfile (0..1) ── ParentStudent (0..n) ── Student
 │                               ├── Permission (par school_id)
 │                               └── PermissionHistory (journal)
 └── SchoolMembership (0..n) ── School

Enrollment ── School / AcademicYear / SchoolClass
Enrollment ── Grades / Bulletins / Attendance / HomeworkSubmissions / PaymentAllocations
SchoolClass ── Timetables ── TimetableSlots ── Subject
```

La table `staff_profiles` était un squelette vide, sans route active ni lecture/écriture métier; elle est supprimée par la migration `2026_12_10_160000_drop_unused_staff_profiles_table`. Les profils enseignants, eux, sont rattachés à une adhésion d’école dans `teacher_profiles`.

## 6. Rôles et autorisations

Les permissions sont déclarées dans `config/school.php`; la synchronisation se fait par `SchoolRoleRegistry` et `RolesAndPermissionsSeeder`. Spatie Permission est configuré avec Teams : l'équipe active correspond à l'UUID de l'école.

Rôles prévus : Super Admin (global), School Admin, Director, Teacher, Parent, Accountant, Secretary et Student. Les rôles d'école possèdent une liste explicite de permissions. School Admin reçoit le catalogue complet de l'école. Le Super Admin est traité par le registre comme rôle global. Il ne faut ni accorder les permissions d'un rôle d'école globalement, ni supposer qu'un nom de rôle suffit à sécuriser un dossier particulier.

Les Policies existent pour la plupart des domaines (élèves, parents, inscriptions, notes, etc.), mais une Policy n'est utile que si la route et l'action l'appellent. La liaison CRUD complète de tous les modules n'est pas encore faite.

## 7. Routes réellement enregistrées

Les seules routes métier actuellement enregistrées dans `routes/v1/auth.php` portent principalement sur l'identité, les écoles, les adhésions, les comptes élèves, les inscriptions et les relations parent-enfant. Les contrôleurs de notes, présences, finance, horaires, devoirs génériques, etc. existent dans le dépôt, mais leurs routes CRUD ne sont pas ajoutées à cette définition.

### Routes JWT

Outre le bloc d'authentification listé plus haut :

| Méthodes | Route | Permission/middleware |
|---|---|---|
| GET, POST | `/api/v1/schools` | JWT; liste/création des établissements. |
| GET, POST, PATCH, DELETE | `/api/v1/schools/{school}/memberships[/{membership}]` | JWT, contexte école, `memberships.manage`. |
| POST | `/api/v1/schools/{school}/students` | JWT, contexte école, `students.manage`; crée compte et inscription initiale, renvoie le mot de passe provisoire une fois. |
| PATCH | `/api/v1/schools/{school}/students/{studentId}/account-status` | JWT, `students.manage`; active/suspend l'accès dans cette école sans supprimer l'identité. |
| GET | `/api/v1/schools/{school}/students/{studentId}/login-history` | JWT, `students.view`. |
| GET, PATCH | `/api/v1/schools/{school}/auth-settings` | JWT, `schools.update`. |
| GET, POST | `/api/v1/schools/{school}/parent-students` | JWT, `parents.manage`. |
| PATCH, DELETE | `/api/v1/schools/{school}/parent-students/{linkId}` | JWT, `parents.manage`; DELETE révoque le lien et conserve l'audit. |
| GET | `/api/v1/schools/{school}/parent-students/{linkId}/permission-history` | JWT, `parents.manage`. |
| POST, PATCH | `/api/v1/schools/{school}/enrollments[/{enrollmentId}]` | JWT, `enrollments.manage`; garde l'historique des inscriptions. |

### Routes Sanctum sur le sous-domaine de l'école

| Méthodes | Route | Accès |
|---|---|---|
| POST | `/api/v1/student/login`, `/api/v1/parent/login` | Public avec limitation de débit. |
| POST | `/api/v1/student/logout`, `/api/v1/parent/logout` | Sanctum. |
| PUT | `/api/v1/student/password` | Sanctum; autorisé même si changement initial requis. |
| GET, DELETE | `/api/v1/student/sessions[/{tokenId}]` | Sanctum; ses propres jetons uniquement. |
| GET | `/api/v1/student/login-history` | Sanctum. |
| GET | `/api/v1/student/dashboard`, `profile`, `grades`, `bulletins`, `attendance`, `timetable`, `homework`, `documents`, `notifications` | Sanctum + changement de mot de passe effectué; données du compte connecté et de l'école courante. |
| GET | `/api/v1/student/bulletins/{bulletinId}/download`, `documents/{documentId}/download` | Sanctum + contrôle de propriété et disponibilité. |
| POST | `/api/v1/student/homework/{homeworkId}/submissions` | Sanctum + inscription/classe courante + configuration autorisant les remises. |
| GET | `/api/v1/parent/children` | Sanctum; enfants liés avec droit actif dans cette école. |
| GET | `/api/v1/parent/children/{studentId}/{resource}` | Sanctum + lien, inscription et permission exacte. Ressources: grades, bulletins, attendance, finance, homework, documents. |
| GET | `/api/v1/parent/children/{studentId}/bulletins/{bulletinId}/download`, `documents/{documentId}/download` | Sanctum + autorisation correspondante. |

## 8. Modules présents et niveau d'achèvement

| Module | État constaté |
|---|---|
| Authentification historique | Routes JWT, inscription, login, refresh, logout, vérification email par code, reset password. Tester les valeurs mail et le guard en environnement cible. |
| Autorisations école | Middleware, Teams, rôles/permissions et seeder en place; plusieurs routes management câblées. |
| Élèves/compte élève | Création de compte, identifiant par école, activation/suspension par inscription, journal de login et gestion des transferts présents. |
| Portail élève | Connexion Sanctum, profil/tableau de bord et consultations reliées au schéma; dépôt devoir, sessions, historique et downloads protégés. |
| Parents/enfants | Relations, grants par école, audit/revocation, policies et lectures du portail parent présents. |
| Années/classes/matières/notes/présences | Modèles, migrations et contrôleurs existent; routes CRUD métier absentes de `routes/v1/auth.php`; certaines tables sont encore incomplètes. |
| Finance | Tables et contrôleurs existent; pas de routes CRUD métier dans le route group actuellement enregistré. |
<<<<<<< HEAD
| Emploi du temps/devoirs/documents/notifications/exports | Schémas et contrôleurs partiels; la consultation du portail est implémentée pour une partie des ressources, les API de gestion générique restent à relier. |
| Personnel administratif | Aucun module actif; la table vide `staff_profiles` est supprimée. |
| Profils enseignants | Table et API de gestion actives, liées à une adhésion d’école. |
=======
| Emploi du temps | Gestion des brouillons, créneaux et publication exposée; deux cours d’une même classe ne peuvent pas se chevaucher. Un seul emploi du temps par classe reste publié à la fois. |
| Devoirs/documents/notifications/exports | Schémas et contrôleurs partiels; la consultation du portail est implémentée pour une partie des ressources, les API de gestion générique restent à relier. |
| Profils enseignants/personnel | Tables squelettes sans champs métier ni liaison compte/école en migration. |
>>>>>>> feature/teacher-management

Les données de notes, absences, frais, paiements et documents peuvent ainsi être consultées par les portails si elles existent; le backend ne fournit pas encore toutes les API d'administration/enseignant nécessaires pour les créer et les maintenir.

## 9. Tests et preuves disponibles

Les tests de feature couvrent la connexion élève par matricule et e-mail, compte suspendu, changement de mot de passe temporaire, sessions, transferts d'établissement, paramètres d'authentification et règles parent-enfant multi-école. Le dernier état vérifié avant cette documentation était : 18 tests, 81 assertions, tous passants; Pint passait également.

Avant une livraison, compléter les tests par :

1. tests MySQL réels des contraintes et migrations, car le pipeline courant utilise SQLite;
2. tests de non-régression JWT, email, guard et rotation/révocation des jetons;
3. tests de chaque Policy sur utilisateur normal, rôles d'école et Super Admin;
4. tests de l'isolation entre écoles sur toutes les écritures, lectures, fichiers, exports et rapports;
5. tests pour empêcher plusieurs inscriptions actives contradictoires d'un même élève dans une même école;
6. tests de validation métier et transitions de statut dans chaque module;
7. tests de conservation des historiques lors de désactivation, transfert et révocation.

## 10. Priorités de reprise proposées

1. Lire les migrations et vérifier leur état dans la base cible avant toute modification.
2. Définir les invariants des inscriptions (historique, inscription active, changement d'école) et les faire respecter en DB/services.
3. Compléter le modèle des évaluations/périodes et les liens enseignant-classe-matière.
4. Relier les routes CRUD aux contrôleurs existants avec Form Requests, Resources, Policies et filtres tenant.
5. Définir un éventuel module personnel administratif avant de recréer une table dédiée.
6. Compléter le schéma et les API finance avec règles de rapprochement des paiements, sommes et remboursements.
7. Compléter notifications, préférences, files de rapports et suivi d'exports.
8. Couvrir tous les modules par tests feature et lancer une suite MySQL de CI.
9. Garder le dépôt API-only tant que le propriétaire ne demande pas la reprise d'un client frontend.

## 11. Fichiers de référence

- Routes enregistrées par ce projet : `routes/v1/auth.php`, `routes/api.php`, `bootstrap/app.php`.
- Configuration des rôles et des méthodes élève : `config/school.php`, `config/permission.php`, `config/auth.php`, `config/jwt.php`, `config/sanctum.php`.
- Migrations et schéma : `database/migrations/`.
- Modèles de domaine : `app/Models/Domain/`.
- Policies : `app/Policies/`.
- Tests de feature : `tests/Feature/`.
- Détail spécifique aux portails : `docs/architecture/student-parent-portals.md`.
