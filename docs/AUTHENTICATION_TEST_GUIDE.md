# Guide de test de l'authentification

Ce guide permet de vérifier les connexions Super Admin, administrateur d'école,
élève et parent avec les comptes fournis par `DemoAuthenticationSeeder`.
Toutes les commandes sont à exécuter depuis le dossier `schoolback/`.

## 1. Préparer l'environnement

Configure une base de développement dans `.env`. La base doit être MySQL ou une
autre base compatible avec les migrations du projet. Vérifie également que
`APP_ENV=local` et que `SCHOOL_TENANT_BASE_DOMAIN=localhost`.

Si les secrets sont vides, génère-les une fois :

```bash
php artisan key:generate
php artisan jwt:secret
```

Le serveur local peut ensuite être démarré ainsi :

```bash
php artisan serve --host=127.0.0.1 --port=8000
```

## 2. Terminer les migrations et créer les comptes

La migration Spatie des permissions doit utiliser la version corrigée, avec des
index uniques sur les tables pivot d'équipe. Lance d'abord :

```bash
php artisan migrate
php artisan db:seed
```

`db:seed` appelle `DatabaseSeeder`, qui configure les permissions, crée l'école
`demo-school` et les comptes ci-dessous. Le seeder de démonstration est
idempotent et refuse de s'exécuter si `APP_ENV` n'est ni `local` ni `testing`.

| Profil | Identifiant | Mot de passe |
| --- | --- | --- |
| Super Admin | `superadmin@demo-school.test` | `SuperAdmin123!` |
| Admin école | `admin@demo-school.test` | `SchoolAdmin123!` |
| Élève | `DEMO-0001` | `Student123!` |
| Parent | `parent@demo-school.test` | `Parent123!` |

Les mots de passe ci-dessus sont réservés aux environnements de développement
et de test.

### Si la première migration Spatie a échoué sur MySQL

MySQL ne garantit pas le rollback des instructions DDL déjà exécutées. Lors de
l'échec décrit dans le terminal, les tables `permissions` et `roles` ont donc
pu être créées même si la migration n'a pas été enregistrée comme terminée.

Dans une base nouvellement créée, vérifie qu'il n'y a aucune donnée à conserver
dans ces deux tables. Si elles sont présentes et vides, supprime uniquement ces
tables dans la base `SchoolBack`, puis relance `php artisan migrate` :

```sql
DROP TABLE IF EXISTS roles;
DROP TABLE IF EXISTS permissions;
```

Ne lance pas ces commandes sur une base contenant des rôles ou permissions à
conserver. Ne lance pas `migrate:fresh` sur une base dont les données importent.

## 3. Tester la connexion Super Admin et Admin école

Les deux comptes utilisent l'authentification JWT sur `/api/v1/login`.

```bash
curl -i -X POST http://localhost:8000/api/v1/login \
  -H 'Accept: application/json' \
  -H 'Content-Type: application/json' \
  -d '{"email":"superadmin@demo-school.test","password":"SuperAdmin123!"}'
```

Pour tester l'administrateur d'école, remplace l'adresse et le mot de passe par
`admin@demo-school.test` et `SchoolAdmin123!`.

La réponse attendue est `200` avec `access_token`, `token_type: bearer` et un
objet `user`. Copie le jeton dans `JWT_TOKEN`, puis vérifie l'identité :

```bash
JWT_TOKEN='COLLER_LE_JETON_ICI'
curl -i http://localhost:8000/api/v1/me \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $JWT_TOKEN"
```

Le résultat attendu est `200` et l'adresse du compte connecté. Pour tester une
requête protégée par le rôle scolaire, récupère d'abord les écoles :

```bash
curl -i http://localhost:8000/api/v1/schools \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $JWT_TOKEN"
```

L'Admin école doit voir `Demo School`. Le Super Admin peut voir toutes les
écoles.

## 4. Tester la connexion de l'élève

Les connexions élève et parent sont résolues par sous-domaine. Pour l'élève,
utilise l'identifiant `DEMO-0001` :

```bash
curl -i --resolve demo-school.localhost:8000:127.0.0.1 \
  -X POST http://demo-school.localhost:8000/api/v1/student/login \
  -H 'Accept: application/json' \
  -H 'Content-Type: application/json' \
  -d '{"identifier":"DEMO-0001","password":"Student123!","device_name":"guide-test"}'
```

La réponse attendue est `200` avec un `access_token` Sanctum et
`must_change_password: true`. Enregistre ce jeton dans `STUDENT_TOKEN`.

Avant de changer le mot de passe, cette requête doit répondre `403` :

```bash
STUDENT_TOKEN='COLLER_LE_JETON_ICI'
curl -i --resolve demo-school.localhost:8000:127.0.0.1 \
  http://demo-school.localhost:8000/api/v1/student/profile \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $STUDENT_TOKEN"
```

Le changement initial accepte l'absence de `current_password`. Le nouveau mot
de passe doit avoir au moins 10 caractères, dont des lettres et des chiffres.

```bash
curl -i --resolve demo-school.localhost:8000:127.0.0.1 \
  -X PUT http://demo-school.localhost:8000/api/v1/student/password \
  -H 'Accept: application/json' \
  -H 'Content-Type: application/json' \
  -H "Authorization: Bearer $STUDENT_TOKEN" \
  -d '{"password":"StudentNext123!","password_confirmation":"StudentNext123!"}'
```

La réponse attendue est `200`. Réessaie ensuite `/api/v1/student/profile` avec
le même jeton : la réponse doit être `200`. Les connexions suivantes utilisent
le nouveau mot de passe.

## 5. Tester la connexion parent

Le parent se connecte sur le même sous-domaine que l'élève :

```bash
curl -i --resolve demo-school.localhost:8000:127.0.0.1 \
  -X POST http://demo-school.localhost:8000/api/v1/parent/login \
  -H 'Accept: application/json' \
  -H 'Content-Type: application/json' \
  -d '{"identifier":"parent@demo-school.test","password":"Parent123!","device_name":"guide-test"}'
```

La réponse attendue est `200` avec un jeton Sanctum. Utilise-le pour lire les
enfants liés au compte :

```bash
PARENT_TOKEN='COLLER_LE_JETON_ICI'
curl -i --resolve demo-school.localhost:8000:127.0.0.1 \
  http://demo-school.localhost:8000/api/v1/parent/children \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $PARENT_TOKEN"
```

La réponse attendue contient l'élève `Demo Student` et ses permissions parent.

## 6. Vérifier les refus d'accès

Ces cas doivent échouer comme indiqué :

| Essai | Résultat attendu |
| --- | --- |
| Mauvais mot de passe sur un des quatre formulaires de connexion | `401` |
| Connexion élève ou parent sur un sous-domaine inconnu | `404` |
| Profil élève avant le changement obligatoire du mot de passe | `403` |
| Requête protégée sans jeton Bearer | `401` |
| Jeton élève envoyé à une route parent ou jeton parent envoyé à une route élève | `403` |

Les réponses d'identifiants invalides ne doivent pas révéler si l'adresse ou
l'identifiant existe.

## 7. Lancer le test automatisé

Le test du seeder vérifie qu'il peut être exécuté deux fois et que les quatre
comptes peuvent se connecter :

```bash
php artisan test --compact tests/Feature/AuthenticationDemoSeederTest.php
```

La suite complète se lance avec :

```bash
php artisan test --compact
```
