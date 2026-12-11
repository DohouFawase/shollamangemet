# Architecture du secteur universitaire

## Périmètre et état constaté

Ce document est une conception, pas une description de fonctionnalités déjà livrées. Le dépôt est un backend Laravel API-only en monolithe modulaire, avec modèles sous `app/Models/Domain/{Domaine}/Models`, routes API v1 et migrations UUID. Le multi-tenant repose sur une base partagée et `school_id`.

L'existant fournit déjà `schools.school_type` (nullable, chaîne libre), `school_levels` (cycle et niveau scolaire), `academic_years`, `academic_periods`, `evaluations`, `grades`, `enrollments`, `students`, `school_memberships`, `teacher_profiles`, `subjects`, `class_subjects`, les réglages scolaires `school_grade_settings` et un moteur de moyenne. Les périodes et évaluations ont été étendues et sont opérationnelles dans une partie des routes v1. Le calcul scolaire ne comprend pas le cycle complet des crédits universitaires et validations LMD. Le domaine universitaire ajouté par la migration `2026_12_11_080825_create_university_academic_domain_tables.php` reste séparé des notes et classes scolaires.

## Établissement, type et capacités

Réutiliser `schools` comme racine tenant. Remplacer à terme la chaîne libre `school_type` par un code normalisé contrôlé (valeurs proposées : `primary`, `secondary`, `university`, `higher_institute`), avec migration de données prudente. La stratégie de compatibilité recommandée est : garder la colonne et son nom API durant une transition, mapper les anciennes valeurs et les valeurs nulles vers une catégorie explicite après inventaire des données réelles, puis rendre le champ obligatoire uniquement quand les données sont prêtes. Ne pas inférer le type depuis `school_levels.cycle`.

Le type décrit la nature de l'établissement. Les cycles et niveaux décrivent les parcours académiques offerts. Les capacités sont une troisième notion : capacités fonctionnelles (`students`, `finance`, `university_academics`, etc.) activables par établissement. Pour le premier jalon, un catalogue de capacités applicatives et une configuration par établissement suffisent; éviter une table de plugins générique. Si activation et désactivation doivent être administrées dans le produit, stocker les capacités dans une table dédiée à clé unique `(school_id, capability_key)` et ne pas les encoder dans le type.

## Noyau et domaines spécialisés

Le noyau reste `Identity`, `Schools`, `Students`, `Enrollments`, `Teachers`, `Finance`, `Documents`, `Notifications`, `Reports`. Il porte l'identité globale, les appartenances et les services communs. Les domaines `Classes`/`Subjects`/`Grades` restent le parcours scolaire. Un domaine universitaire dédié porte facultés, départements, programmes, offre UE/ECUE, inscriptions pédagogiques et résultats de crédits. Les domaines peuvent partager primitives et infrastructure, mais ne partagent pas leurs règles de calcul par défaut.

| Catégorie demandée | Modules | Justification |
|---|---|---|
| A. Réutiliser sans modification majeure | Identity/Users, SchoolMemberships, Students comme identité permanente, Documents comme stockage privé, notifications génériques | Le modèle global personne/adhésion/identité existe déjà. Les nouveaux écrans doivent toutefois avoir leurs propres permissions et métadonnées tenant. |
| B. Étendre | Schools (`school_type` existe mais reste nullable/libre), Enrollments (inscription administrative, parcours universitaire), Academics (années/périodes), Teachers (rôles/titres et assignations universitaires), Finance (frais par programme), Timetables (offre ECUE/salles), Reports (relevés et décisions), grades/settings uniquement pour primitives partagées | Les contrats et modèles actuels ont un biais scolaire ou n'ont pas toutes les API. Étendre avec compatibilité, sans remplacer le flux scolaire. |
| C. Créer | Faculties, Departments, Programs, AcademicLevels, TeachingUnits/Elements, CourseRegistrations, Examinations ou adaptateur dédié, AcademicResults/Outcomes, RuleSets, Transcripts, Internships, Theses, Graduations | Aucune structure existante équivalente n'a été identifiée pour ces agrégats universitaires et leurs règles. |

`Classes`, `school_levels`, `Subjects`, `class_subjects` et le calcul de notes scolaire sont conservés pour primaire/secondaire. Ils peuvent inspirer les conventions et fournir des éléments partagés, mais ne doivent pas être traités comme facultés, niveaux universitaires, UE/ECUE ou crédits.

Le `Student` existant est l'identité permanente. `Enrollment` est l'inscription administrative annuelle et reste l'entrée commune. Pour l'université, elle est rattachée à un parcours par une inscription de programme persistante (proposition `program_enrollments`) et peut ne pas avoir de `school_class_id`; cela nécessite une extension nullable et une analyse des appels existants avant toute migration. Ne pas mettre le programme directement sur `students`, car il varie dans le temps.

## Graphe métier proposé

```text
School
 ├── Faculties ── Departments ── Programs ── AcademicLevels
 ├── AcademicYears ── Semesters ── Examinations
 ├── Programs ── ProgramEnrollments ── Enrollment ── Student
 ├── Programs + AcademicLevels + Semesters ── TeachingUnits (UE)
 │                                           └── TeachingElements (ECUE)
 ├── Enrollment ── CourseRegistrations ── UE / ECUE
 ├── CourseRegistrations + Examinations ── AcademicResults
 │                                     └── Transcript snapshots
 ├── ProgramEnrollments ── Internships / Theses ── Graduation
 └── SchoolMemberships ── TeacherProfiles ── assignations pédagogiques
```

Les relations sont tenant-scoped. Une ressource enfant est obtenue par la relation de son parent, mais chaque action vérifie aussi le `school_id` et l'appartenance aux parents attendus. Éviter les `scopeBindings()` seuls quand les relations ne garantissent pas l'école dans chaque maillon.

## Entités universitaires et relations Eloquent

Les noms de tables et classes ci-dessous sont proposés, à confirmer au jalon de conception DB. Les colonnes `id` sont UUID. Toute entité académique mutable porte `school_id` et timestamps; les éléments publiés/clôturés sont archivés ou verrouillés plutôt que supprimés.

| Entité | Rôle et attributs clés | Relations Eloquent / contraintes |
|---|---|---|
| Faculty | Faculté/école interne : `school_id`, code, nom, description, status, `archived_at`, responsable membership nullable | `School hasMany Faculties`; `Faculty belongsTo School, responsibleMembership`; `Faculty hasMany Departments`. Unique `(school_id, code)`; archivage logique. |
| Department | Unité académique : faculté, code, nom, responsable membership, statut | `belongsTo Faculty`; `hasMany Programs`; pivot programme-département pour codirection éventuelle. Même école que faculté/responsable. Unique `(school_id, code)`. |
| Program | Formation : code, nom, niveau de diplôme, type, durée et unité de durée, admission, crédits requis, statut, département(s) responsables | `belongsToMany Department`; `hasMany AcademicLevels, ProgramEnrollments, TeachingUnits`; unique `(school_id, code)`. Conditions d'admission structurées en JSON validé ou versionnées si règles exécutables. |
| AcademicLevel | Niveau configurable (L1, M1, etc.) : programme, code, libellé, ordre, crédits indicatifs, durée, statut | `belongsTo Program`; `hasMany TeachingUnits, ProgramEnrollments`; unique `(program_id, code)` et `(program_id, position)`. Ce n'est pas `school_levels`, conçu pour cycles de classe. |
| AcademicYear | Année académique existante : nom, dates, statut, règles scolaires actuellement JSON | Réutiliser la table/modèle; créer la relation `hasMany Semesters`. Toutes les nouvelles règles universitaires doivent être portées par un profil de règles versionné, pas ajoutées aveuglément aux JSON actuels. Unique `(school_id, name)`. |
| Semester | Période universitaire : année, code/numéro, nom, dates, état, fenêtre d'évaluation | Étendre `academic_periods` seulement après vérification des colonnes présentes; proposer type `semester`, index d'ordre et statut. `belongsTo AcademicYear`, `hasMany TeachingUnits, Examinations`. Unique `(academic_year_id, code)`, dates cohérentes. |
| TeachingUnit (UE) | Offre de cours : programme, niveau, semestre, code, nom, description, coefficient, crédits, heures, obligatoire/optionnelle, prérequis | `belongsTo Program, AcademicLevel, Semester`; `hasMany TeachingElements`; options et prérequis par pivots explicites. Unique `(school_id, program_id, academic_year_id/version, code)` selon politique de version. |
| TeachingElement (ECUE) | Composante d'UE : code, nom, description, coefficient, crédits éventuels, heures, type CM/TD/TP, responsable membership | `belongsTo TeachingUnit, TeacherProfile/SchoolMembership`; `hasMany Examinations`; enseignant doit être membre actif de la même école. Unique `(teaching_unit_id, code)`. |
| ProgramEnrollment | Parcours durable d'un étudiant dans un programme : admission, date, statut, numéro de parcours, niveau courant | `belongsTo Student, School, Program`; `hasMany administrative Enrollments`; unique numéro dans école; une contrainte métier prévient deux parcours actifs incompatibles sans interdire les doubles diplômes explicitement autorisés. Historique conservé. |
| CourseRegistration | Inscription pédagogique annuelle/semestre : enrollment administratif, programme/niveau, état, choix d'options et date de validation | `belongsTo Enrollment, Program, AcademicLevel, Semester`; `belongsToMany UE/ECUE` via `course_registration_items` qui garde statut, origine et dates. Unique par parcours, semestre et année selon réinscription permise. Snapshot des choix. |
| Examination | Épreuve : ECUE, semestre, type (CC/terminal/TP), session, date/lieu, barème, coefficient, état | Réutiliser les colonnes communes d'`evaluations` si leur contrat reste compatible; extension polymorphique explicite ou modèle dédié relié aux ECUE préférable à l'ajout de colonnes optionnelles scolaires sans fin. `hasMany AcademicResults`. Index tenant + semestre + date. |
| AcademicResult | Résultat d'un étudiant pour une épreuve/session : inscription au cours, valeur, barème, état, saisie/validation, motif de correction | Une note par étudiant/épreuve/session; valeurs `DECIMAL`, audit append-only; relation à `CourseRegistration`, `Examination`, membership/user. Ne pas détourner `grades` tant que ses dépendances à l'inscription/classe scolaire restent obligatoires. |
| Transcript | Relevé officiel semestriel/annuel : étudiant, parcours, périmètre, numéro, version, décision jury, date de publication, snapshot | `belongsTo ProgramEnrollment, AcademicYear/Semester`; `hasMany TranscriptLines`. Unique numéro tenant; immuable après émission; régénération crée une nouvelle version. PDF via Documents/stockage privé. |
| Internship | Stage : parcours/inscription, entreprise, tuteur interne/externe, dates, sujet, rapport, résultat | `belongsTo ProgramEnrollment, CourseRegistration?`; entreprise peut être table de référence si réutilisée; fichiers au domaine Documents. Pas de duplication des fichiers dans les colonnes. |
| Thesis | Mémoire/thèse : parcours/niveau, sujet, encadreur(s), progression, dépôt, soutenance, jury, note et décision | `belongsTo ProgramEnrollment, AcademicLevel`; pivots d'encadreurs et jurés; documents via Documents. Dates et état contrôlés; audit des décisions. |
| Graduation | Délivrance de diplôme/attestation : parcours, diplôme, date, numéro, décision jury, crédits vérifiés, émetteur | `belongsTo ProgramEnrollment, Program`; journal d'émission révocable par événement administratif, sans effacement. Unique `(school_id, diploma_number)` et généralement une délivrance active par parcours/type. |
| AcademicRuleSet | Règles versionnées : portée école/programme, version, dates d'effet, JSON validé et auteur approbateur | `belongsTo School`, `belongsTo Program?`; une seule version active par portée/date. Snapshoter son ID/version dans résultats et décisions clôturés. |

`course_registration_items` est un pivot métier avec statut et historique; si les tentatives/rattrapages doivent être conservés séparément, utiliser une table d'inscriptions aux éléments plutôt qu'un pivot Laravel simpliste.

## Contrats de domaine et API

Suivre les conventions observées : modèles dans `app/Models/Domain/{Domain}/Models`, routes dans `routes/v1`, contrôleurs `Api/V1`, Form Requests, Resources, Policies. Placer les règles de progression et calcul dans des services/domaines purs, les cas d'usage transactionnels dans Actions, les lectures complexes dans Queries. DTO/Contracts/Repositories ne sont à introduire que quand ils clarifient une frontière ou rendent une règle testable; le projet les emploie aujourd'hui pour certains flux Schools/Identity, pas systématiquement.

Les endpoints universitaires suivront `/schools/{school}/...`, middleware `auth:api`, `school.context`, permissions par action et ressources paginées. Le contexte tenant provient du middleware, jamais d'un `school_id` client. Les portails parent/étudiant ne reçoivent que des ressources publiées autorisées.

## Points de validation avant développement

Confirmer les catégories exactes d'établissement, les valeurs legacy `school_type`, l'offre Licence/Master/Doctorat, la gestion de plusieurs programmes par étudiant, les règles nationales applicables, les règles par défaut d'inscription/rattrapage et les données réellement déployées à préserver. Aucun choix réglementaire n'est présumé dans cette proposition.
