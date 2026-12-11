# Règles académiques universitaires et LMD

## Intention

Le LMD est un cadre de concepts, pas un algorithme réglementaire universel. L'application doit stocker des règles explicites, versionnées, datées et validées par l'établissement/programme. Une règle utilisée pour calculer un résultat officiel devient immuable pour cette décision; toute correction crée une nouvelle version et une trace.

L'existant possède `school_grade_settings` et des JSON `grading_rules`, `rounding_rules`, `promotion_rules` sur `academic_years`; `GradeCalculationEngine` calcule les moyennes normalisées, pondérées, groupées et arrondies. Cela ne couvre pas les crédits capitalisés, examens de rattrapage, compensation et validation de diplôme. Les réglages scolaires doivent rester isolés.

## Configuration recommandée

`AcademicRuleSet` est associé à une école et éventuellement un programme, avec version, période d'effet, schéma de règles et approbation. Le moteur reçoit un DTO immuable : notes/examens validés, coefficients et crédits du catalogue, inscriptions/tentatives, règles versionnées. Il retourne des valeurs calculées et décisions explicables; il ne lit pas la requête HTTP et n'écrit pas directement en base. Une Action persiste résultat et version de règles dans une transaction.

Priorité des règles : version active spécifique au programme, puis défaut d'établissement explicitement applicable. Aucune valeur par défaut silencieuse ne doit transformer une règle inconnue en validation. Une configuration invalide bloque le calcul et fournit une erreur métier traçable.

## Paramètres à conserver en base

| Famille | Paramètres configurables (exemples de données, pas valeurs présumées) |
|---|---|
| Échelle | note minimale/maximale, échelle de référence, précision saisie, unités/valeurs spéciales (absence, dispense, fraude). |
| Agrégation ECUE | types et poids CC/terminal/TP, nombre d'épreuves requises, moyenne, remplacement ou combinaison des tentatives. |
| UE | coefficients d'ECUE, crédits attribués, seuil de validation, règles d'UE obligatoire, compensation interne. |
| Semestre | crédits minimum, seuil global, compensation entre UE autorisée ou non, exclusions/UE non compensables, règles d'absence. |
| Session et rattrapage | sessions permises, éligibilité, meilleure/dernière note retenue, plafond éventuel, conservation des crédits, neutralisation de notes antérieures. |
| Progression | crédits requis, UE obligatoires, dette autorisée, redoublement, inscription conditionnelle, validation anticipée et exceptions de jury. |
| Diplôme | crédits requis, mémoire/stage requis, niveau final, conditions cumulatives, jury et pièces à valider. |
| Arrondis | mode, moment (épreuve/ECUE/UE/semestre), précision et règle des égalités. |
| Gouvernance | version, dates d'effet, périmètre, approbateur, motif, date d'approbation. |

Les paramètres structurés et fortement interrogés peuvent devenir des colonnes/tables normalisées. JSON versionné est acceptable pour règles de calcul configurables si validation de schéma stricte et version de schéma conservée. Les crédits et notes eux-mêmes sont des colonnes `DECIMAL`, pas du JSON ni du `FLOAT`.

## Pipeline métier

1. **Éligibilité** : vérifier admission, prérequis, inscription administrative active et programme/niveau ouverts.
2. **Inscription pédagogique** : figer les UE obligatoires, options choisies et ECUE applicables au semestre; contrôler capacité/options et prérequis.
3. **Évaluations** : associer les épreuves à un ECUE, une session et une période; permettre plusieurs notes selon configuration; gérer absences/dispensations avec statuts explicites.
4. **Calcul ECUE** : normaliser les notes sur l'échelle configurée, appliquer poids et règles de tentative, enregistrer moyenne non arrondie et valeur publiée arrondie selon le point d'arrondi défini.
5. **Calcul UE** : agréger les ECUE avec leurs coefficients; appliquer seuil, conditions de validation et traitement des ECUE manquants.
6. **Rattrapage** : contrôler l'éligibilité et la session; garder toutes les tentatives; calculer la note retenue selon la règle configurée, sans écraser l'originale.
7. **Validation semestre/année** : évaluer seuils, crédits, UE obligatoires et compensation autorisée. Produire un résultat explicable avec raisons et version de règles.
8. **Décision du jury** : proposer un résultat calculé, puis enregistrer la décision humaine (validation, ajournement, dérogation, mention ou autre code configuré) avec auteur, date et motif. Le jury peut déroger sans modifier les notes sources.
9. **Progression et diplôme** : calculer l'éligibilité à partir des résultats validés et crédits acquis; délivrer uniquement après décision et vérifications exigées.
10. **Relevé** : produire une photographie immuable des résultats, crédits, règles et décision; une réédition est une version distincte.

## Crédits et compensation

Différencier crédits proposés au catalogue, crédits inscrits, crédits tentés et crédits acquis. Le crédit n'est acquis que par résultat UE validé ou décision de jury équivalente selon règle explicite. Compensation peut être paramétrée à un seul niveau (ECUE→UE, UE→semestre, semestre→année) ou interdite, avec seuil minimal et exclusions. Aucun calcul ne doit supposer que moyenne ≥ 10/20 suffit. Le cumul des crédits acquis doit être idempotent et retracer les UE/tentatives qui le composent.

## Précision et audit

Stocker score, maximum, moyenne, coefficient et crédits en `DECIMAL` avec précision documentée. Éviter conversion flottante avant persistance; choisir bibliothèque décimale ou calcul entier à échelle fixe après analyse de dépendances. Le moteur retourne aussi valeurs intermédiaires utiles. Chaque modification d'une note validée exige permission, motif, auteur, horodatage et événement d'audit append-only. Résultats officiels et relevés publiés ne sont pas recalculés silencieusement lorsque des règles changent.

## Décisions à confirmer par établissement

- Échelle, notes éliminatoires, seuils de validation et politique d'arrondi.
- Poids et nombre des contrôles, examens terminaux et travaux pratiques.
- Règles absence justifiée/non justifiée, fraude, dispense et note manquante.
- Sessions autorisées, éligibilité au rattrapage et note retenue après rattrapage.
- Compensation et capitalisation à chaque niveau, UE non compensables.
- Crédits par UE/niveau/programme, crédits minimum et passage/redoublement.
- Admission conditionnelle, équivalences, transferts de crédits et doubles cursus.
- Conditions de mémoire/stage, délibération, dérogation et obtention du diplôme.
- Libellés et portée juridique des décisions de jury et documents émis.

Ces paramètres ne sont pas décidés dans cette conception; ils doivent être validés avec chaque établissement et, si nécessaire, l'autorité réglementaire compétente.
