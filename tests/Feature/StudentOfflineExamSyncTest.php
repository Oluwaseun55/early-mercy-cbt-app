<?php

namespace Tests\Feature;

use App\Models\Attempt;
use App\Models\Exam;
use App\Models\ObjectiveQuestion;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TheoryQuestion;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StudentOfflineExamSyncTest extends TestCase
{
    private Student $student;
    private Attempt $attempt;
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
        $exam = Exam::create([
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
        $this->question = ObjectiveQuestion::create([
            'exam_id' => $exam->id,
            'question' => 'What is 2 + 2?',
            'option_a' => '4',
            'option_b' => '3',
            'option_c' => '5',
            'option_d' => '6',
            'correct_option' => 'A',
            'mark' => 1,
        ]);
        $objectiveEndsAt = Carbon::now()->subMinute();
        $this->attempt = Attempt::create([
            'exam_id' => $exam->id,
            'student_id' => $this->student->id,
            'objective_question_ids' => [$this->question->id],
            'objective_answers' => [],
            'option_orders' => [$this->question->id => ['A', 'B', 'C', 'D']],
            'objective_started_at' => $objectiveEndsAt->copy()->subMinutes(20),
            'objective_ends_at' => $objectiveEndsAt,
            'status' => 'objective',
        ]);
    }

    public function test_offline_objective_answers_and_completion_can_sync_after_reconnection(): void
    {
        $completedAt = $this->attempt->objective_ends_at->copy()->subSeconds(5);

        $this->withSession(['student_id' => $this->student->id])
            ->postJson(route('student.offline-sync', $this->attempt), [
                'answers' => [$this->question->id => 'A'],
                'complete' => true,
                'objective_completed_at' => $completedAt->getTimestampMs(),
            ])
            ->assertOk()
            ->assertJson(['ok' => true, 'status' => 'theory']);

        $this->assertDatabaseHas('attempts', [
            'id' => $this->attempt->id,
            'objective_score' => 1,
            'status' => 'theory',
        ]);
        $this->assertEquals(
            $completedAt->getTimestamp(),
            $this->attempt->fresh()->theory_started_at->getTimestamp()
        );
    }

    public function test_offline_sync_rejects_completion_outside_the_objective_window(): void
    {
        $tooLate = $this->attempt->objective_ends_at->copy()->addMinute();

        $this->withSession(['student_id' => $this->student->id])
            ->postJson(route('student.offline-sync', $this->attempt), [
                'answers' => [$this->question->id => 'A'],
                'complete' => true,
                'objective_completed_at' => $tooLate->getTimestampMs(),
            ])
            ->assertUnprocessable();

        $this->assertDatabaseHas('attempts', [
            'id' => $this->attempt->id,
            'status' => 'objective',
            'objective_score' => 0,
        ]);
    }

    public function test_offline_objective_and_theory_completion_sync_together(): void
    {
        $completedAt = $this->attempt->objective_ends_at->copy()->subSeconds(5);
        $theoryFinishedAt = $completedAt->copy()->addMinutes(30);

        $this->withSession(['student_id' => $this->student->id])
            ->postJson(route('student.offline-sync', $this->attempt), [
                'answers' => [$this->question->id => 'A'],
                'complete' => true,
                'objective_completed_at' => $completedAt->getTimestampMs(),
                'theory_finished_at' => $theoryFinishedAt->getTimestampMs(),
            ])
            ->assertOk()
            ->assertJson(['ok' => true, 'status' => 'theory_expired']);

        $this->assertDatabaseHas('attempts', [
            'id' => $this->attempt->id,
            'objective_score' => 1,
            'status' => 'theory_expired',
        ]);
    }

    public function test_offline_timing_is_restored_if_the_server_auto_opened_theory_late(): void
    {
        $completedAt = $this->attempt->objective_ends_at->copy()->subSeconds(5);
        $lateTheoryStart = $this->attempt->objective_ends_at->copy()->addMinutes(3);
        $this->attempt->update([
            'status' => 'theory',
            'theory_started_at' => $lateTheoryStart,
            'theory_ends_at' => $lateTheoryStart->copy()->addMinutes(30),
        ]);

        $this->withSession(['student_id' => $this->student->id])
            ->postJson(route('student.offline-sync', $this->attempt), [
                'answers' => [$this->question->id => 'A'],
                'complete' => true,
                'objective_completed_at' => $completedAt->getTimestampMs(),
                'theory_finished_at' => $completedAt->copy()->addMinutes(30)->getTimestampMs(),
            ])
            ->assertOk()
            ->assertJson(['ok' => true, 'status' => 'theory_expired']);

        $fresh = $this->attempt->fresh();
        $this->assertEquals($completedAt->getTimestamp(), $fresh->theory_started_at->getTimestamp());
        $this->assertEquals(1, (float) $fresh->objective_score);
    }

    public function test_offline_sync_requires_the_attempt_owner(): void
    {
        $otherStudent = Student::create([
            'school_class_id' => $this->student->school_class_id,
            'admission_no' => 'EMC54321',
            'name' => 'Other Student',
            'password' => 'password',
        ]);

        $this->withSession(['student_id' => $otherStudent->id])
            ->postJson(route('student.offline-sync', $this->attempt), [
                'answers' => [$this->question->id => 'A'],
                'complete' => true,
                'objective_completed_at' => $this->attempt->objective_ends_at->getTimestampMs(),
            ])
            ->assertForbidden();
    }

    public function test_objective_page_contains_theory_questions_for_offline_transition(): void
    {
        TheoryQuestion::create([
            'exam_id' => $this->attempt->exam_id,
            'question' => 'Explain how plants grow.',
            'mark' => 5,
        ]);
        $this->attempt->update([
            'objective_started_at' => Carbon::now()->subMinute(),
            'objective_ends_at' => Carbon::now()->addMinutes(19),
        ]);

        $this->withSession(['student_id' => $this->student->id])
            ->get(route('student.attempt', $this->attempt))
            ->assertOk()
            ->assertViewIs('student.objective')
            ->assertSee('Explain how plants grow.')
            ->assertSee('data-exam-in-progress="true"', false)
            ->assertSee('offline-sync');
    }
}
