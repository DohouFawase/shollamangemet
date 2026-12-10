# Guide de test de l’API SchollFollow

Ce guide décrit comment charger le jeu de démonstration, s’authentifier et vérifier les principales fonctionnalités exposées par l’API v1. Les requêtes d’écriture modifient les données : utilisez une base locale de test, jamais la base de production.

Pour les parcours enseignant détaillés, consultez le [guide de test du module enseignant](TEACHER_API_TEST_GUIDE.md).

## 1. Préparer l’environnement

Depuis `schoolback/`, configurer `.env` pour une base locale, puis exécuter les migrations et les seeders :

```bash
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8000
```

Le seeder complet (`DatabaseSeeder`) est réservé aux environnements `local` et `testing`. Il est idempotent : le relancer met à jour les enregistrements de démonstration au lieu d’en créer de nouveaux. Pour n’ajouter que les comptes de connexion :

```bash
php artisan db:seed --class=DemoAuthenticationSeeder
```

L’API d’administration est sur `http://127.0.0.1:8000/api/v1`. Les portails parent et élève sont servis sur le sous-domaine de l’école. Pour le jeu fourni, utilisez `http://demo-school.localhost:8000`. Si votre poste ne résout pas `*.localhost`, ajoutez `127.0.0.1 demo-school.localhost` à votre fichier hosts.

## 2. Comptes fournis

| Profil | Identifiant | Mot de passe | Authentification |
|---|---|---|---|
| Super administrateur | `superadmin@demo-school.test` | `SuperAdmin123!` | JWT |
| Administrateur d’école | `admin@demo-school.test` | `SchoolAdmin123!` | JWT |
| Enseignant | `teacher@demo-school.test` | `Teacher123!` | JWT |
| Élève | matricule `DEMO-0001` | `Student123!` | Sanctum, sous-domaine |
| Parent | `parent@demo-school.test` | `Parent123!` | Sanctum, sous-domaine |

L’élève démarre avec `must_change_password=true`. Son jeton permet de changer le mot de passe, mais les routes de consultation du portail restent bloquées jusqu’à ce changement. Cette contrainte est intentionnelle. Un mot de passe modifié par l’API persiste en base ; relancer `migrate:fresh --seed` uniquement sur une base de test pour remettre le jeu à zéro.

Le seeder affiche les UUID de l’école, de l’année, de la classe, de l’inscription, de l’examen, du devoir, du frais, du paiement et du bulletin. Copiez ces identifiants dans les variables `SCHOOL_ID`, `YEAR_ID`, `CLASS_ID`, `ENROLLMENT_ID`, `EXAM_ID`, `HOMEWORK_ID`, `FEE_ID`, `PAYMENT_ID` et `BULLETIN_ID` ci-dessous.

## 3. Variables et authentification

Dans un terminal Bash :

```bash
export API='http://127.0.0.1:8000/api/v1'
export PORTAL='http://demo-school.localhost:8000/api/v1'
```

Connexion d’administration et récupération du JWT :

```bash
curl -sS -X POST "$API/login" \
  -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -d '{"email":"admin@demo-school.test","password":"SchoolAdmin123!"}'
```

Placez la valeur `access_token` de la réponse dans `JWT`, puis vérifiez le compte :

```bash
export JWT='COLLER_LE_JWT_ICI'
curl -i "$API/me" -H "Authorization: Bearer $JWT" -H 'Accept: application/json'
```

Les routes métier d’administration attendent `Authorization: Bearer <JWT>`, un UUID d’école et une adhésion active pour cette école. Un utilisateur sans authentification doit recevoir `401`; un utilisateur connecté sans permission adéquate doit recevoir `403`. Le rôle « School Admin » du jeu de démonstration a les permissions d’administration de l’école.

Connexion de l’élève (hôte de l’école requis) :

```bash
curl -i -X POST "$PORTAL/student/login" \
  -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -d '{"identifier":"DEMO-0001","password":"Student123!"}'
```

La connexion du parent suit le même principe :

```bash
curl -i -X POST "$PORTAL/parent/login" \
  -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -d '{"identifier":"parent@demo-school.test","password":"Parent123!"}'
```

Copiez `access_token` dans `STUDENT_TOKEN` ou `PARENT_TOKEN`. Utilisez ensuite `Authorization: Bearer <token>` avec les routes de portail. Le jeton parent/élève est Sanctum ; le JWT administratif n’est pas interchangeable avec lui.

```bash
export STUDENT_TOKEN='COLLER_LE_TOKEN_ELEVE_ICI'
export PARENT_TOKEN='COLLER_LE_TOKEN_PARENT_ICI'
```

Exemples de lecture des portails après connexion :

```bash
curl -i "$PORTAL/student/dashboard" -H "Authorization: Bearer $STUDENT_TOKEN" -H 'Accept: application/json'
curl -i "$PORTAL/student/grades" -H "Authorization: Bearer $STUDENT_TOKEN" -H 'Accept: application/json'
curl -i "$PORTAL/student/attendance" -H "Authorization: Bearer $STUDENT_TOKEN" -H 'Accept: application/json'
curl -i "$PORTAL/parent/children" -H "Authorization: Bearer $PARENT_TOKEN" -H 'Accept: application/json'
```

Après avoir récupéré l’UUID de l’élève dans `/parent/children`, testez l’une des ressources autorisées :

```bash
curl -i "$PORTAL/parent/children/$STUDENT_ID/grades" \
  -H "Authorization: Bearer $PARENT_TOKEN" -H 'Accept: application/json'
```

Changer le mot de passe provisoire élève :

```bash
curl -i -X PUT "$PORTAL/student/password" \
  -H "Authorization: Bearer $STUDENT_TOKEN" -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -d '{"current_password":"Student123!","password":"StudentFinal123!","password_confirmation":"StudentFinal123!"}'
```

## 4. Parcours de vérification recommandés

### Authentification et comptes

- `POST /register`, `POST /login`, `POST /refresh`, `POST /logout`, `GET /me` : inscription, connexion, renouvellement et révocation JWT.
- `POST /password/forgot`, `POST /password/reset` : récupération du mot de passe. Le message dépend du transport mail configuré ; utilisez `MAIL_MAILER=log` en local pour inspecter le journal.
- `POST /email/verify`, `POST /email/verification-notification` : code de vérification et renvoi.
- `GET /schools`, `POST /schools`, `GET|PATCH|DELETE /schools/{school}` et `PATCH /schools/{school}/status` : gestion et archivage des établissements.
- `GET|PATCH /schools/{school}/auth-settings` : paramètres de connexion élève.

Exemple de réponse attendue pour une connexion valide : succès HTTP `200`, jeton et compte utilisateur. Un mot de passe erroné doit rester une réponse `401` sans révéler si l’adresse existe.

### Établissement, accès et inscriptions

Avec le JWT administrateur, vérifiez les routes sous `/schools/{school}` :

- Personnel et rôles : `GET|POST|PATCH|DELETE /memberships`, `GET|POST|PATCH|DELETE /parents`, `GET|POST|PATCH|DELETE /parent-students` et `GET /parent-students/{linkId}/permission-history`.
- Élèves : `GET|POST /students`, `GET|PATCH|DELETE /students/{studentId}`, `PATCH /students/{studentId}/account-status`, historique, documents, photo et informations médicales (`.../{studentId}/history`, `.../login-history`, `.../documents`, `.../photo`, `.../medical-information`).
- Inscriptions : `GET|POST /enrollments`, `GET|PATCH /enrollments/{enrollmentId}`, puis `POST` sur `/validate`, `/reject`, `/depart` ou `/transfer`; les documents associés se consultent et se mettent à jour sous `/enrollments/{enrollmentId}/documents`.
- Années : `GET|POST /academic-years`, `GET|PATCH|DELETE /academic-years/{id}` et `PATCH /academic-years/{id}/status`.
- Classes, salles et niveaux : routes `/classes`, `/rooms`, `/levels`, leurs sous-routes d’élèves et l’historique d’affectation de classe.
- Matières : CRUD `/subjects`, configuration `/subjects/{subject}/levels`, matières de classe sous `/classes/{schoolClass}/subjects`.
- Enseignants : CRUD `/teachers`, affectations, historique, emploi du temps et disponibilités sous `/teachers/{teacherProfile}`.

Pour obtenir les UUID avant de construire une requête, récupérez les listes (par exemple `GET /schools/{school}/academic-years`, `GET /classes`, `GET /students`, `GET /teachers`) ou reprenez ceux affichés pendant `php artisan migrate --seed`.

Exemple de création d’une classe (remplacez les UUID par ceux du jeu de données) :

```bash
curl -i -X POST "$API/schools/$SCHOOL_ID/classes" \
  -H "Authorization: Bearer $JWT" -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -d '{"academic_year_id":"'"$YEAR_ID"'","school_level_id":"UUID_NIVEAU","name":"6e B","capacity":35,"room_id":"UUID_SALLE"}'
```

### Notes, bulletins et décisions

- Paramètres : `GET|PATCH /schools/{school}/grade-settings`.
- Périodes : `/schools/{school}/academic-years/{year}/periods` (GET, POST, PATCH, DELETE) et règles sous `/rules`.
- Évaluations : `/exams` (GET, POST, PATCH, DELETE).
- Notes : `/exams/{exam}/grades` (GET, POST), `/grades/{gradeId}` (PATCH, DELETE), validation groupée `POST .../grades/validate`, historique `GET .../history`.
- Synthèse de classe : `GET /academic-years/{year}/grade-summary`.
- Bulletins : `GET /academic-years/{year}/bulletins`, génération, validation, publication et téléchargement sous le même chemin.
- Décisions de fin d’année : `/academic-years/{year}/decisions` (GET, POST, PATCH).

Le jeu contient un trimestre, une évaluation, une note validée et un bulletin publié pour l’élève démo. Ce sont des données de démonstration : validez les notes avant de tester des transitions qui changent le statut.

### Présence, devoirs et emploi du temps

- Présences : `GET|POST /schools/{school}/attendances`, `GET /attendances/report`, `GET|PATCH /attendances/{attendanceId}` et `PATCH /attendances/{attendanceId}/justification`.
- Emploi du temps : consulter le portail élève `GET /student/timetable`; la gestion de planning enseignant se fait sous `/teachers/{teacherProfile}/timetable`.
- Devoirs : CRUD `/schools/{school}/homework`, pièces jointes `/homework/{homeworkId}/attachments`, copies `/homework/{homeworkId}/submissions`, correction par PATCH ; journal de classe `/journal` (GET, POST, PATCH, DELETE).
- Portail élève : GET `/student/dashboard`, `/profile`, `/grades`, `/bulletins`, `/attendance`, `/homework`, `/journal`, `/documents`, `/notifications`.
- Dépôt élève : `POST /student/homework/{homeworkId}/submissions` ou `/completion`; sessions `GET|DELETE /student/sessions`, historique `GET /student/login-history`.

Une présence de démonstration est `present`, une autre `late`; un devoir publié possède une remise corrigée. Les soumissions et justificatifs doivent respecter les règles de date et de taille définies par l’API.

### Finance, documents, rapports et notifications

- Frais : `GET|POST /schools/{school}/fee-categories`, `GET|POST /fees`, `GET|PATCH|DELETE /fees/{feeId}`.
- Paiements : `GET|POST /payments`, `GET /payments/{paymentId}`, `POST /payments/{paymentId}/cancel`, `GET /enrollments/{enrollmentId}/finance-balance` et `GET /finance-report`.
- Documents : `GET|POST /documents`, `GET|PATCH|DELETE /documents/{documentId}`, téléchargement, catégories, attestations et reçu de paiement.
- Rapports : `GET /reports/administrative`, `/reports/academic`, `/reports/financial`, `/reports/attendance`, `/reports/attendance/students/{studentId}` et `/reports/{type}/export`.
- Notifications : annonces `GET|POST /announcements`; boîte de réception `GET /notifications`, `GET /notifications/unread-count`, `PATCH /notifications/{notificationId}/read` et `/notifications/read-all` ; préférences `GET|PUT /notification-preferences/{notificationType}`.
- Portail parent : `GET /parent/children`, puis `GET /parent/children/{studentId}/{resource}` où `resource` vaut `grades`, `bulletins`, `attendance`, `finance`, `homework` ou `documents`. Téléchargements parent sous `/parent/children/{studentId}/...`.

Le jeu contient un frais, un paiement partiel, une attestation PDF de démonstration, un bulletin PDF, une annonce et une notification non lue. Les chemins de fichiers utilisent le disque local privé Laravel ; les téléchargements passent par l’API avec autorisation.

## 5. Vérifier les erreurs et l’isolation

Pour chaque module, faites au moins ces contrôles :

1. Sans jeton : la route protégée renvoie `401`.
2. Avec le jeton du parent/élève sur une route d’administration : accès refusé.
3. Avec un UUID inexistant ou appartenant à une autre école : réponse `404`, `403` ou `422` conformément au contrôleur, sans fuite de données inter-écoles.
4. Avec un corps incomplet ou un champ invalide : réponse `422` contenant les erreurs de validation.
5. Avec l’administrateur de la bonne école : lecture et opération autorisée réussissent.
6. Vérifiez l’idempotence des créations lorsque l’API expose une clé ou une contrainte d’unicité ; un doublon doit être rejeté plutôt que dupliqué.

Le lien parent-enfant et chaque autorisation sont vérifiés séparément. Pour tester un refus, révoquez une permission parent dans l’API puis retentez la ressource correspondante. Le rôle Parent seul ne donne pas accès aux ressources d’un élève.

## 6. Découvrir l’inventaire réel des routes

La liste Laravel est la référence pour les méthodes, noms et middlewares enregistrés dans la version courante :

```bash
php artisan route:list --path=api/v1
php artisan route:list --path=api/v1/schools
```

Les paramètres d’URL entre accolades sont des UUID sauf indication contraire. Les opérations `POST`, `PATCH`, `PUT` et `DELETE` changent la base ; relancez le jeu de données sur une base locale jetable si vous souhaitez retrouver l’état initial. Les appels d’upload attendent `multipart/form-data`; les téléchargements renvoient un fichier plutôt qu’un objet JSON.

## 7. Résultats attendus

- `/api/v1/me` avec JWT administrateur : `200` et l’utilisateur connecté.
- Connexion parent : `200`; `GET /parent/children` inclut l’élève de démonstration.
- Connexion élève : `200` avec `must_change_password=true`; après changement, le tableau de bord répond `200`.
- Portails : notes, présence, bulletin publié, emploi du temps, devoir et document sont disponibles selon les permissions.
- Téléchargement de fichiers autorisés : réponse fichier `200`; ressource d’un autre élève ou établissement : refus.
- Ressource d’administration sans JWT : `401`; écriture invalide : `422`.

Les réponses précises (`data`, pagination, codes d’erreur) sont définies par les contrôleurs et ressources API. Pour déboguer une divergence, consultez `php artisan route:list`, le contrôleur correspondant et les logs `storage/logs/laravel.log`.
