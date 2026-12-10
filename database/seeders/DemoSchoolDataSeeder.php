<?php

namespace Database\Seeders;

use App\Models\Domain\Schools\Models\School;
use App\Models\Role;
use App\Models\User;
use App\Support\AccessControl\SchoolRoleRegistry;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\Permission\PermissionRegistrar;

class DemoSchoolDataSeeder extends Seeder
{
    public function run(SchoolRoleRegistry $roleRegistry): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Demo school data can only be seeded in local or testing environments.');
        }

        $school = School::query()->where('slug', 'demo-school')->firstOrFail();
        $admin = User::query()->where('email', 'admin@demo-school.test')->firstOrFail();
        $studentUser = User::query()->where('email', 'student@demo-school.test')->firstOrFail();
        $student = DB::table('student_profiles')->where('user_id', $studentUser->getKey())->first();
        $studentId = $student->student_id;
        $registrar = app(PermissionRegistrar::class);

        $year = $this->upsert('academic_years', ['school_id' => $school->getKey(), 'name' => '2026-2027'], [
            'starts_on' => '2026-09-01', 'ends_on' => '2027-06-30', 'status' => 'active',
        ]);
        $period = $this->upsert('academic_periods', ['academic_year_id' => $year['id'], 'name' => 'Premier trimestre'], [
            'school_id' => $school->getKey(), 'type' => 'trimester', 'starts_on' => '2026-09-01',
            'ends_on' => '2026-12-20', 'grade_entry_deadline' => '2026-12-15', 'bulletin_publish_at' => '2026-12-20', 'status' => 'active',
        ]);
        $level = $this->upsert('school_levels', ['school_id' => $school->getKey(), 'cycle' => 'secondaire', 'name' => 'Sixième'], [
            'code' => '6E', 'position' => 1, 'is_active' => true,
        ]);
        $room = $this->upsert('school_rooms', ['school_id' => $school->getKey(), 'name' => 'Salle A1'], [
            'building' => 'Bâtiment A', 'capacity' => 40, 'is_active' => true,
        ]);

        $teacher = User::query()->updateOrCreate(['email' => 'teacher@demo-school.test'], [
            'name' => 'Demo Teacher', 'password' => 'Teacher123!', 'email_verified_at' => now(),
            'is_active' => true, 'must_change_password' => false,
        ]);
        $membership = $this->upsert('school_memberships', ['school_id' => $school->getKey(), 'user_id' => $teacher->getKey()], [
            'status' => 'active', 'joined_at' => now(),
        ]);
        $roleRegistry->syncSchoolRoles($school);
        $this->assignRole($teacher, 'Teacher', $school->getKey(), $registrar);
        $this->upsert('teacher_profiles', ['school_membership_id' => $membership['id']], [
            'phone' => '+229 01 00 00 00', 'address' => 'Cotonou', 'qualifications' => json_encode(['Licence en mathématiques']),
            'specialties' => json_encode(['Mathématiques']), 'professional_status' => 'active', 'hired_on' => '2024-09-01',
        ]);
        $this->upsert('teacher_availabilities', [
            'school_id' => $school->getKey(), 'school_membership_id' => $membership['id'], 'day_of_week' => 1, 'starts_at' => '08:00:00',
        ], ['ends_at' => '12:00:00', 'is_available' => true, 'note' => 'Disponibilité du lundi matin']);

        $class = $this->upsert('school_classes', ['school_id' => $school->getKey(), 'academic_year_id' => $year['id'], 'name' => '6e A'], [
            'level' => 'Sixième', 'school_level_id' => $level['id'], 'capacity' => 40,
            'teacher_membership_id' => $membership['id'], 'room_id' => $room['id'], 'status' => 'active',
        ]);
        DB::table('enrollments')->where('school_id', $school->getKey())->where('student_id', $studentId)
            ->whereNull('academic_year_id')->update(['academic_year_id' => $year['id'], 'school_class_id' => $class['id'], 'enrollment_number' => 'DEMO-2026-0001', 'updated_at' => now()]);
        $enrollment = $this->upsert('enrollments', ['school_id' => $school->getKey(), 'student_id' => $studentId, 'academic_year_id' => $year['id']], [
            'school_class_id' => $class['id'], 'status' => 'active', 'started_at' => '2026-09-01', 'ended_at' => null,
            'enrollment_number' => 'DEMO-2026-0001', 'reviewed_by_user_id' => $admin->getKey(), 'reviewed_at' => now(),
            'registration_fee_amount' => 15000, 'registration_fee_currency' => 'XOF', 'registration_fee_status' => 'paid',
            'medical_information' => json_encode(['allergies' => [], 'notes' => 'Aucune information particulière']),
        ]);

        $subjects = [];
        foreach ([['MAT', 'Mathématiques'], ['FRA', 'Français'], ['SVT', 'Sciences de la vie']] as [$code, $name]) {
            $subject = $this->upsert('subjects', ['school_id' => $school->getKey(), 'code' => $code], [
                'name' => $name, 'description' => "Cours de $name", 'status' => 'active',
            ]);
            $subjects[] = $subject;
            $this->upsert('subject_levels', ['subject_id' => $subject['id'], 'school_level_id' => $level['id']], [
                'school_id' => $school->getKey(), 'coefficient' => 2, 'maximum_score' => 20, 'is_required' => true,
            ]);
            $this->upsert('class_subjects', ['school_class_id' => $class['id'], 'subject_id' => $subject['id']], [
                'school_id' => $school->getKey(), 'teacher_membership_id' => $membership['id'],
                'coefficient' => 2, 'maximum_score' => 20, 'is_required' => true, 'status' => 'active',
            ]);
        }

        $evaluation = $this->upsert('evaluations', ['school_id' => $school->getKey(), 'name' => 'Devoir 1 - Mathématiques'], [
            'academic_year_id' => $year['id'], 'academic_period_id' => $period['id'], 'school_class_id' => $class['id'],
            'subject_id' => $subjects[0]['id'], 'teacher_membership_id' => $membership['id'], 'type' => 'interrogation',
            'scheduled_at' => '2026-10-15 09:00:00', 'maximum_score' => 20, 'coefficient' => 2,
            'description' => 'Évaluation de démonstration', 'sequence_number' => 1, 'status' => 'published',
            'created_by_user_id' => $teacher->getKey(), 'published_at' => now(), 'closed_at' => now(),
        ]);
        $grade = $this->upsert('grades', ['school_id' => $school->getKey(), 'enrollment_id' => $enrollment['id'], 'evaluation_id' => $evaluation['id']], [
            'score' => 16, 'maximum_score' => 20, 'recorded_at' => now(), 'status' => 'validated', 'mark_status' => 'graded',
            'entered_by_user_id' => $teacher->getKey(), 'validated_by_user_id' => $admin->getKey(), 'validated_at' => now(),
            'teacher_comment' => 'Bon travail.',
        ]);
        $this->upsert('grade_change_audits', ['grade_id' => $grade['id'], 'new_score' => 16], [
            'school_id' => $school->getKey(), 'evaluation_id' => $evaluation['id'], 'enrollment_id' => $enrollment['id'],
            'old_score' => null, 'old_mark_status' => null, 'new_mark_status' => 'graded',
            'changed_by_user_id' => $teacher->getKey(), 'reason' => 'Saisie initiale de la note',
        ]);
        $this->upsert('school_grade_settings', ['school_id' => $school->getKey()], [
            'regime' => 'trimestrial', 'default_maximum_score' => 20,
            'evaluation_types' => json_encode([
                ['key' => 'interrogation', 'label' => 'Interrogation', 'active' => true],
                ['key' => 'devoir_surveille', 'label' => 'Devoir surveillé', 'active' => true],
                ['key' => 'composition', 'label' => 'Composition', 'active' => true],
            ]),
            'evaluation_counts' => json_encode(['interrogation' => 3, 'devoir_surveille' => 2, 'composition' => 1]),
            'grading_rules' => json_encode(['minimum' => 0, 'maximum' => 20]),
            'rounding_rules' => json_encode(['decimals' => 2]), 'ranking_rules' => json_encode(['enabled' => true]),
        ]);
        $this->upsert('grade_subject_averages', ['enrollment_id' => $enrollment['id'], 'subject_id' => $subjects[0]['id'], 'scope_key' => 'period:'.$period['id']], [
            'school_id' => $school->getKey(), 'school_class_id' => $class['id'], 'academic_year_id' => $year['id'],
            'academic_period_id' => $period['id'], 'average' => 16, 'weighted_points' => 32,
            'subject_coefficient' => 2, 'evaluated_count' => 1, 'rank' => 1, 'calculated_at' => now(),
        ]);
        $this->upsert('grade_enrollment_summaries', ['enrollment_id' => $enrollment['id'], 'scope_key' => 'period:'.$period['id']], [
            'school_id' => $school->getKey(), 'school_class_id' => $class['id'], 'academic_year_id' => $year['id'],
            'academic_period_id' => $period['id'], 'average' => 16, 'total_points' => 32,
            'coefficient_total' => 2, 'evaluated_subject_count' => 1, 'rank' => 1, 'calculated_at' => now(),
        ]);
        $this->upsert('academic_decisions', ['academic_year_id' => $year['id'], 'enrollment_id' => $enrollment['id']], [
            'school_id' => $school->getKey(), 'decision' => 'pending', 'next_school_class_id' => null,
            'comment' => 'Décision à prendre en fin d’année.', 'decided_by_user_id' => $admin->getKey(), 'decided_at' => null,
        ]);
        $bulletin = $this->upsert('bulletins', ['school_id' => $school->getKey(), 'enrollment_id' => $enrollment['id'], 'academic_period_id' => $period['id']], [
            'academic_year_id' => $year['id'], 'file_path' => 'demo/bulletins/demo-student.pdf', 'published_at' => now(),
            'status' => 'published', 'snapshot' => json_encode(['average' => 16, 'rank' => 1]), 'average' => 16,
            'rank' => 1, 'generated_by_user_id' => $admin->getKey(), 'validated_by_user_id' => $admin->getKey(), 'validated_at' => now(),
        ]);

        $this->upsert('attendances', ['school_id' => $school->getKey(), 'enrollment_id' => $enrollment['id'], 'attendance_date' => '2026-12-01'], [
            'status' => 'present', 'occurred_at' => '2026-12-01 08:00:00', 'note' => null, 'late_minutes' => 0,
            'justification_status' => 'not_required', 'marked_by_user_id' => $teacher->getKey(),
        ]);
        $this->upsert('attendances', ['school_id' => $school->getKey(), 'enrollment_id' => $enrollment['id'], 'attendance_date' => '2026-12-02'], [
            'status' => 'late', 'occurred_at' => '2026-12-02 08:20:00', 'note' => 'Retard de 20 minutes', 'late_minutes' => 20,
            'justification_status' => 'not_required', 'marked_by_user_id' => $teacher->getKey(),
        ]);

        $timetable = $this->upsert('timetables', ['school_id' => $school->getKey(), 'school_class_id' => $class['id'], 'name' => 'Emploi du temps 6e A'], ['status' => 'published']);
        foreach (array_slice($subjects, 0, 2) as $index => $subject) {
            $this->upsert('timetable_slots', ['timetable_id' => $timetable['id'], 'day_of_week' => $index + 1, 'starts_at' => '08:00:00'], [
                'subject_id' => $subject['id'], 'ends_at' => '10:00:00', 'room' => 'Salle A1',
            ]);
        }

        $homework = $this->upsert('homework', ['school_id' => $school->getKey(), 'title' => 'Exercices de fractions'], [
            'school_class_id' => $class['id'], 'subject_id' => $subjects[0]['id'], 'instructions' => 'Faire les exercices 1 à 5.',
            'due_at' => now()->addDays(7), 'allow_submissions' => true, 'status' => 'published',
            'created_by_user_id' => $teacher->getKey(), 'published_at' => now(),
        ]);
        $this->upsert('homework_submissions', ['homework_id' => $homework['id'], 'enrollment_id' => $enrollment['id']], [
            'body' => 'Réponses de démonstration.', 'file_path' => null, 'status' => 'reviewed', 'submitted_at' => now(),
            'completion_status' => 'done', 'completion_note' => 'Exercices terminés', 'completion_marked_at' => now(),
            'reviewed_by_user_id' => $teacher->getKey(), 'teacher_feedback' => 'Bien joué.', 'reviewed_at' => now(),
        ]);
        $this->upsert('class_journal_entries', ['school_id' => $school->getKey(), 'school_class_id' => $class['id'], 'subject_id' => $subjects[0]['id'], 'studied_on' => '2026-12-01'], [
            'created_by_user_id' => $teacher->getKey(), 'lesson' => 'Fractions et opérations', 'observations' => 'Classe participative.', 'published_at' => now(),
        ]);

        $category = $this->upsert('fee_categories', ['school_id' => $school->getKey(), 'name' => 'Scolarité'], ['description' => 'Frais de scolarité']);
        $fee = $this->upsert('fees', ['school_id' => $school->getKey(), 'name' => 'Tranche 1'], [
            'academic_year_id' => $year['id'], 'school_class_id' => $class['id'], 'fee_category_id' => $category['id'],
            'type' => 'tuition', 'amount' => 50000, 'currency' => 'XOF', 'due_at' => '2026-10-01 23:59:59', 'is_active' => true,
        ]);
        $payment = $this->upsert('payments', ['school_id' => $school->getKey(), 'reference' => 'PAY-DEMO-0001'], [
            'amount' => 20000, 'currency' => 'XOF', 'status' => 'validated', 'paid_at' => now()->subDays(3),
            'method' => 'mobile_money', 'receipt_number' => 'REC-DEMO-0001', 'recorded_by_user_id' => $admin->getKey(),
        ]);
        $this->upsert('payment_allocations', ['payment_id' => $payment['id'], 'enrollment_id' => $enrollment['id'], 'fee_id' => $fee['id']], ['amount' => 20000]);
        $this->upsert('payment_audit_events', ['payment_id' => $payment['id'], 'event' => 'validated'], [
            'user_id' => $admin->getKey(), 'details' => json_encode(['reference' => 'PAY-DEMO-0001']), 'occurred_at' => now()->subDays(3),
        ]);

        Storage::disk('local')->put('demo/bulletins/demo-student.pdf', "%PDF-1.4\nDemo bulletin\n%%EOF");
        Storage::disk('local')->put('demo/documents/attestation-demo.pdf', "%PDF-1.4\nDemo document\n%%EOF");
        $this->upsert('documents', ['school_id' => $school->getKey(), 'title' => 'Attestation de scolarité - démonstration'], [
            'student_id' => $studentId, 'enrollment_id' => $enrollment['id'], 'category' => 'attestation',
            'file_path' => 'demo/documents/attestation-demo.pdf', 'original_name' => 'attestation-demo.pdf', 'mime_type' => 'application/pdf',
            'file_size' => 38, 'parent_accessible' => true, 'student_accessible' => true, 'is_confidential' => false,
            'uploaded_by_user_id' => $admin->getKey(),
        ]);
        $document = DB::table('documents')->where('school_id', $school->getKey())->where('title', 'Attestation de scolarité - démonstration')->first();
        $this->upsert('enrollment_document_reviews', ['enrollment_id' => $enrollment['id'], 'document_id' => $document->id], [
            'school_id' => $school->getKey(), 'is_verified' => true, 'review_note' => 'Document de démonstration vérifié.',
            'reviewed_by_user_id' => $admin->getKey(), 'reviewed_at' => now(),
        ]);

        $parentUser = User::query()->where('email', 'parent@demo-school.test')->firstOrFail();
        $parentProfile = DB::table('parent_profiles')->where('user_id', $parentUser->getKey())->first();
        $parentStudent = DB::table('parent_students')->where('parent_profile_id', $parentProfile->id)->where('student_id', $studentId)->first();
        $this->upsert('parent_student_permission_histories', [
            'parent_student_id' => $parentStudent->id, 'school_id' => $school->getKey(), 'permission' => 'grades', 'new_allowed' => true,
        ], ['old_allowed' => false, 'changed_by_user_id' => $admin->getKey(), 'reason' => 'Autorisation initiale de démonstration']);

        $announcement = $this->upsert('school_announcements', ['school_id' => $school->getKey(), 'title' => 'Bienvenue sur SchollFollow'], [
            'author_user_id' => $admin->getKey(), 'body' => 'Les informations de démonstration sont disponibles dans votre portail.',
            'audience' => 'all', 'status' => 'published', 'published_at' => now(),
        ]);
        $this->upsert('notification_preferences', ['school_id' => $school->getKey(), 'user_id' => $studentUser->getKey(), 'notification_type' => 'homework'], ['channels' => json_encode(['internal', 'email'])]);
        $this->upsert('notification_preferences', ['school_id' => $school->getKey(), 'user_id' => $teacher->getKey(), 'notification_type' => 'attendance'], ['channels' => json_encode(['internal'])]);
        $this->upsert('notifications', ['id' => DB::table('notifications')->where('notifiable_id', $studentUser->getKey())->where('type', 'demo.announcement')->value('id') ?? (string) Str::uuid()], [
            'type' => 'demo.announcement', 'notifiable_type' => User::class, 'notifiable_id' => $studentUser->getKey(),
            'data' => json_encode(['school_id' => $school->getKey(), 'announcement_id' => $announcement['id'], 'title' => $announcement['title'], 'message' => 'Bienvenue dans votre portail.']),
            'read_at' => null,
        ]);
        $this->upsert('report_exports', ['school_id' => $school->getKey(), 'user_id' => $admin->getKey(), 'report_type' => 'academic', 'format' => 'csv'], [
            'filters' => json_encode(['academic_year_id' => $year['id']]), 'generated_at' => now(),
        ]);

        $this->command?->info('Données métier de démonstration ajoutées pour demo-school (idempotent).');
        $this->command?->line('  Enseignant : teacher@demo-school.test / Teacher123!');
        $this->command?->line('  IDs utiles — école: '.$school->getKey().', année: '.$year['id'].', classe: '.$class['id'].', inscription: '.$enrollment['id'].', examen: '.$evaluation['id'].', devoir: '.$homework['id'].', frais: '.$fee['id'].', paiement: '.$payment['id'].', bulletin: '.$bulletin['id']);
    }

    /** @param array<string, mixed> $identity @param array<string, mixed> $values @return array<string, mixed> */
    private function upsert(string $table, array $identity, array $values): array
    {
        $existing = DB::table($table)->where($identity)->first();
        $now = now();

        if ($existing !== null) {
            $updates = $values;
            if (Schema::hasColumn($table, 'updated_at')) {
                $updates['updated_at'] = $now;
            }
            DB::table($table)->where($identity)->update($updates);

            return [...(array) $existing, ...$values];
        }

        $record = [...$identity, ...$values];
        if (Schema::hasColumn($table, 'id') && ! array_key_exists('id', $record)) {
            $record['id'] = (string) Str::uuid();
        }
        if (Schema::hasColumn($table, 'created_at')) {
            $record['created_at'] ??= $now;
        }
        if (Schema::hasColumn($table, 'updated_at')) {
            $record['updated_at'] ??= $now;
        }
        DB::table($table)->insert($record);

        return $record;
    }

    private function assignRole(User $user, string $roleName, string $schoolId, PermissionRegistrar $registrar): void
    {
        $previousTeamId = $registrar->getPermissionsTeamId();
        $registrar->setPermissionsTeamId($schoolId);

        try {
            $user->unsetRelation('roles')->unsetRelation('permissions');
            $user->syncRoles([Role::findByName($roleName, 'api')]);
        } finally {
            $registrar->setPermissionsTeamId($previousTeamId);
            $user->unsetRelation('roles')->unsetRelation('permissions');
        }
    }
}
