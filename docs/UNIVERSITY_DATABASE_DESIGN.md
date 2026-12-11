# Conception MySQL — secteur universitaire

## Principes de conception

Proposition logique fondée sur l'état du dépôt, à valider contre la base MySQL réelle avant migration. UUID comme clé primaire, tables tenant-scoped avec `school_id`, types précis (`DECIMAL` pour notes, coefficients, montants et crédits), clés étrangères, index tenant en tête et contraintes uniques tenant-scoped. Les suppressions d'un établissement et des données académiques sont restreintes en exploitation; archivage logique pour les structures utilisées. Les rapports officiels clôturés sont immuables et conservés.

Le dépôt utilise déjà UUID, `school_id`, dates `starts_on`/`ends_on`, statuts textuels, JSON pour certains réglages, et des colonnes décimales sur les notes scolaires. Les migrations ont initialement créé plusieurs tables squelettes puis les ont étendues : inspecter le résultat consolidé et les données avant toute migration.

## Implémentation actuelle

La migration `2026_12_11_080825_create_university_academic_domain_tables.php` crée le noyau de tables du domaine décrit ci-dessous. Cette première implémentation est additive et ne change pas les tables scolaires existantes. `academic_periods` est réutilisée comme conteneur de semestre/période universitaire. `enrollments.school_class_id` reste optionnelle conformément au schéma existant; aucune table existante n'est supprimée. Les recommandations de contraintes composites tenant restent à compléter : les relations sont contrôlées par l'API, mais les clés étrangères simples ne peuvent pas à elles seules garantir l'égalité des `school_id` sur tous les maillons.

## Noyau existant à étendre avec prudence

| Table | État relevé dans le dépôt | Conception d'extension |
|---|---|---|
| `schools` | `school_type` nullable chaîne libre déjà existante | Normaliser valeurs en catégories contrôlées, migrer les valeurs après inventaire. Capacité activable séparée si nécessaire. |
| `students` / `student_profiles` | Identité durable, profil de compte global | Réutiliser sans porter le programme courant sur `students`. |
| `enrollments` | `school_id`, `student_id`, `academic_year_id`, `school_class_id`, cycle administratif | Garder comme inscription annuelle. Pour supérieur, analyser une extension où `school_class_id` est nullable et l'association au programme portée par `program_enrollments`; adapter chaque requête scolaire qui suppose une classe. |
| `academic_years` | `school_id`, dates, statut et JSON de règles | Réutiliser les années; relier aux semestres via `academic_periods` si la sémantique permet plusieurs types de périodes. |
| `academic_periods` | modèle avec nom/type/dates, échéances, poids et relations évaluations | Réutiliser/étendre avec code, ordre, période d'évaluation ou statut seulement si colonnes consolidées ne le fournissent pas déjà. Sémantique `semester` explicite. |
| `evaluations` | année, période, classe, matière, enseignant, statut, dates et barème | Les colonnes scolaires supposent classe/matière. Ne pas rendre nullables avant étude des consommateurs. Recommandation : table universitaire `examinations` pour éviter couplage et régression. |
| `grades` | note rattachée à `enrollment_id` et `evaluation_id` | Garder pour le scolaire. Résultats universitaires dédiés à `academic_results` reliés aux inscriptions pédagogiques et examens. |
| `subjects`, `subject_levels`, `class_subjects` | matières/cours scolaires, niveaux et assignation aux classes | Ne pas détourner pour UE/ECUE. Réutiliser éventuellement enseignants, médias, référentiels simples. |
| `school_memberships`, `teacher_profiles` | membership par école; profil lié au membership | Réutiliser comme responsable/enseignant; référencer `school_membership_id`, jamais un enseignant global seul pour attribution tenant. |
| `documents`, `report_exports` | documents scolaires et export partiellement structuré | Réutiliser le stockage privé et l'export si les accès/périmètres sont suffisants; lier lignes de relevé, mémoire et stage par métadonnées/références contrôlées. |

## Tables proposées

Toutes les tables métier ci-dessous utilisent `id CHAR(36)/UUID` (convention Laravel Blueprint UUID), timestamps, `school_id` FK et index tenant, sauf indication contraire.

| Table | Colonnes principales et clés | Index/contraintes proposés |
|---|---|---|
| `school_capabilities` (conditionnelle) | `school_id`, `capability_key`, `enabled`, timestamps; PK UUID | unique `(school_id, capability_key)`, FK école cascade seulement selon politique de suppression tenant. |
| `faculties` | school, `code`, `name`, description, status, `responsible_membership_id`, `archived_at` | unique `(school_id, code)`; index `(school_id,status)`. |
| `departments` | school, `faculty_id`, code, name, responsable membership, status/archive | unique `(school_id,code)`; index `(school_id,faculty_id,status)`; FK faculté et membership. |
| `department_program` | `department_id`, `program_id`, `is_primary`, date d'effet | unique paire; contrainte tenant vérifiée par service/trigger si composite FK faisable. |
| `programs` | school, code, name, `award_level`, `program_type`, duration/value-unit, admission criteria JSON, required credits DECIMAL, status/archive | unique `(school_id,code)`; index `(school_id,status,award_level)`. Versionner les modifications après cohortes inscrites. |
| `academic_levels` | school, program, code, name, position, credits target nullable, duration/status | unique `(program_id,code)`, unique `(program_id,position)`; index `(school_id,program_id)`. |
| `program_enrollments` | school, student, program, start date, admission ref/status, student number, current level FK nullable, end date | unique `(school_id,student_number)`; index `(school_id,student_id,status)`, `(school_id,program_id,status)`. Conserver les clôturées. |
| `academic_periods` (extension contrôlée) | table existante; année, code/type, name, dates, status/order | unique `(academic_year_id,code)`; index `(school_id,academic_year_id,status)`. Ne pas recréer `semesters` si période actuelle porte le besoin sans ambiguïté. |
| `teaching_units` | school, program, academic_level, academic_period/semester, code, name, description, coefficient DECIMAL(8,3), credits DECIMAL(8,3), hours DECIMAL(8,2), mandatory, status, version | unique selon offre/version `(school_id,program_id,academic_year_id,code)`; index programme+niveau+semestre. FK vers parents. |
| `teaching_elements` | school, unit, code, name, description, coefficient, credits nullable, hours, course_type, responsible membership, status | unique `(teaching_unit_id,code)`; index `(school_id,responsible_membership_id)`. |
| `teaching_element_prerequisites` | élément source/cible (ou unité), minimum result nullable | unique paire; interdire boucle par validation métier. |
| `course_registrations` | school, `enrollment_id`, program_enrollment, program, academic_level, semester(period), status, registered/validated dates, rule_set_id/version | unicité à définir par politique de réinscription; index `(school_id,semester_id,status)`, `(program_enrollment_id,semester_id)`. |
| `course_registration_items` | registration, `teaching_unit_id`, status, option group, attempted_at | unique `(course_registration_id,teaching_unit_id)`; ajouter entité distincte pour tentatives multiples si repasser une UE crée une nouvelle tentative. |
| `examinations` | school, academic_period, teaching_element, type, session, scheduled_at, room, max_score DECIMAL(8,3), coefficient DECIMAL(8,3), status, created_by | index `(school_id,academic_period_id,scheduled_at)`, `(teaching_element_id,session,status)`. Enum de codes extensible par règles. |
| `academic_results` | school, course_registration_item, examination, score DECIMAL(8,3), max_score DECIMAL(8,3), result status, entered/validated by membership/user, validated_at | unique `(course_registration_item_id,examination_id)`; index tenant + examen + statut; historique des modifications séparé et append-only. |
| `academic_outcomes` | school, course registration, target UE/semestre/année, average DECIMAL, credits_attempted/earned DECIMAL, decision, ruleset/version, calculated_at, validated_by | unique `(course_registration_id,scope_type,scope_id,attempt_no)`; conserver les versions historiques. |
| `academic_rule_sets` | school, program nullable, version, effective dates, schema_version, rules JSON, status, approved_by | index portée+dates; unicité `(school_id,program_id,version)` (traitement spécifique NULL); empêcher chevauchements actifs métier. |
| `transcripts` | school, program_enrollment, academic_year, semester nullable, transcript_number, kind, version, status, issued_at, decision, snapshot JSON, document_id | unique `(school_id,transcript_number)`, unique parcours+périmètre+version; immuable après émission. |
| `transcript_lines` | transcript, UE, code/name snapshot, credits, average, decision, credits earned | unique `(transcript_id,teaching_unit_id)`; snapshots évitent qu'une modification du catalogue altère l'ancien relevé. |
| `internships` | school, program_enrollment, company name/ref, supervisors, dates, topic, status, evaluation DECIMAL, document refs | index tenant+parcours/status; entreprises normalisées uniquement si réutilisées. |
| `theses` | school, program_enrollment, academic_level, title, abstract, status, dates, result/decision | index tenant+statut; sujet/encadreurs/jury via pivots dédiés. |
| `thesis_supervisors`, `thesis_jury_members` | thesis, membership ou nom externe, rôle, dates | pivot avec contraintes d'unicité propres; membership doit être même tenant. |
| `graduations` | school, program_enrollment, award, diploma_number, issued_at, status, jury decision, credits snapshot, transcript/document ref | unique `(school_id,diploma_number)`; unique parcours+award pour délivrance active; correction par révocation/annulation auditée. |

## Graphe textuel des FK

```text
schools 1─N faculties 1─N departments N─N programs
schools 1─N academic_years 1─N academic_periods (semesters)
programs 1─N academic_levels; programs 1─N teaching_units
academic_levels 1─N teaching_units; academic_periods 1─N teaching_units
teaching_units 1─N teaching_elements
students 1─N program_enrollments; program_enrollments 1─N enrollments
enrollments 1─N course_registrations ── academic_periods/programs/levels
course_registrations 1─N course_registration_items N─1 teaching_units
course_registration_items 1─N academic_results N─1 examinations
course_registrations 1─N academic_outcomes; outcomes reference ruleset/version
program_enrollments 1─N transcripts 1─N transcript_lines
program_enrollments 1─N internships/theses/graduations
school_memberships 1─N teaching assignments / supervision roles
```

## Intégrité tenant et suppression

Chaque relation doit empêcher de relier des objets de tenants différents. `school_id` redondant sur les tables enfants accélère les requêtes et index tenant, mais seul ne garantit pas une FK cohérente. Préférer des clés composites uniques `(school_id,id)` sur parents et FK composites lorsque Laravel/MySQL et le schéma le permettent; sinon imposer les appartenances dans Actions/services et tests, et ne jamais accepter le tenant du payload. Vérifier en migrations l'ordre des contraintes et les limites MySQL/SQLite.

Pour l'historique académique, utiliser `RESTRICT`/`NO ACTION` sur programmes, étudiant, résultats clôturés et diplômes. Utiliser `CASCADE` seulement pour brouillons non publiés dont la suppression est autorisée. Les structures de catalogue utilisées sont archivées; pas de suppression physique par API. Aucun `DROP` ou transformation destructive n'est prévu dans la conception.

## Index usuels

Toutes les listes tenant : `(school_id, status, created_at/id)` selon tri. Recherche par code : unique tenant+code. Inscriptions : `(school_id, student_id, academic_year_id, status)` et `(school_id, program_id, academic_level_id)`. Résultats : `(school_id, examination_id, validated_at)` et unique étudiant+examen. Placer les colonnes de filtre avant colonnes de tri; confirmer via requêtes et EXPLAIN avant ajout.

## Avant toute migration

Inventorier les valeurs réelles de `school_type`, comparer schéma MySQL déployé aux migrations, détecter doublons/incohérences et champs squelettes, confirmer version MySQL. Introduire le type avec défaut/backfill non destructif et étapes de déploiement compatibles. Aucune migration ne doit être lancée sur une base partagée sans stratégie de sauvegarde et revue des données.
