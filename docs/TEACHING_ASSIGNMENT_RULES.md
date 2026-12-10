# Règles d’affectation des matières aux enseignants

Une affectation de matière relie une classe, une matière et, si elle est renseignée, une adhésion d’enseignant (`class_subjects.teacher_membership_id`). La limite est configurée sur chaque classe par `teacher_subject_limit`.

## Règle appliquée

- Cycle secondaire : une matière par enseignant et par classe par défaut.
- Cycle primaire : aucune limite par défaut; un enseignant peut donc être affecté à toutes les matières de sa classe.
- Exception décidée par l’administration : régler la classe à `2`, `3` ou une autre limite entière positive (maximum 100).
- `null` signifie aucune limite. Les affectations sans enseignant (`teacher_membership_id: null`) ne comptent pas dans la limite.

Lors de la création d’une classe, l’API déduit le défaut du cycle du niveau : un cycle dont le nom contient `prim` reçoit `null`; les autres cycles reçoivent `1`. L’administration peut fournir la limite directement à la création ou modifier la classe ensuite. La migration rend aussi les classes primaires existantes polyvalentes.

## Modifier la limite d’une classe

```http
PATCH /api/v1/schools/{school}/classes/{schoolClass}
Authorization: Bearer {JWT_ADMIN}
Content-Type: application/json
Accept: application/json
```

Exemple : autoriser un enseignant à prendre trois matières dans cette classe :

```json
{
  "teacher_subject_limit": 3
}
```

Pour autoriser la polyvalence complète :

```json
{
  "teacher_subject_limit": null
}
```

La réponse de lecture de classe inclut `teacher_subject_limit` pour afficher la règle courante.

## Affecter une matière

L’affectation de matière se fait sur la route de la classe :

```http
POST /api/v1/schools/{school}/classes/{schoolClass}/subjects
Authorization: Bearer {JWT_ADMIN}
Content-Type: application/json
Accept: application/json
```

```json
{
  "subject_id": "UUID_MATIERE",
  "teacher_membership_id": "UUID_ADHESION_ENSEIGNANT"
}
```

`teacher_membership_id` est l’identifiant de l’adhésion de l’enseignant dans cette école, pas l’identifiant du profil enseignant ni celui de son compte utilisateur. La matière doit déjà être configurée pour le niveau de la classe.

Avec une limite `1`, la première matière de cet enseignant est acceptée; une deuxième retourne `422`. Avec une limite `3`, les trois premières sont acceptées et la quatrième retourne `422`. En primaire (`null`), le nombre de matières n’est pas limité.

Si l’administration baisse la limite en dessous du nombre de matières déjà affectées à un même enseignant, l’API refuse la modification avec `409`. Elle doit d’abord réaffecter ou archiver les matières excédentaires.

## Parcours de test conseillé

1. Créer un niveau avec le cycle `secondaire`, puis une classe sans fournir `teacher_subject_limit`: la réponse doit contenir `1`.
2. Modifier la classe avec `teacher_subject_limit: 2`.
3. Affecter deux matières à la même adhésion d’enseignant; les deux opérations doivent réussir.
4. Tenter une troisième affectation pour ce même enseignant dans la classe; l’API doit répondre `422`.
5. Modifier la classe en cycle `primaire` sans envoyer de limite (ou régler `teacher_subject_limit` à `null`); les affectations de plusieurs matières doivent alors réussir.
6. Tenter de fixer la limite à `1` tant que plusieurs matières restent affectées au même enseignant; l’API doit répondre `409`.

Les affectations d’autres classes ne sont pas prises en compte : la limite s’applique par enseignant et par classe, pas au nombre total de matières qu’un enseignant enseigne dans l’école.

## Éviter deux cours en même temps dans une classe

L’emploi du temps d’une classe est composé de créneaux qui indiquent le jour, l’heure de début, l’heure de fin, la matière et éventuellement la salle. Deux créneaux du même emploi du temps ne peuvent pas se chevaucher, même s’ils concernent deux enseignants différents. Un cours qui se termine à `09:00` peut être suivi d’un autre qui commence à `09:00`.

L’administration peut créer et gérer les emplois du temps avec ces routes :

| Méthode | Route | Permission |
|---|---|---|
| `GET` | `/api/v1/schools/{school}/classes/{schoolClass}/timetables` | `timetables.view` |
| `POST` | `/api/v1/schools/{school}/classes/{schoolClass}/timetables` | `timetables.manage` |
| `GET` | `/api/v1/schools/{school}/timetables/{timetable}/slots` | `timetables.view` |
| `POST` | `/api/v1/schools/{school}/timetables/{timetable}/slots` | `timetables.manage` |
| `PATCH`, `DELETE` | `/api/v1/schools/{school}/timetables/{timetable}/slots/{slot}` | `timetables.manage` |
| `POST` | `/api/v1/schools/{school}/timetables/{timetable}/publish` | `timetables.publish` |

Créer un emploi du temps brouillon :

```json
{"name":"Emploi du temps 5e A - trimestre 1"}
```

Ajouter un cours d’anglais de 08:00 à 09:00 :

```json
{
  "subject_id":"UUID_MATIERE_ANGLAIS",
  "day_of_week":1,
  "starts_at":"08:00",
  "ends_at":"09:00",
  "room":"Salle 5e A"
}
```

La matière doit d’abord être affectée à la classe. Si un autre cours de cette classe occupe déjà une partie de cette plage le même jour, l’API refuse le créneau avec `422`. Une fois complet, `POST .../publish` publie le nouvel emploi du temps et archive celui qui était publié précédemment pour cette classe. Seul l’emploi du temps publié est rendu dans les portails enseignants et élèves.

Par exemple, après un cours d’anglais le lundi de `08:00` à `09:00`, un autre cours de cette classe le lundi de `08:30` à `09:30` est refusé. Un cours suivant peut commencer exactement à `09:00`.
