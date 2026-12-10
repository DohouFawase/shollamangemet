# Tester le module enseignant

Ce guide explique comment lancer les requêtes du module enseignant, quels comptes utiliser et comment les données enseignant sont reliées aux classes, matières et emplois du temps.

## 1. Préparer les données de démonstration

Depuis `schoolback/`, utilisez une base locale puis lancez :

```bash
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8000
```

Le seeder crée l’école `demo-school`, un enseignant de démonstration, son adhésion active, son profil, trois matières, une classe, des affectations de matières, deux créneaux d’emploi du temps et une disponibilité.

Comptes fournis :

| Compte | Identifiant | Mot de passe | Jeton |
|---|---|---|---|
| Administrateur d’école | `admin@demo-school.test` | `SchoolAdmin123!` | JWT, gestion des enseignants |
| Enseignant démo | `teacher@demo-school.test` | `Teacher123!` | JWT, consultation de ses parcours enseignant |

Le seeder affiche l’UUID de l’école. Notez-le pour les requêtes :

```bash
export API='http://127.0.0.1:8000/api/v1'
export SCHOOL_ID='UUID_AFFICHE_PAR_LE_SEEDER'
```

## 2. Se connecter

Les routes administratives du module utilisent le guard JWT. Connectez l’administrateur :

```bash
curl -sS -X POST "$API/login" \
  -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -d '{"email":"admin@demo-school.test","password":"SchoolAdmin123!"}'
```

Copiez `access_token` dans `ADMIN_TOKEN`. Vous pouvez aussi vous connecter avec l’enseignant pour tester les consultations auxquelles son rôle a accès :

```bash
curl -sS -X POST "$API/login" \
  -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -d '{"email":"teacher@demo-school.test","password":"Teacher123!"}'
```

Copiez son `access_token` dans `TEACHER_TOKEN` :

```bash
export ADMIN_TOKEN='JWT_ADMIN'
export TEACHER_TOKEN='JWT_ENSEIGNANT'
```

## 3. Trouver le profil et ses affectations

La liste des profils exige les permissions d’administration enseignant. Faites cette requête avec `ADMIN_TOKEN` :

```bash
curl -sS "$API/schools/$SCHOOL_ID/teachers" \
  -H "Authorization: Bearer $ADMIN_TOKEN" -H 'Accept: application/json'
```

La réponse contient les profils sous `data`. Récupérez le profil de l’enseignant démo avec `jq` :

```bash
export TEACHER_PROFILE_ID=$(curl -sS "$API/schools/$SCHOOL_ID/teachers" \
  -H "Authorization: Bearer $ADMIN_TOKEN" -H 'Accept: application/json' \
  | jq -r '.data[] | select(.user.email == "teacher@demo-school.test") | .id')
```

Consultez ensuite son profil, ses affectations, ses créneaux et ses disponibilités :

```bash
curl -i "$API/schools/$SCHOOL_ID/teachers/$TEACHER_PROFILE_ID" \
  -H "Authorization: Bearer $ADMIN_TOKEN" -H 'Accept: application/json'

curl -i "$API/schools/$SCHOOL_ID/teachers/$TEACHER_PROFILE_ID/assignments" \
  -H "Authorization: Bearer $TEACHER_TOKEN" -H 'Accept: application/json'

curl -i "$API/schools/$SCHOOL_ID/teachers/$TEACHER_PROFILE_ID/timetable" \
  -H "Authorization: Bearer $TEACHER_TOKEN" -H 'Accept: application/json'

curl -i "$API/schools/$SCHOOL_ID/teachers/$TEACHER_PROFILE_ID/availabilities" \
  -H "Authorization: Bearer $ADMIN_TOKEN" -H 'Accept: application/json'
```

La liste des disponibilités nécessite `teachers.view`, que le rôle `Teacher` ne reçoit pas dans la configuration actuelle. Utilisez donc le JWT administrateur pour cette route.

## 4. Parcours API disponibles

Toutes les routes ci-dessous commencent par `/api/v1/schools/{school}/teachers` et nécessitent un JWT, le contexte de l’école et la permission indiquée.

| Méthode et chemin | Permission | Utilité |
|---|---|---|
| `GET /teachers` | `teachers.view` | Lister les profils actifs; `?include_inactive=true` inclut les profils inactifs. |
| `POST /teachers` | `teachers.manage` | Créer un profil pour un compte utilisateur existant. |
| `GET /teachers/{teacherProfile}` | `teachers.view` | Consulter le profil. |
| `PATCH /teachers/{teacherProfile}` | `teachers.manage` | Modifier les coordonnées, qualifications, spécialités ou statut. |
| `DELETE /teachers/{teacherProfile}` | `teachers.manage` | Désactiver le profil, son adhésion et ses affectations actives. |
| `GET /teachers/{teacherProfile}/assignments` | `teaching.assignments.view` | Lister les matières et classes affectées. |
| `GET /teachers/{teacherProfile}/assignment-history` | `teaching.assignments.view` | Consulter l’historique des changements d’affectation. |
| `GET /teachers/{teacherProfile}/timetable` | `timetables.view` | Lire les créneaux publiés correspondant à ses affectations actives. |
| `GET /teachers/{teacherProfile}/availabilities` | `teachers.view` | Lister ses plages de disponibilité. |
| `POST /teachers/{teacherProfile}/availabilities` | `teachers.manage` | Ajouter une plage de disponibilité. |
| `DELETE /teachers/{teacherProfile}/availabilities/{teacherAvailability}` | `teachers.manage` | Supprimer une plage appartenant à ce profil et à cette école. |

### Modifier le profil

Exemple de mise à jour avec le compte administrateur :

```bash
curl -i -X PATCH "$API/schools/$SCHOOL_ID/teachers/$TEACHER_PROFILE_ID" \
  -H "Authorization: Bearer $ADMIN_TOKEN" \
  -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -d '{"phone":"+229 01 11 22 33","specialties":["Mathématiques","Physique"],"notes":"Profil modifié pour le test."}'
```

Le profil conserve son statut actif. Si vous envoyez `professional_status` avec `on_leave`, `suspended` ou `left`, le contrôleur rend également l’adhésion scolaire inactive. Envoyer `active` la réactive. La route `DELETE` marque le profil `left`, renseigne `left_on` si besoin, désactive l’adhésion et archive les affectations actives : gardez cette requête pour la fin, ou réinitialisez la base de test ensuite.

### Ajouter une disponibilité

Les jours sont numérotés de 1 à 7. Les heures doivent utiliser `HH:MM`, et `ends_at` doit être après `starts_at` :

```bash
curl -i -X POST "$API/schools/$SCHOOL_ID/teachers/$TEACHER_PROFILE_ID/availabilities" \
  -H "Authorization: Bearer $ADMIN_TOKEN" \
  -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -d '{"day_of_week":2,"starts_at":"13:00","ends_at":"15:00","is_available":true,"note":"Créneau de test"}'
```

La réponse `201` renvoie l’identifiant `id` de la disponibilité. Copiez-le dans `AVAILABILITY_ID`, puis supprimez l’enregistrement :

```bash
curl -i -X DELETE "$API/schools/$SCHOOL_ID/teachers/$TEACHER_PROFILE_ID/availabilities/$AVAILABILITY_ID" \
  -H "Authorization: Bearer $ADMIN_TOKEN" -H 'Accept: application/json'
```

La route de suppression répond `204`. Une disponibilité d’un autre enseignant ou d’une autre école doit être introuvable (`404`).

### Créer un profil enseignant

`POST /teachers` ne crée pas le compte utilisateur : il faut fournir l’UUID d’un utilisateur global existant qui n’est pas déjà un élève ou un parent et qui n’a pas déjà un profil enseignant dans cette école.

```bash
curl -i -X POST "$API/schools/$SCHOOL_ID/teachers" \
  -H "Authorization: Bearer $ADMIN_TOKEN" \
  -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -d '{
    "user_id":"UUID_UTILISATEUR_EXISTANT",
    "phone":"+229 01 22 33 44",
    "address":"Cotonou",
    "qualifications":["Licence de lettres"],
    "specialties":["Français"],
    "professional_status":"active",
    "hired_on":"2026-09-01",
    "notes":"Enseignant créé pour le test"
  }'
```

La réponse `201` contient le nouveau `id` de profil et `membership_id`. Le contrôleur crée l’adhésion active si elle n’existe pas et attribue le rôle `Teacher` dans l’école. Si l’utilisateur a déjà une adhésion inactive, il renvoie `409` au lieu de la réactiver automatiquement.

## 5. Comment les données sont utilisées

Le module relie plusieurs tables plutôt que de stocker tout le dossier enseignant au même endroit :

1. `users` conserve le compte global, l’adresse e-mail et le mot de passe utilisé pour la connexion JWT.
2. `school_memberships` rattache ce compte à une école et porte le statut de son adhésion. Le rôle `Teacher` est affecté dans le périmètre de cette école.
3. `teacher_profiles` conserve les informations professionnelles (téléphone, adresse, qualifications, spécialités, dates et notes). Sa clé `school_membership_id` relie le profil à l’école.
4. `class_subjects` associe une matière et une classe à `teacher_membership_id`. La route enseignant `/assignments` lit ces associations.
5. `timetables` et `timetable_slots` décrivent les créneaux. La route enseignant ne renvoie que les créneaux d’un emploi du temps `published` qui correspondent à une classe et à une matière affectées activement à son adhésion.
6. `teacher_availabilities` conserve les plages déclarées et alimente les routes de lecture/gestion des disponibilités.
7. `teacher_assignment_history` est prévu pour l’audit des changements d’affectation.

Dans le jeu de démonstration, l’enseignant est affecté à trois matières de la classe `6e A`; l’emploi du temps publié contient deux créneaux. Le seeder ajoute aussi une disponibilité le lundi matin. Ces lignes rendent les routes de consultation immédiatement testables.

## 6. Limites actuelles et réponses attendues

- L’historique de changement d’affectation a une route de lecture, mais aucun code actif ne renseigne encore `teacher_assignment_history`. La réponse est donc vide dans le jeu de démonstration.
- Les disponibilités sont enregistrées et renvoyées par leur API. Elles ne sont pas actuellement utilisées pour empêcher un conflit lors de la création d’un créneau d’emploi du temps.
- La gestion de l’emploi du temps exposée dans ce module enseignant est en lecture seule. La route de timetable renvoie seulement les créneaux publiés qui correspondent aux affectations actives.
- Le rôle `Teacher` peut consulter affectations et emploi du temps, mais n’a pas `teachers.view` ou `teachers.manage`; le JWT administrateur est requis pour profil, liste et disponibilités.
- Les contrôleurs vérifient que le profil demandé appartient à l’école, mais ne le comparent pas au compte enseignant connecté. Un jeton `Teacher` disposant de `teaching.assignments.view` peut donc consulter les affectations ou l’emploi du temps d’un autre profil de la même école si son UUID est connu.
- Une requête sans jeton doit répondre `401`, une permission manquante `403`, un corps invalide `422`, une disponibilité d’un autre profil `404`.

Pour voir les routes enregistrées dans votre version :

```bash
php artisan route:list --path=api/v1/schools --except-vendor
```

Les appels `PATCH`, `POST` et `DELETE` changent la base. Faites-les sur une base locale et n’exécutez la désactivation du profil qu’après les autres essais.
