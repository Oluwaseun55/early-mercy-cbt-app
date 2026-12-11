<?php

namespace Tests\Feature;

use App\Models\{Attempt, Exam, SchoolClass, Score, Student, Subject, Teacher, TeacherSubject, Term};
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MarkEntryAndReportPrintingTest extends TestCase
{
    private SchoolClass $class;
    private Subject $subject;
    private Exam $exam;
    private Student $student;
    private Term $term;

    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite']);
        config(['database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');
        $this->artisan('migrate:fresh', ['--database' => 'sqlite']);

        $this->class = SchoolClass::create(['name' => 'JSS 1']);
        $this->subject = Subject::create(['name' => 'Mathematics']);
        $this->class->subjects()->attach($this->subject->id);
        $this->term = Term::create(['session' => '2026/2027', 'name' => 'First Term', 'is_current' => true]);
        $this->student = Student::create([
            'school_class_id' => $this->class->id,
            'admission_no' => 'EMC12345',
            'name' => 'Test Student',
            'password' => 'not-used-in-test',
        ]);
        $this->exam = Exam::create([
            'school_class_id' => $this->class->id,
            'subject_id' => $this->subject->id,
            'title' => 'CBT',
            'objective_count' => 1,
            'objective_minutes' => 20,
            'theory_minutes' => 30,
            'objective_total' => 10,
            'theory_total' => 5,
        ]);
    }

    public function test_admin_can_save_a_students_test_and_exam_marks(): void
    {
        $this->withSession(['admin_id' => 1])
            ->get(route('admin.marksheets'))
            ->assertOk()
            ->assertViewIs('admin.mark-sheets')
            ->assertSee($this->subject->name);

        $this->get(route('admin.sheet', [$this->class, $this->subject]))
            ->assertOk()
            ->assertViewIs('teacher.sheet')
            ->assertSee('Save marks');

        $this->post(route('admin.sheet.save', [$this->class, $this->subject]), [
            'scores' => [
                $this->student->id => ['ca1' => 10, 'ca2' => 15, 'ca3' => 5, 'exam' => 70],
            ],
        ])
            ->assertRedirect();

        $this->assertDatabaseHas('scores', [
            'student_id' => $this->student->id,
            'subject_id' => $this->subject->id,
            'term_id' => $this->term->id,
            'ca1' => 10,
            'ca2' => 15,
            'ca3' => 5,
            'exam' => 70,
        ]);
    }

    public function test_admin_can_preview_and_import_class_subject_marks_from_csv(): void
    {
        $this->withSession(['admin_id' => 1])
            ->get(route('admin.sheet.template', [$this->class, $this->subject]))
            ->assertOk()
            ->assertSee('admission_no,name,ca1,ca2,ca3,exam');

        $file = UploadedFile::fake()->createWithContent(
            'marks.csv',
            "admission_no,name,ca1,ca2,ca3,exam\nEMC12345,Test Student,10,15,5,\n"
        );
        $this->post(route('admin.sheet.import.preview', [$this->class, $this->subject]), ['file' => $file])
            ->assertRedirect(route('admin.sheet.import', [$this->class, $this->subject]));

        $this->get(route('admin.sheet.import', [$this->class, $this->subject]))
            ->assertOk()
            ->assertSee('Ready');
        $this->assertDatabaseCount('scores', 0);

        $this->post(route('admin.sheet.import.confirm', [$this->class, $this->subject]))
            ->assertRedirect(route('admin.sheet', [$this->class, $this->subject]));
        $this->assertDatabaseHas('scores', [
            'student_id' => $this->student->id,
            'subject_id' => $this->subject->id,
            'term_id' => $this->term->id,
            'ca1' => 10,
            'ca2' => 15,
            'ca3' => 5,
            'exam' => null,
        ]);
    }

    public function test_admin_can_download_a_cbt_template_with_roster_and_app_filled_scores(): void
    {
        Attempt::create([
            'exam_id' => $this->exam->id,
            'student_id' => $this->student->id,
            'objective_question_ids' => [],
            'objective_answers' => [],
            'option_orders' => [],
            'objective_score' => 8,
            'status' => 'theory_expired',
        ]);

        $this->withSession(['admin_id' => 1])
            ->get(route('admin.sheet.template', [$this->class, $this->subject, 'exam_id' => $this->exam->id]))
            ->assertOk()
            ->assertSee('admission_no,name,ca1,ca2,ca3,cbt_score,theory_score')
            ->assertSee('EMC12345,"Test Student",,,,8,', false);
    }

    public function test_admin_can_import_ca_and_theory_from_cbt_csv_and_app_computes_exam_mark(): void
    {
        $attempt = Attempt::create([
            'exam_id' => $this->exam->id,
            'student_id' => $this->student->id,
            'objective_question_ids' => [],
            'objective_answers' => [],
            'option_orders' => [],
            'objective_score' => 8,
            'status' => 'theory_expired',
        ]);
        $file = UploadedFile::fake()->createWithContent(
            'marks.csv',
            "admission_no,name,ca1,ca2,ca3,cbt_score,theory_score\nEMC12345,Test Student,10,15,5,8,3\n"
        );
        $routeParams = [$this->class, $this->subject];

        $this->withSession(['admin_id' => 1])
            ->post(route('admin.sheet.import.preview', $routeParams), ['file' => $file, 'exam_id' => $this->exam->id])
            ->assertRedirect(route('admin.sheet.import', array_merge($routeParams, ['exam_id' => $this->exam->id])));

        $this->get(route('admin.sheet.import', array_merge($routeParams, ['exam_id' => $this->exam->id])))
            ->assertOk()
            ->assertSee('50');
        $this->assertDatabaseCount('scores', 0);

        $this->post(route('admin.sheet.import.confirm', $routeParams), ['exam_id' => $this->exam->id])
            ->assertRedirect(route('admin.sheet', $routeParams));

        $this->assertDatabaseHas('attempts', [
            'id' => $attempt->id,
            'theory_score' => 3,
            'status' => 'completed',
        ]);
        $this->assertDatabaseHas('scores', [
            'student_id' => $this->student->id,
            'subject_id' => $this->subject->id,
            'term_id' => $this->term->id,
            'ca1' => 10,
            'ca2' => 15,
            'ca3' => 5,
            'exam' => 50,
        ]);
    }

    public function test_cbt_csv_cannot_override_the_app_calculated_objective_score(): void
    {
        Attempt::create([
            'exam_id' => $this->exam->id,
            'student_id' => $this->student->id,
            'objective_question_ids' => [],
            'objective_answers' => [],
            'option_orders' => [],
            'objective_score' => 8,
            'status' => 'theory_expired',
        ]);
        $file = UploadedFile::fake()->createWithContent(
            'marks.csv',
            "admission_no,name,ca1,ca2,ca3,cbt_score,theory_score\nEMC12345,Test Student,12,,,7,3\n"
        );
        $routeParams = [$this->class, $this->subject];

        $this->withSession(['admin_id' => 1])
            ->post(route('admin.sheet.import.preview', $routeParams), ['file' => $file, 'exam_id' => $this->exam->id])
            ->assertRedirect(route('admin.sheet.import', array_merge($routeParams, ['exam_id' => $this->exam->id])));

        $this->get(route('admin.sheet.import', array_merge($routeParams, ['exam_id' => $this->exam->id])))
            ->assertOk()
            ->assertSee('CBT score does not match the app record');
        $this->post(route('admin.sheet.import.confirm', $routeParams), ['exam_id' => $this->exam->id])
            ->assertRedirect(route('admin.sheet.import', array_merge($routeParams, ['exam_id' => $this->exam->id])))
            ->assertSessionHas('error');
        $this->assertDatabaseCount('scores', 0);
    }

    public function test_ca_marks_can_be_imported_even_when_a_student_has_not_finished_the_cbt(): void
    {
        $attempt = Attempt::create([
            'exam_id' => $this->exam->id,
            'student_id' => $this->student->id,
            'objective_question_ids' => [],
            'objective_answers' => [],
            'option_orders' => [],
            'objective_score' => 0,
            'status' => 'objective',
        ]);
        $file = UploadedFile::fake()->createWithContent(
            'marks.csv',
            "admission_no,name,ca1,ca2,ca3,cbt_score,theory_score\nEMC12345,Test Student,10,,,,\n"
        );
        $routeParams = [$this->class, $this->subject];

        $this->withSession(['admin_id' => 1])
            ->post(route('admin.sheet.import.preview', $routeParams), ['file' => $file, 'exam_id' => $this->exam->id])
            ->assertRedirect(route('admin.sheet.import', array_merge($routeParams, ['exam_id' => $this->exam->id])));
        $this->post(route('admin.sheet.import.confirm', $routeParams), ['exam_id' => $this->exam->id])
            ->assertRedirect(route('admin.sheet', $routeParams));

        $this->assertDatabaseHas('scores', [
            'student_id' => $this->student->id,
            'subject_id' => $this->subject->id,
            'term_id' => $this->term->id,
            'ca1' => 10,
            'exam' => null,
        ]);
        $this->assertDatabaseHas('attempts', ['id' => $attempt->id, 'status' => 'objective']);
    }

    public function test_invalid_csv_mark_blocks_the_entire_class_subject_import(): void
    {
        $file = UploadedFile::fake()->createWithContent(
            'marks.csv',
            "admission_no,ca1,ca2,ca3,exam\nEMC12345,16,8,4,60\n"
        );
        $this->withSession(['admin_id' => 1])
            ->post(route('admin.sheet.import.preview', [$this->class, $this->subject]), ['file' => $file])
            ->assertRedirect(route('admin.sheet.import', [$this->class, $this->subject]));

        $this->post(route('admin.sheet.import.confirm', [$this->class, $this->subject]))
            ->assertRedirect(route('admin.sheet.import', [$this->class, $this->subject]))
            ->assertSessionHas('error', 'Nothing was imported. Correct every invalid row and preview the file again.');
        $this->assertDatabaseCount('scores', 0);
    }

    public function test_admin_can_import_the_combined_cbt_score_scaled_to_seventy(): void
    {
        Attempt::create([
            'exam_id' => $this->exam->id,
            'student_id' => $this->student->id,
            'objective_question_ids' => [],
            'objective_answers' => [],
            'option_orders' => [],
            'objective_score' => 8,
            'theory_score' => 3,
            'status' => 'completed',
        ]);

        $this->withSession(['admin_id' => 1])
            ->post(route('admin.sheet.cbt', [$this->class, $this->subject]), ['exam_id' => $this->exam->id])
            ->assertRedirect();

        $this->assertDatabaseHas('scores', [
            'student_id' => $this->student->id,
            'subject_id' => $this->subject->id,
            'term_id' => $this->term->id,
            'exam' => 50,
        ]);
    }

    public function test_assigned_teacher_can_edit_objective_and_theory_marks_in_the_student_row(): void
    {
        $attempt = Attempt::create([
            'exam_id' => $this->exam->id,
            'student_id' => $this->student->id,
            'objective_question_ids' => [],
            'objective_answers' => [],
            'option_orders' => [],
            'objective_score' => 8,
            'theory_score' => null,
            'status' => 'theory',
        ]);
        $teacher = Teacher::create([
            'name' => 'English Teacher',
            'username' => 'english.teacher',
            'password' => 'unused',
        ]);
        TeacherSubject::create([
            'teacher_id' => $teacher->id,
            'school_class_id' => $this->class->id,
            'subject_id' => $this->subject->id,
        ]);

        $this->withSession(['teacher_id' => $teacher->id])
            ->post(route('teacher.sheet.cbt.theory', [$this->class, $this->subject, $this->exam]), [
                'objective_scores' => [$attempt->id => 9],
                'scores' => [$attempt->id => 4],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('attempts', [
            'id' => $attempt->id,
            'objective_score' => 9,
            'theory_score' => 4,
            'status' => 'completed',
        ]);
    }

    public function test_admin_can_upload_theory_scores_for_cbt_attempts(): void
    {
        $attempt = Attempt::create([
            'exam_id' => $this->exam->id,
            'student_id' => $this->student->id,
            'objective_question_ids' => [],
            'objective_answers' => [],
            'option_orders' => [],
            'objective_score' => 8,
            'status' => 'theory_expired',
        ]);
        $file = UploadedFile::fake()->createWithContent(
            'theory-marks.csv',
            "admission_no,name,theory_score\nEMC12345,Test Student,4\n"
        );

        $this->withSession(['admin_id' => 1])
            ->post(route('admin.import.theory-marks.preview', $this->exam), ['file' => $file])
            ->assertRedirect(route('admin.import.theory-marks', $this->exam));
        $this->post(route('admin.import.theory-marks.confirm', $this->exam))
            ->assertRedirect(route('admin.marks', $this->exam));

        $this->assertDatabaseHas('attempts', [
            'id' => $attempt->id,
            'theory_score' => 4,
            'status' => 'completed',
        ]);
    }

    public function test_admin_can_access_objective_scores_before_theory_marks_are_entered(): void
    {
        Attempt::create([
            'exam_id' => $this->exam->id,
            'student_id' => $this->student->id,
            'objective_question_ids' => [],
            'objective_answers' => [],
            'option_orders' => [],
            'objective_score' => 8,
            'status' => 'theory_expired',
        ]);

        $this->withSession(['admin_id' => 1])
            ->get(route('admin.results'))
            ->assertOk()
            ->assertSee('CBT results')
            ->assertSee('8 / 10')
            ->assertSee('Pending');
    }

    public function test_report_card_printing_is_blocked_until_marks_are_complete(): void
    {
        $this->withSession(['admin_id' => 1])
            ->get(route('admin.cards', ['class_id' => $this->class->id, 'term_id' => $this->term->id]))
            ->assertRedirect(route('admin.broadsheet', ['class_id' => $this->class->id, 'term_id' => $this->term->id]))
            ->assertSessionHas('error', 'Complete every required test and exam mark for every student in this class before printing report cards.');

        $this->get(route('admin.card', [$this->student, 'term_id' => $this->term->id]))
            ->assertRedirect(route('admin.broadsheet', ['class_id' => $this->class->id, 'term_id' => $this->term->id]));

        Score::create([
            'student_id' => $this->student->id,
            'subject_id' => $this->subject->id,
            'term_id' => $this->term->id,
            'ca1' => 10,
            'ca2' => 15,
            'ca3' => 5,
            'exam' => 70,
        ]);

        $this->get(route('admin.cards', ['class_id' => $this->class->id, 'term_id' => $this->term->id]))
            ->assertOk()
            ->assertViewIs('report.cards');

        $this->get(route('admin.card', [$this->student, 'term_id' => $this->term->id]))
            ->assertOk()
            ->assertViewIs('report.cards');
    }
}
