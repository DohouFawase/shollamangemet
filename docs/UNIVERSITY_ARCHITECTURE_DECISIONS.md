# Décisions d'architecture proposées — secteur universitaire

Statut : propositions en attente de validation. Aucune décision de ce document n'a été appliquée au code ou à la base.

| ID | Décision proposée | Motif et alternatives écartées | Validation requise |
|---|---|---|---|
| ADR-U01 | Garder une seule entité tenant `School`; normaliser le champ existant `school_type` de manière compatible. | `school_type` existe déjà; une seconde table/entité University dupliquerait tenant, compte et isolation. | Codes/types exacts et mapping des anciennes valeurs. |
| ADR-U02 | Séparer catégorie d'établissement, cycles/niveaux offerts et capacités activables. | `school_levels` représente les cycles/niveaux scolaires; le type ne doit pas être déduit du cycle. | Liste des capacités pilotées en base versus configuration de déploiement. |
| ADR-U03 | Réutiliser `Student` comme identité permanente et `Enrollment` pour l'inscription administrative annuelle; ajouter un parcours durable de programme. | Préserve transfert et historique; le programme courant n'est pas un attribut permanent d'étudiant. | Un étudiant peut-il suivre plusieurs programmes en même temps? Politique de changement de programme. |
| ADR-U04 | Créer un domaine University distinct pour programme, niveaux, UE/ECUE, inscriptions pédagogiques, résultats et crédits. | `school_classes`, `class_subjects` et `grades` ont une sémantique scolaire centrée sur classe/inscription. | Nommage final des domaines et tables. |
| ADR-U05 | Réutiliser `academic_years` et évaluer `academic_periods` comme support des semestres; ne créer aucune table Semesters avant audit de schéma effectif. | Modèles/migrations existants portent années/périodes et évaluations. | Sémantique semestre, sessions d'examen et calendriers propres. |
| ADR-U06 | Garder les notes scolaires dans `grades`; introduire `academic_results` reliés aux examens et inscriptions pédagogiques. | Évite de rendre les références scolaires artificiellement optionnelles et de mélanger calculs. | Besoin d'un rapport agrégé partagé entre scolaire et supérieur. |
| ADR-U07 | Introduire des règles académiques versionnées, école et programme, avec moteur métier pur séparé du moteur scolaire. | Règles LMD et réglementations varient; moteur existant ne calcule pas crédits/compensation complète. | Validation des paramètres et autorités approbatrices. |
| ADR-U08 | Utiliser `school_memberships` comme identité d'autorisation des enseignants dans chaque école. | Le profil enseignant existe par adhésion et Spatie Permission active les rôles par école. | Gestion d'intervenants externes sans compte, si nécessaire. |
| ADR-U09 | Snapshot immuable pour résultats validés, relevés et diplômes; audit append-only pour corrections. | Les changements de règles/cours ne doivent pas altérer l'historique officiel. | Durée de conservation et procédure de rectification légale. |
| ADR-U10 | Préférer tables explicites et contraintes tenant aux colonnes polymorphiques génériques pour chaque dossier académique. | Intégrité FK, lisibilité et requêtes API plus sûres; les cibles variables sont moins faciles à contraindre. | Exceptions éventuelles pour documents et exports. |

## Décisions à obtenir du propriétaire et des établissements

1. Valeurs cibles de `school_type`, traitement des écoles existantes dont le champ est null ou libre.
2. Activation des fonctionnalités : règle automatique par type, réglage manuel, ou combinaison avec permissions.
3. Champs administratifs minimum d'une admission et de l'inscription administrative universitaire.
4. Possibilité de multi-programme, transfert de crédits, équivalence et parcours suspendu.
5. Règles de crédits, compensation, capitalisation, rattrapage, progression et diplôme par programme.
6. Quels rôles peuvent saisir, corriger, valider et publier les notes et décisions de jury.
7. Politique de conservation, suppression, anonymisation et stockage des documents officiels.
8. Format juridique des relevés, attestations et diplômes ainsi que leur vérification.

## Risques techniques identifiés

- Le champ `school_type` est nullable et libre; migration vers des codes contrôlés exige un inventaire et un backfill prudent.
- Une partie des schémas a d'abord été créée en squelette. Il faut lire le schéma MySQL final et non conclure à partir du nom de migration initial.
- `enrollments.school_class_id` est utilisé dans le parcours scolaire; le rendre nullable peut casser validations, factories, rapports et agrégations.
- `evaluations` et `grades` sont liés au modèle classe/matière/inscription scolaire; leur extension générique risque de fragiliser le calcul et les routes existantes.
- La couverture actuelle est principalement SQLite; contraintes composites MySQL et migrations doivent être validées sur la version réellement déployée.
- Le middleware résout l'école et le contexte Spatie; chaque nouveau chemin API devra garder cette portée dans queries, policies, téléchargements et exports.
- Les règles JSON existantes sont validées par des Requests dédiées mais restent des règles scolaires. Les réutiliser directement pour LMD créerait une ambiguïté de portée/version.
- Le backend ne contient pas de frontend; une phase d'intégration client nécessitera un dépôt ou contrat frontend distinct.

## Limites du rapport

Cette conception s'appuie sur les fichiers audités du dépôt, pas sur un accès vérifié au schéma MySQL de production ni sur les règlements d'un établissement particulier. Les noms et contraintes proposés doivent être confirmés lors de la revue DB. Aucune règle académique n'est présentée comme universelle.
