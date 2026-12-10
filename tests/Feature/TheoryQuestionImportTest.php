<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\SchoolClass;
use App\Models\Subject;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\UploadedFile;
use App\Support\Csv;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class TheoryQuestionImportTest extends TestCase
{
    private Exam $exam;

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
        $this->exam = Exam::create([
            'school_class_id' => $class->id,
            'subject_id' => $subject->id,
            'title' => 'Midterm',
            'objective_count' => 1,
            'objective_minutes' => 20,
            'theory_minutes' => 30,
            'objective_total' => 1,
            'theory_total' => 7,
        ]);
    }

    public function test_theory_csv_is_previewed_before_valid_questions_are_imported(): void
    {
        $file = UploadedFile::fake()->createWithContent(
            'theory.csv',
            "question,mark\n\"Explain the water cycle.\",5\n,2\n\"Name two uses of water.\",\n\"Invalid mark\",abc\n"
        );

        $this->withSession(['admin_id' => 1])
            ->post(route('admin.import.theory.preview', $this->exam), ['file' => $file])
            ->assertOk()
            ->assertViewIs('admin.import-theory-questions')
            ->assertViewHas('validCount', 2);

        $this->assertDatabaseCount('theory_questions', 0);

        $this->post(route('admin.import.theory.confirm', $this->exam))
            ->assertRedirect(route('admin.questions', $this->exam));

        $this->assertDatabaseCount('theory_questions', 2);
        $this->assertDatabaseHas('theory_questions', [
            'exam_id' => $this->exam->id,
            'question' => 'Explain the water cycle.',
            'mark' => 5,
        ]);
        $this->assertDatabaseHas('theory_questions', [
            'exam_id' => $this->exam->id,
            'question' => 'Name two uses of water.',
            'mark' => 0,
        ]);
    }

    public function test_csv_reader_converts_windows_encoded_text_to_utf8(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'csv');
        file_put_contents($path, mb_convert_encoding(
            "question,mark\n\"Genesis 2:10–14 — Pishon and Gihon\",5\n",
            'Windows-1252',
            'UTF-8'
        ));

        $data = Csv::read($path);
        unlink($path);

        $this->assertSame('question', $data['header'][0]);
        $this->assertStringContainsString('Pishon and Gihon', $data['rows'][0]['question']);
        $this->assertStringContainsString('–', $data['rows'][0]['question']);
    }

    public function test_theory_question_template_is_downloadable(): void
    {
        $response = $this->withSession(['admin_id' => 1])
            ->get(route('admin.import.theory.template'))
            ->assertOk()
            ->assertSee('question,mark');

        $this->assertStringStartsWith('text/csv', $response->headers->get('content-type'));
    }
}
