<?php

namespace Tests\Feature;

use App\Models\Attempt;
use App\Models\Exam;
use App\Models\ObjectiveQuestion;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminObjectiveQuestionManagementTest extends TestCase
{
    private Exam $exam;
    private Student $student;
    private ObjectiveQuestion $question;

    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite']);
        config(['database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');
        $this->artisan('migrate:fresh', ['--database' => 'sqlite']);

        $class = SchoolClass::create(['name' => 'JSS 1']);
        $subject = Subject::create(['name' => 'Mathematics']);
        $this->student = Student::create([
            'school_class_id' => $class->id,
            'admission_no' => 'EMC12345',
            'name' => 'Test Student',
            'password' => 'password',
        ]);
        $this->exam = Exam::create([
            'school_class_id' => $class->id,
            'subject_id' => $subject->id,
            'title' => 'Midterm',
            'objective_count' => 1,
            'objective_minutes' => 20,
            'theory_minutes' => 30,
            'objective_total' => 1,
            'theory_total' => 0,
            'is_published' => true,
        ]);
        $this->question = $this->exam->objectiveQuestions()->create([
            'question' => 'What is 2 + 2?',
            'option_a' => '4',
            'option_b' => '3',
            'option_c' => '5',
            'option_d' => '6',
            'correct_option' => 'A',
            'mark' => 1,
        ]);
    }

    public function test_admin_can_remove_a_question_used_by_an_attempt_without_breaking_that_attempt(): void
    {
        $this->createAttempt([$this->question->id]);
        $replacement = $this->exam->objectiveQuestions()->create([
            'question' => 'What is 3 + 3?',
            'option_a' => '6',
            'option_b' => '5',
            'option_c' => '7',
            'option_d' => '8',
            'correct_option' => 'A',
            'mark' => 1,
        ]);

        $this->withSession(['admin_id' => 1])
            ->delete(route('admin.objective.delete', $this->question))
            ->assertRedirect(route('admin.questions', $this->exam))
            ->assertSessionHas('success', 'Question removed from future attempts. Existing attempts and results are preserved.');

        $this->assertDatabaseHas('objective_questions', ['id' => $this->question->id, 'is_active' => false]);
        $this->assertDatabaseHas('attempts', ['exam_id' => $this->exam->id]);

        $this->withSession(['student_id' => $this->student->id])
            ->get(route('student.attempt', Attempt::firstOrFail()))
            ->assertOk()
            ->assertSee('What is 2 + 2?');

        $otherStudent = Student::create([
            'school_class_id' => $this->exam->school_class_id,
            'admission_no' => 'EMC67890',
            'name' => 'Another Student',
            'password' => 'password',
        ]);
        $this->withSession(['student_id' => $otherStudent->id])
            ->post(route('student.start', $this->exam))
            ->assertRedirect();

        $newAttempt = Attempt::where('student_id', $otherStudent->id)->firstOrFail();
        $this->assertSame([$replacement->id], $newAttempt->objective_question_ids);
    }

    public function test_editing_a_question_used_by_an_attempt_creates_a_new_version(): void
    {
        $this->createAttempt([$this->question->id]);

        $this->withSession(['admin_id' => 1])
            ->put(route('admin.objective.update', $this->question), [
                'question' => 'What is 5 + 5?',
                'option_a' => '10',
                'option_b' => '9',
                'option_c' => '11',
                'option_d' => '12',
                'correct_option' => 'A',
                'mark' => 2,
            ])
            ->assertRedirect(route('admin.questions', $this->exam))
            ->assertSessionHas('success', 'Question updated for future attempts. Existing attempts keep their original question and score.');

        $this->assertDatabaseHas('objective_questions', [
            'id' => $this->question->id,
            'question' => 'What is 2 + 2?',
            'is_active' => false,
        ]);
        $this->assertDatabaseHas('objective_questions', [
            'exam_id' => $this->exam->id,
            'question' => 'What is 5 + 5?',
            'correct_option' => 'A',
            'mark' => 2,
            'is_active' => true,
        ]);
    }

    public function test_admin_can_delete_an_unused_question_and_restore_an_archived_question(): void
    {
        $this->withSession(['admin_id' => 1])
            ->delete(route('admin.objective.delete', $this->question))
            ->assertRedirect(route('admin.questions', $this->exam));

        $this->assertDatabaseMissing('objective_questions', ['id' => $this->question->id]);

        $archived = $this->exam->objectiveQuestions()->create([
            'question' => 'Archived version',
            'option_a' => 'A',
            'option_b' => 'B',
            'option_c' => 'C',
            'option_d' => 'D',
            'correct_option' => 'A',
            'mark' => 1,
            'is_active' => false,
        ]);

        $this->post(route('admin.objective.restore', $archived))
            ->assertRedirect(route('admin.questions', $this->exam));
        $this->assertDatabaseHas('objective_questions', ['id' => $archived->id, 'is_active' => true]);
    }

    public function test_archived_questions_do_not_count_toward_publishing_readiness(): void
    {
        $this->question->update(['is_active' => false]);
        $this->exam->update(['is_published' => false]);

        $this->withSession(['admin_id' => 1])
            ->post(route('admin.exams.publish', $this->exam))
            ->assertRedirect()
            ->assertSessionHas('error', 'Cannot publish: needs 1 objective questions but only 0 exist.');

        $this->assertDatabaseHas('exams', ['id' => $this->exam->id, 'is_published' => false]);
    }

    public function test_exam_with_attempts_cannot_be_deleted_and_admin_is_told_to_unpublish_it(): void
    {
        $this->createAttempt([$this->question->id]);

        $this->withSession(['admin_id' => 1])
            ->get(route('admin.exams'))
            ->assertOk()
            ->assertSee('Delete locked')
            ->assertSee('Unpublish to hide; questions can still be managed.');

        $this->delete(route('admin.exams.delete', $this->exam))
            ->assertRedirect()
            ->assertSessionHas('error', 'This exam already has student attempts and results, so it cannot be deleted. Hide it instead (Unpublish).');

        $this->assertDatabaseHas('exams', ['id' => $this->exam->id]);
    }

    private function createAttempt(array $questionIds): Attempt
    {
        return Attempt::create([
            'exam_id' => $this->exam->id,
            'student_id' => $this->student->id,
            'objective_question_ids' => $questionIds,
            'objective_answers' => [],
            'option_orders' => [],
            'objective_started_at' => now(),
            'objective_ends_at' => now()->addMinutes(20),
            'status' => 'objective',
        ]);
    }
}
