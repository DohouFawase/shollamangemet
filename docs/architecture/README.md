# Architecture de la plateforme scolaire

## Principes
- Laravel en API REST, organisé en couches Domain / Application / Infrastructure / Http.
- MySQL avec une base partagée entre les établissements.
- Chaque donnée appartenant à un établissement doit être isolée par `school_id`.
- Le sous-domaine identifie l'établissement courant.
- `users` représente le compte global; `school_memberships` représente l'appartenance
  et le rôle d'un utilisateur dans un établissement.
- `students` représente l'identité durable de l'élève; `enrollments` représente
  son inscription dans un établissement et une année scolaire.

## Relations métier à implémenter
- User <-> School : many-to-many via school_memberships.
- ParentProfile -> User : one-to-one.
- ParentProfile <-> Student : many-to-many via parent_student.
- TeacherProfile -> User : many-to-one; un profil par établissement.
- Student -> Enrollment : one-to-many.
- Enrollment -> School, AcademicYear et SchoolClass : belongs-to.

## Sécurité multi-établissements
1. Résoudre le sous-domaine côté serveur.
2. Charger l'établissement et vérifier son statut.
3. Vérifier que l'utilisateur est membre de cet établissement, sauf routes publiques
   ou opérations explicitement réservées au Super Admin.
4. Appliquer l'isolation au niveau des Policies et des requêtes.
5. Ne jamais faire confiance à un `school_id` envoyé par le navigateur.
6. Tester systématiquement qu'un utilisateur de l'école A ne peut pas lire,
   modifier, supprimer ou exporter les données de l'école B.

## Attention
Ce générateur crée un squelette, pas une application fonctionnelle.
Les migrations, relations Eloquent, contraintes uniques, validations, policies,
routes, middleware tenant et tests métier doivent être complétés et vérifiés.

## État de l'architecture et plan de normalisation

### Audit initial

L'application dispose déjà des routes API v1, des Form Requests, des Resources,
des Policies, du middleware de contexte scolaire et de tests orientés accès
multi-établissements. Les migrations restent dans `database/migrations/`.

Les couches `app/Domain`, `app/Application` et `app/Repositories` sont toutefois
principalement des répertoires vides. Les modèles Eloquent se trouvent sous
`app/Models/Domain/{Domaine}/Models`, tandis que `app/Domain/{Domaine}/Models`
est vide : cette seconde arborescence suggère à tort que les modèles persistés
sont des entités métier. Plusieurs contrôleurs CRUD générés restent des
squelettes et d'autres contrôleurs effectuent directement des requêtes,
transactions et orchestrations de cas d'utilisation.

Le projet exécuté utilise Laravel 13.46 et PHP 8.5. Les dépendances présentes
couvrent déjà Sanctum, Spatie Permission, Activitylog, Data et Query Builder.
La cible Laravel 12 du brief ne correspond donc pas au framework installé ; la
normalisation doit suivre les APIs de la version réellement installée et ne pas
rétrograder le framework dans le cadre d'un refactoring architectural.

Au début de cet audit, le dépôt contenait déjà de nombreux changements non
validés, dont les routes des portails, le middleware tenant, les modèles et les
tests d'accès. Ces changements font partie de l'état de travail à préserver.

### Feuille de route

1. Normaliser Identity et Schools en premier : ajouter uniquement les contrats,
   DTOs, Actions, Queries et implémentations de persistance nécessaires aux flux
   effectivement exposés.
2. Brancher les contrôleurs existants sur ces cas d'utilisation et déclarer les
   bindings dans un provider, sans changer les routes ni le format des réponses.
3. Vérifier ces domaines avec les tests pertinents, l'autoload Composer, les
   routes et le formatage PHP.
4. Traiter ensuite les domaines dépendants (Students, Parents, Teachers et
   Staff), puis les domaines académiques, en conservant les migrations en place.
5. Maintenir la séparation entre entités métier et modèles Eloquent ; ne créer
   une entité métier que lorsqu'elle porte des règles ou invariants utiles.

Chaque étape doit préserver le contexte tenant résolu côté serveur. Les Actions
et Queries scolaires reçoivent le contexte fiable du middleware ou d'un service
de contexte, jamais un `school_id` considéré fiable parce qu'il vient du client.

### Avancement de la première tranche

Les cas d'utilisation `Schools` « lister les écoles accessibles » et « créer
une école » passent par une Query ou une Action, un contrat de repository et
son adaptateur Eloquent. La création d'école conserve la transaction, crée
l'appartenance du créateur et attribue le rôle de l'école en restaurant le
contexte Spatie précédent. La lecture et la mise à jour partielle des réglages
d'authentification suivent également le flux Query/Action avec DTO et repository.

L'inscription `Identity` passe par une Action, un DTO et des contrats pour la
création de l'utilisateur et l'émission du code de vérification. Le contrôleur
ne fait plus la persistance ni l'envoi de notification.

Cette tranche n'achève pas les domaines Identity et Schools : la connexion,
les appartenances et d'autres opérations exposées doivent encore être déplacées
vers ces couches. Les autres domaines et les contrôleurs CRUD générés restent
également à refactoriser.

La suite PHPUnit contient 22 tests réussis après cette tranche. L'autoload
Composer, la liste des routes Schools et `git diff --check` ont aussi été vérifiés.

### Comptes de démonstration pour l'authentification

En environnement `local` ou `testing`, `php artisan db:seed` crée également
l'école `demo-school` et des comptes pour Super Admin, School Admin, élève et
parent. Le seeder est relançable sans dupliquer ces comptes et refuse de
s'exécuter dans les autres environnements.

| Profil | Identifiant | Mot de passe |
| --- | --- | --- |
| Super Admin | `superadmin@demo-school.test` | `SuperAdmin123!` |
| School Admin | `admin@demo-school.test` | `SchoolAdmin123!` |
| Élève | `DEMO-0001` | `Student123!` |
| Parent | `parent@demo-school.test` | `Parent123!` |

Les comptes Super Admin et School Admin utilisent `/api/v1/login`. Les comptes
élève et parent utilisent les routes du sous-domaine `demo-school.localhost` :
`/api/v1/student/login` et `/api/v1/parent/login`.
Voir [le guide détaillé de test de l'authentification](../AUTHENTICATION_TEST_GUIDE.md)
pour les commandes, l'utilisation des jetons et les vérifications d'accès.
