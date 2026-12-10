<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\SchoolClass;
use App\Models\Subject;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Class / subject selection when creating, editing and filtering examinations. */
class ExamClassSubjectSelectionTest extends TestCase
{
    private SchoolClass $ss1;
    private SchoolClass $jss1;
    private Subject $economics;
    private Subject $maths;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite']);
        config(['database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');
        $this->artisan('migrate:fresh', ['--database' => 'sqlite']);

        $this->ss1 = SchoolClass::create(['name' => 'SS 1']);
        $this->jss1 = SchoolClass::create(['name' => 'JSS 1']);
        $this->economics = Subject::create(['name' => 'Economics']);
        $this->maths = Subject::create(['name' => 'Mathematics']);
        $this->jss1->subjects()->attach($this->maths->id); // JSS 1 offers Maths only
    }

    private function examData(SchoolClass $class, Subject $subject, string $title = 'First Term'): array
    {
        return [
            'title' => $title, 'school_class_id' => $class->id, 'subject_id' => $subject->id,
            'objective_count' => 10, 'objective_minutes' => 20, 'theory_minutes' => 30,
            'objective_total' => 10, 'theory_total' => 20,
        ];
    }

    public function test_creating_an_exam_makes_the_class_offer_that_subject(): void
    {
        $this->withSession(['admin_id' => 1])
            ->post(route('admin.exams.store'), $this->examData($this->ss1, $this->economics))
            ->assertRedirect(route('admin.exams'));

        $this->assertTrue($this->ss1->subjects()->where('subjects.id', $this->economics->id)->exists());
        // Re-creating for the same pair must not duplicate the link
        $this->withSession(['admin_id' => 1])
            ->post(route('admin.exams.store'), $this->examData($this->ss1, $this->economics, 'Second'));
        $this->assertSame(1, $this->ss1->subjects()->where('subjects.id', $this->economics->id)->count());
    }

    public function test_editing_an_exam_to_a_new_subject_links_it_to_the_class(): void
    {
        $exam = Exam::create($this->examData($this->jss1, $this->maths));
        $this->withSession(['admin_id' => 1])
            ->put(route('admin.exams.update', $exam), $this->examData($this->ss1, $this->economics))
            ->assertRedirect(route('admin.exams'));

        $this->assertTrue($this->ss1->subjects()->where('subjects.id', $this->economics->id)->exists());
    }

    public function test_exam_list_can_be_filtered_by_class_and_subject(): void
    {
        Exam::create($this->examData($this->ss1, $this->economics, 'SS1 Economics paper'));
        Exam::create($this->examData($this->jss1, $this->maths, 'JSS1 Maths paper'));

        $this->withSession(['admin_id' => 1])->get(route('admin.exams'))
            ->assertSee('SS1 Economics paper')->assertSee('JSS1 Maths paper');

        $this->withSession(['admin_id' => 1])->get(route('admin.exams', ['class_id' => $this->ss1->id]))
            ->assertSee('SS1 Economics paper')->assertDontSee('JSS1 Maths paper');

        $this->withSession(['admin_id' => 1])->get(route('admin.exams', ['subject_id' => $this->maths->id]))
            ->assertSee('JSS1 Maths paper')->assertDontSee('SS1 Economics paper');
    }

    public function test_create_and_edit_pages_render_the_class_subject_selector(): void
    {
        $exam = Exam::create($this->examData($this->jss1, $this->maths));
        $this->withSession(['admin_id' => 1])->get(route('admin.exams'))
            ->assertOk()->assertSee('exam-show-all-subjects', false);
        $this->withSession(['admin_id' => 1])->get(route('admin.exams.edit', $exam))
            ->assertOk()->assertSee('exam-show-all-subjects', false);
    }

    public function test_senior_classes_have_a_standard_subject_list(): void
    {
        $this->withSession(['admin_id' => 1])
            ->post(route('admin.classsubjects.defaults', $this->ss1))
            ->assertSessionHas('success');

        $names = $this->ss1->subjects()->pluck('name')->all();
        $this->assertContains('Economics', $names);
        $this->assertContains('Yoruba Language', $names);
        $this->assertContains('Financial Accounting', $names);
    }
}
