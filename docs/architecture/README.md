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
