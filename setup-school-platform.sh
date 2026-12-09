#!/usr/bin/env bash
#
# setup-school-platform.sh
# Génère le squelette d'une plateforme scolaire SaaS multi-établissements.
# À exécuter depuis la racine d'un projet Laravel existant.
#
# Usage:
#   chmod +x setup-school-platform.sh
#   ./setup-school-platform.sh
#   ./setup-school-platform.sh --install-packages
#
set -Eeuo pipefail

PROJECT_ROOT="$(pwd)"
INSTALL_PACKAGES=false

for arg in "$@"; do
    case "$arg" in
        --install-packages) INSTALL_PACKAGES=true ;;
        -h|--help)
            echo "Usage: ./setup-school-platform.sh [--install-packages]"
            exit 0
            ;;
        *)
            echo "Option inconnue: $arg"
            exit 1
            ;;
    esac
done

if [[ ! -f "$PROJECT_ROOT/artisan" || ! -f "$PROJECT_ROOT/composer.json" ]]; then
    echo "Erreur: lance ce script depuis la racine d'un projet Laravel existant."
    exit 1
fi

if ! command -v php >/dev/null 2>&1 || ! command -v composer >/dev/null 2>&1; then
    echo "Erreur: PHP et Composer doivent être installés."
    exit 1
fi

echo "==> Préparation de l'architecture School SaaS..."

# ---------------------------------------------------------------------------
# 1. Domaines métier et entités Eloquent
# ---------------------------------------------------------------------------
# Format: Module|Entity
ENTITIES=(
    "Identity|User"
    "Schools|School"
    "Schools|SchoolMembership"
    "Students|Student"
    "Parents|ParentProfile"
    "Parents|ParentStudent"
    "Teachers|TeacherProfile"
    "Staff|StaffProfile"
    "Academics|AcademicYear"
    "Academics|AcademicPeriod"
    "Classes|SchoolClass"
    "Subjects|Subject"
    "Enrollments|Enrollment"
    "Grades|Evaluation"
    "Grades|Grade"
    "Grades|Bulletin"
    "Attendance|Attendance"
    "Finance|Fee"
    "Finance|Payment"
    "Finance|PaymentAllocation"
    "Timetables|Timetable"
    "Timetables|TimetableSlot"
    "Homework|Homework"
    "Homework|HomeworkSubmission"
    "Documents|Document"
    "Notifications|NotificationPreference"
    "Reports|ReportExport"
)

MODULES=(
    Identity Schools Students Parents Teachers Staff Academics Classes
    Subjects Enrollments Grades Attendance Finance Timetables Homework
    Documents Notifications Reports
)

# ---------------------------------------------------------------------------
# 2. Dossiers transversaux
# ---------------------------------------------------------------------------
mkdir -p \
    app/Domain \
    app/Application/Actions \
    app/Application/DTOs \
    app/Application/Services \
    app/Application/Queries \
    app/Repositories/Contracts \
    app/Repositories/Eloquent \
    app/Infrastructure/Persistence \
    app/Infrastructure/Cache \
    app/Infrastructure/Search \
    app/Infrastructure/ExternalServices \
    app/Http/Controllers/Api/V1 \
    app/Http/Requests/Api/V1 \
    app/Http/Resources/Api/V1 \
    app/Http/Middleware \
    app/Policies \
    app/Providers \
    app/Enums \
    app/Support \
    app/Jobs \
    app/Events \
    app/Listeners \
    tests/Unit/Domain \
    tests/Feature \
    tests/Integration \
    docs/architecture

for module in "${MODULES[@]}"; do
    mkdir -p \
        "app/Domain/${module}/Models" \
        "app/Domain/${module}/Enums" \
        "app/Domain/${module}/Exceptions" \
        "app/Application/Actions/${module}" \
        "app/Application/DTOs/${module}" \
        "app/Application/Services/${module}" \
        "app/Application/Queries/${module}" \
        "app/Repositories/Contracts/${module}" \
        "app/Repositories/Eloquent/${module}" \
        "app/Http/Controllers/Api/V1/${module}" \
        "app/Http/Requests/Api/V1/${module}" \
        "app/Http/Resources/Api/V1/${module}" \
        "tests/Feature/${module}" \
        "tests/Unit/Domain/${module}"
done

echo "    Dossiers métier créés."

# ---------------------------------------------------------------------------
# 3. Génération des modèles, migrations, factories et policies
# ---------------------------------------------------------------------------
for entry in "${ENTITIES[@]}"; do
    IFS='|' read -r module entity <<< "$entry"

    model_path="app/Domain/${module}/Models/${entity}.php"
    if [[ ! -f "$model_path" ]]; then
        php artisan make:model "Domain/${module}/Models/${entity}" --migration --factory
    else
        echo "    Modèle déjà présent, ignoré: ${module}/${entity}"
    fi

    policy_path="app/Policies/${entity}Policy.php"
    if [[ ! -f "$policy_path" ]]; then
        php artisan make:policy "${entity}Policy" --model="Domain/${module}/Models/${entity}" >/dev/null
    fi
done

echo "    Modèles, migrations, factories et policies générés."

# ---------------------------------------------------------------------------
# 4. Contrôleurs API, Form Requests et API Resources
# ---------------------------------------------------------------------------
# Un contrôleur par entité donne un point de départ. Les routes et règles
# métier restent à écrire explicitement.
for entry in "${ENTITIES[@]}"; do
    IFS='|' read -r module entity <<< "$entry"

    controller="app/Http/Controllers/Api/V1/${module}/${entity}Controller.php"
    if [[ ! -f "$controller" ]]; then
        php artisan make:controller "Api/V1/${module}/${entity}Controller" --api >/dev/null
    fi

    store_request="app/Http/Requests/Api/V1/${module}/Store${entity}Request.php"
    update_request="app/Http/Requests/Api/V1/${module}/Update${entity}Request.php"
    resource="app/Http/Resources/Api/V1/${module}/${entity}Resource.php"

    [[ -f "$store_request" ]] || php artisan make:request "Api/V1/${module}/Store${entity}Request" >/dev/null
    [[ -f "$update_request" ]] || php artisan make:request "Api/V1/${module}/Update${entity}Request" >/dev/null
    [[ -f "$resource" ]] || php artisan make:resource "Api/V1/${module}/${entity}Resource" >/dev/null
done

echo "    Contrôleurs, Requests et Resources générés."

# ---------------------------------------------------------------------------
# 5. Fichiers d'architecture et documentation
# ---------------------------------------------------------------------------
cat > docs/architecture/README.md <<'MD'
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
MD

cat > docs/architecture/entity-map.txt <<'MAP'
MODULE                 ENTITES
Identity               User
Schools                School, SchoolMembership
Students               Student
Parents                ParentProfile, ParentStudent
Teachers               TeacherProfile
Staff                  StaffProfile
Academics              AcademicYear, AcademicPeriod
Classes                SchoolClass
Subjects               Subject
Enrollments            Enrollment
Grades                 Evaluation, Grade, Bulletin
Attendance             Attendance
Finance                Fee, Payment, PaymentAllocation
Timetables             Timetable, TimetableSlot
Homework               Homework, HomeworkSubmission
Documents              Document
Notifications          NotificationPreference
Reports                ReportExport
MAP

# ---------------------------------------------------------------------------
# 6. Routes API versionnées (fichier de départ)
# ---------------------------------------------------------------------------
mkdir -p routes
if [[ ! -f routes/api_v1.php ]]; then
    cat > routes/api_v1.php <<'PHP'
<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API v1 - School Platform
|--------------------------------------------------------------------------
| Déclarer ici les routes par module.
| Enregistrer ce fichier dans bootstrap/app.php via withRouting()
| ou l'inclure depuis routes/api.php selon la version de Laravel.
*/

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    // Ajouter les routes des modules ici.
});
PHP
fi

echo "    Documentation et fichier de routes de départ créés."

# ---------------------------------------------------------------------------
# 7. Packages optionnels
# ---------------------------------------------------------------------------
if [[ "$INSTALL_PACKAGES" == true ]]; then
    echo "==> Installation des packages Composer..."
    composer require laravel/sanctum
    composer require spatie/laravel-permission
    composer require spatie/laravel-activitylog
    composer require spatie/laravel-data
    composer require spatie/laravel-query-builder
    composer require spatie/laravel-medialibrary
    composer require barryvdh/laravel-dompdf
    composer require maatwebsite/excel
    composer require brick/money
    composer require dedoc/scramble
fi

# ---------------------------------------------------------------------------
# 8. Nettoyage des caches et autoload
# ---------------------------------------------------------------------------
composer dump-autoload
php artisan optimize:clear

echo
echo "============================================================"
echo "Architecture scolaire générée."
echo "============================================================"
echo "Modules: ${MODULES[*]}"
echo
echo "À faire ensuite:"
echo "1. Configurer MySQL dans .env."
echo "2. Définir les relations Eloquent et les migrations."
echo "3. Configurer le middleware de résolution du sous-domaine."
echo "4. Configurer les rôles/permissions avec un contexte par école."
echo "5. Écrire les tests d'isolation entre établissements."
echo
echo "Le script n'exécute PAS php artisan migrate."
