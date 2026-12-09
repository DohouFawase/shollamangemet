# Espaces élève et parent

## Identité et établissement

- `users` est le compte d'authentification global. Sanctum stocke uniquement le hash des jetons dans `personal_access_tokens`.
- `students` est l'identité scolaire permanente. `student_profiles` relie au plus un compte utilisateur à un dossier élève, dans chaque sens.
- `enrollments` conserve les passages d'un élève dans plusieurs écoles. Une inscription terminée ou transférée reste dans la base et ne donne plus accès au portail de cette école.
- `school_student_identifiers` porte l'identifiant scolaire, avec unicité `(school_id, identifier)`. Il est distinct de l'e-mail et du téléphone.
- L'école est résolue depuis `{slug}.{SCHOOL_TENANT_BASE_DOMAIN}` avant la connexion. Exemple local : `academy.localhost`.

## Connexion et sessions élève

- `POST /api/v1/student/login` sur le sous-domaine accepte `identifier` et `password`. L'identifiant est l'e-mail ou l'identifiant scolaire selon les paramètres de l'école.
- Les erreurs de connexion ont une réponse générique; les tentatives sont limitées et journalisées sans conserver l'identifiant en clair.
- Un mot de passe provisoire est haché par le cast Laravel `hashed`; l'API de création élève ne le renvoie qu'une fois. Si la politique de l'école l'exige, les autres routes du portail restent bloquées jusqu'à `PUT /api/v1/student/password`.
- `GET /api/v1/student/sessions`, `DELETE /api/v1/student/sessions/{tokenId}` et `POST /api/v1/student/logout` permettent de consulter et révoquer les jetons de l'utilisateur.
- Le flux JWT historique reste actif sur les routes historiques; les nouvelles routes élève et parent utilisent Sanctum.

## Paramètres par école

`PATCH /api/v1/schools/{school}/auth-settings`, réservé à un compte ayant `schools.update`, accepte :

- `student_identifier_login_enabled`
- `student_email_login_enabled`
- `student_accounts_enabled`
- `temporary_password_change_required`
- `homework_submissions_enabled`

Les valeurs se trouvent dans `school_auth_settings`, une ligne par école.

## Espace élève

Sous le sous-domaine, l'API propose le tableau de bord, le profil, les notes, les bulletins et leurs téléchargements, les présences, l'emploi du temps publié, les devoirs, la remise de devoirs, les documents téléchargeables, les notifications, le changement de mot de passe et la gestion de sessions. Les requêtes sont construites depuis le `StudentProfile` du compte connecté et une inscription active dans l'école courante; aucun identifiant d'élève n'est accepté pour sélectionner le dossier du portail.

La remise de devoirs utilise le stockage privé `local` sous `student-submissions/`. Les applications de production doivent configurer le stockage privé et les sauvegardes appropriées.

## Liens parent-enfant et autorisations

`parent_students` conserve une relation globale parent/enfant et le type de lien familial. Les capacités `grades`, `bulletins`, `attendance`, `finance`, `homework` et `documents` sont enregistrées par relation **et par école** dans `parent_student_permissions`. Chaque changement effectif produit une ligne dans `parent_student_permission_histories` avec l'auteur, l'ancienne valeur, la nouvelle valeur et un motif éventuel.

Les routes de gestion des liens requièrent `parents.manage`. Le portail parent utilise Sanctum; chaque lecture vérifie l'identité ParentProfile, le lien actif, la permission exacte et l'inscription active de l'enfant dans le sous-domaine courant. Une révocation dans une école n'altère pas les permissions dans une autre.

## Commandes et tests

Après configuration de MySQL et de `SCHOOL_TENANT_BASE_DOMAIN` :

```sh
php artisan migrate
php artisan db:seed --class=RolesAndPermissionsSeeder
php artisan test --compact
vendor/bin/pint --dirty
```

Les tests utilisent SQLite en mémoire et couvrent les deux connexions élève, les mots de passe provisoires, les sessions, les transferts d'établissement, la suspension d'un accès d'école, les permissions parent, leur historique et leur isolation multi-école.
