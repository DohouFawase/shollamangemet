# Plan d'implémentation du secteur universitaire

Ce document était le plan proposé pendant la phase de conception. Après validation du propriétaire, le travail backend a commencé sur un premier lot couvrant catalogue, inscriptions pédagogiques, évaluations, résultats et règles. Les décisions réglementaires restent configurables et ne sont pas présumées.

## État de livraison backend

- Migration ajoutée pour capacités, facultés, départements, programmes, niveaux, parcours programme, UE/ECUE, prérequis, inscriptions UE, examens, règles versionnées, résultats/audit, résultats académiques, relevés/lignes, stages, thèses/jurys et diplômes.
- API REST tenant-scoped sous `/api/v1/schools/{school}/university/{resource}` avec pagination, recherche, validation et permissions par famille de ressources. Les résultats ont des opérations de saisie/audit et validation; les règles ont une opération d'approbation.
- Catégorie `school_type` acceptée à la création parmi `primary`, `secondary`, `university`, `higher_institute`; les mises à jour gardent la validation permissive pour les installations ayant des valeurs historiques.
- Moteur décimal de calcul pondéré d'UE utilisant Brick Math; il refuse une configuration absente. Il n'applique pas de compensation inter-UE ni de règles de passage/diplôme universelles.
- Couverture ajoutée : création/isolement tenant des facultés et calcul UE/cas limites principaux.
- À compléter pour une livraison produit complète : intégration frontend (aucun frontend dans ce dépôt), workflows de calculs/passage/jury et génération PDF connectés aux modèles de données, liens sécurisés des fichiers stages/thèses, validation MySQL de la version déployée et règles réelles approuvées par chaque établissement.

| Étape | Fonctionnalités et tables | Dépendances | Risques | Tests et critères d'acceptation |
|---|---|---|---|---|
| 0. Validation et inventaire d'environnement | Confirmer type d'établissement, règles métier; comparer MySQL réel aux migrations; inventorier `school_type` et intégrité existante. Aucun changement DB. | Audit et documents de conception | Données réelles divergentes, valeurs historiques ambiguës | Rapport de schéma et données; mapping proposé sans perte; aucune migration destructive. |
| 1. Type et capacités | Extension `schools.school_type`, éventuelle `school_capabilities`; routes/Resources existants adaptés progressivement | Étape 0 | Compatibilité clients et écoles déjà créées | Tests de valeurs legacy/null, filtrage de fonctionnalités par permission/capacité, réponse API existante non cassée. |
| 2. Catalogue universitaire | `faculties`, `departments`, `programs`, `academic_levels`, pivots de responsabilité; CRUD API, archivage | Tenancy, rôles, memberships, Policies | FK entre tenants, responsables non membres | Feature tests CRUD, validations et pagination, A ne peut lire/modifier B, unicités tenant. |
| 3. Parcours étudiant | Réutilisation Students/Enrollments; extension non destructive de `enrollments`; `program_enrollments`; admission et réinscription | Étape 2, modèle d'inscription validé | Régressions des parcours avec classe, étudiants multi-programmes | Tests écoles primaires/secondaires existants, étudiant change d'école, historique global conservé, inscriptions actives conformes. |
| 4. Calendrier et offre pédagogique | Réutiliser/étendre `academic_years`, `academic_periods`; créer UE, ECUE, prérequis et assignations pédagogiques | Étapes 2-3 | Confusion période/semestre et version du catalogue | Contraintes de programme/niveau/semestre, UE/ECUE tenant-scoped, enseignants multi-écoles isolés. |
| 5. Inscriptions pédagogiques | `course_registrations`, items/attempts; choix d'options, prérequis, validation et historique | Étape 4 | Choix modifiés après validation, doublons de tentative | Inscription idempotente, options exclusives, prérequis, historique immuable après confirmation. |
| 6. Évaluations et résultats | `examinations`, `academic_results`, audit; sessions normales/rattrapage; API saisie et validation | Étapes 4-5, règles établies | Précision numérique, altération note, collisions de session | Calcul côté backend, précision DECIMAL, permissions, traces append-only et cas limites. |
| 7. Règles et moteur académique | `academic_rule_sets`, `academic_outcomes`; moteur pur testable, validation ECUE/UE/semestre/année/crédits | Étapes 5-6 et décision officielle des règles | Règles universelles codées en dur, réécriture des résultats | Matrice de cas convenue avec universités; version de règle attachée; valeurs intermédiaires reproductibles. |
| 8. Jury, progression, relevés | Décisions de jury dédiées; `transcripts`, `transcript_lines`, PDF privé; progression et conditions diplôme | Étape 7 | Valeur légale, réédition de relevé | Autorisations, versioning, snapshot stable, décision auditée, téléchargement autorisé seulement. |
| 9. Stages, mémoires et diplômes | `internships`, `theses`, pivots encadreurs/jury, `graduations`; documents et vérifications d'éligibilité | Étape 7; relevés/jury selon processus | Données personnelles, pièce officielle, archivage | Cycle statut complet, fichiers protégés, critères d'obtention paramétrés et historique des émissions. |
| 10. API, clients et migration de production | Documentation Scramble, permissions, capacités et guides d'intégration; migration MySQL graduelle | Étapes 1-9 | Contrats API, index, downtime, rollback | Route contract/non-régression, tests MySQL ciblés, EXPLAIN, déploiement add/backfill/validate/contract. |

## Vérifications transversales

- Tests de non-régression de la suite scolaire après chaque extension partagée.
- Tests tenant croisés en lecture, création, mise à jour, suppression/archivage, exports et fichiers.
- Matrice de permissions par rôle et par équipe Spatie; utilisateur enseignant multi-école.
- Tests des contraintes sur MySQL, en plus de SQLite en mémoire.
- Test de calculs avec valeurs limites, notes absentes, égalités, arrondis, tentatives et règles incomplètes.
- Tests idempotence jobs/recalculs, journaux d'audit, concurrence sur inscriptions et publication.
- Pagination, recherche, tri whitelisté, validation et cohérence d'erreur API.

## Critères d'arrêt entre étapes

Ne pas passer au jalon suivant tant que les règles métier nécessaires restent ambiguës, les contraintes tenant échouent, les tests scolaires régressent ou les migrations ne sont pas compatibles avec les données existantes. Les résultats publiés ne peuvent être recalculés ni détruits sans politique approuvée.
