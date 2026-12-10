# SchollFollow Backend

API REST Laravel pour une plateforme scolaire multi-établissements. Le dépôt est actuellement API-only : aucun client frontend n'est inclus.

## Documentation de passation

- [Dossier complet du backend](docs/BACKEND_HANDOFF.md) : architecture, inventaire réel des tables, relations, authentification, endpoints actifs, état des modules et prochaines priorités.
- [Guide détaillé de test de l’API](docs/API_TEST_GUIDE.md) : seeders de démonstration, comptes, authentification JWT/Sanctum, parcours par module, exemples cURL et vérifications d’isolation.
- [Guide de test du module enseignant](docs/TEACHER_API_TEST_GUIDE.md) : routes, permissions, jeu de démonstration, essais cURL et liens entre comptes, affectations et emplois du temps.
- [Portails élève et parent](docs/architecture/student-parent-portals.md) : détails des comptes élèves, du modèle d'autorisations parent-enfant et des routes de portail.
- [Carte des domaines](docs/architecture/README.md) et [entités](docs/architecture/entity-map.txt).

La documentation distingue les composants effectivement câblés des tables/contrôleurs qui restent des squelettes. Vérifier migrations, routes et tests avant d'étendre un module.

## Technologies

- Laravel 13 / PHP 8.3+
- MySQL partagé visé; SQLite en mémoire pour les tests
- JWT pour les routes historiques d'authentification et l'administration
- Sanctum pour les portails parent et élève
- Spatie Permission avec Teams, contexte d'équipe égal à l'école courante
- UUID sur les entités métier

## Mise en route

```sh
composer install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
php artisan migrate
php artisan db:seed --class=RolesAndPermissionsSeeder
php artisan route:list
php artisan test
```

Renseigner la connexion à la base, le transport mail et `SCHOOL_TENANT_BASE_DOMAIN` dans `.env`. Vérifier l'environnement et sauvegarder la base avant de lancer les migrations en dehors d'un environnement local.

## Principes à respecter

1. Un compte utilisateur global par personne; les inscriptions scolaires sont historisées dans `enrollments`.
2. Chaque accès à une donnée scolaire doit être filtré et autorisé dans le périmètre de l'école.
3. Ne jamais déduire l'accès aux élèves du seul rôle Parent : vérifier lien, inscription active, école courante et autorisation individuelle.
4. Conserver les identités et historiques lors d'une suspension ou d'un transfert.
5. Les API doivent utiliser Form Requests, Policies et API Resources, et ajouter des tests d'isolation inter-écoles.

## Sources principales

- Routes : `routes/v1/auth.php`, chargées par `bootstrap/app.php`.
- Modèles : `app/Models/Domain/`.
- Contrôleurs : `app/Http/Controllers/Api/V1/`.
- Migrations : `database/migrations/`.
- Rôles et permissions : `config/school.php`, `app/Support/AccessControl/`, `database/seeders/RolesAndPermissionsSeeder.php`.
- Tests : `tests/Feature/`.
