<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Hash};
use App\Models\{Attempt, SchoolClass, Student, Exam};
use App\Support\Csv;

/**
 * CSV imports for the admin: students (with printable login slips) and objective questions.
 * Flow for both: 1) upload  2) PREVIEW with errors  3) CONFIRM to save. Nothing is saved before step 3.
 */
class ImportController extends Controller
{
    /* ------------------------------------------------------------------ STUDENTS */

    // Page with the upload form
    public function studentsForm()
    {
        return view('admin.import-students', ['rows' => null, 'classes' => SchoolClass::all()]);
    }

    // Download an example file the school can fill in with Excel
    public function studentsTemplate()
    {
        $csv = "name,class\nAdeyemi Tolu Grace,JSS 1\nOkafor Chinedu,SS 2 A\n";
        return response($csv, 200, ['Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename="students-template.csv"']);
    }

    // Step 2: read the file and show what WOULD be imported
    public function studentsPreview(Request $r)
    {
        $r->validate(['file' => 'required|file|mimes:csv,txt|max:1024']);
        $data = Csv::read($r->file('file')->getRealPath());

        if (!in_array('name', $data['header']) || !in_array('class', $data['header'])) {
            return back()->with('error', 'The file must have the columns: name, class (first row).');
        }

        // Map "normalised class label" => class id, e.g. "jss1a" => 4
        $classMap = [];
        foreach (SchoolClass::all() as $c) $classMap[Csv::key($c->name . $c->arm)] = $c->id;

        // Existing students (same name + same class) are treated as duplicates
        $existing = Student::all()->map(fn ($s) => $s->school_class_id . '|' . Csv::key($s->name))->all();

        $rows = []; $valid = []; $seen = [];
        foreach ($data['rows'] as $i => $row) {
            $name = $row['name'];
            $classId = $classMap[Csv::key($row['class'])] ?? null;
            $dupKey = $classId . '|' . Csv::key($name);

            if ($name === '')                         $problem = 'Name is empty';
            elseif (!$classId)                        $problem = 'Class "' . $row['class'] . '" does not exist (create it first)';
            elseif (in_array($dupKey, $existing))     $problem = 'Already registered in this class';
            elseif (in_array($dupKey, $seen))         $problem = 'Repeated in this file';
            else                                      $problem = null;

            $rows[] = ['line' => $i + 2, 'name' => $name, 'class' => $row['class'], 'problem' => $problem];
            if (!$problem) { $valid[] = ['name' => $name, 'class_id' => $classId]; $seen[] = $dupKey; }
        }

        // Keep only the valid rows in the session until the admin confirms
        session(['import_students' => $valid]);
        return view('admin.import-students', ['rows' => $rows, 'validCount' => count($valid), 'classes' => SchoolClass::all()]);
    }

    // Step 3: really create the students, then show printable login slips
    public function studentsConfirm()
    {
        $valid = session('import_students', []);
        if (!$valid) return redirect()->route('admin.import.students')->with('error', 'Nothing to import. Upload the file again.');

        if (!set_time_limit(300)) {
            throw new \RuntimeException('Unable to extend PHP execution time for the student import.');
        }

        $slips = [];
        foreach ($valid as $v) {
            $id = $this->newLoginId();
            $password = $this->newPassword();
            Student::create(['school_class_id' => $v['class_id'], 'admission_no' => $id, 'name' => $v['name'], 'password' => Hash::make($password)]);
            $slips[] = ['name' => $v['name'], 'class' => SchoolClass::find($v['class_id'])->name, 'id' => $id, 'password' => $password];
        }
        // The plain passwords exist ONLY here (in the session) so they can be printed once
        session(['import_slips' => $slips]);
        session()->forget('import_students');
        return redirect()->route('admin.import.slips')->with('success', count($slips) . ' students imported.');
    }

    // Printable login slips (one card per student)
    public function slips()
    {
        return view('admin.slips', ['slips' => session('import_slips', [])]);
    }

    // Unique login ID like EMC48213
    private function newLoginId(): string { return Student::newLoginId(); }

    // 6 characters, no look-alike letters (no 0/O, 1/l/I) so children can type it easily
    private function newPassword(): string { return Student::newPassword(); }

    /* ------------------------------------------------------------------ OBJECTIVE QUESTIONS */

    public function questionsForm(Exam $exam)
    {
        return view('admin.import-questions', ['exam' => $exam, 'rows' => null]);
    }

    public function questionsTemplate()
    {
        $csv = "question,option_a,option_b,option_c,option_d,correct,mark\n"
             . "What is 2 + 3?,4,5,6,7,B,1\n"
             . "The capital of Nigeria is,Lagos,Ibadan,Abuja,Kano,C,1\n";
        return response($csv, 200, ['Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename="questions-template.csv"']);
    }

    public function questionsPreview(Request $r, Exam $exam)
    {
        $r->validate(['file' => 'required|file|mimes:csv,txt|max:2048']);
        $data = Csv::read($r->file('file')->getRealPath(), 2000);

        foreach (['question', 'option_a', 'option_b', 'option_c', 'option_d', 'correct'] as $col) {
            if (!in_array($col, $data['header'])) return back()->with('error', "Missing column: $col");
        }

        $rows = []; $valid = [];
        foreach ($data['rows'] as $i => $row) {
            $correct = strtoupper($row['correct']);
            $mark = ($row['mark'] ?? '') === '' ? 1 : $row['mark'];

            if ($row['question'] === '')                                    $problem = 'Question is empty';
            elseif (in_array('', [$row['option_a'], $row['option_b'], $row['option_c'], $row['option_d']], true)) $problem = 'An option is empty';
            elseif (!in_array($correct, ['A', 'B', 'C', 'D']))              $problem = 'Correct answer must be A, B, C or D';
            elseif (!is_numeric($mark) || $mark <= 0)                       $problem = 'Mark must be a positive number';
            else                                                            $problem = null;

            $rows[] = ['line' => $i + 2, 'question' => $row['question'], 'correct' => $correct, 'problem' => $problem];
            if (!$problem) $valid[] = ['question' => $row['question'], 'option_a' => $row['option_a'], 'option_b' => $row['option_b'],
                                       'option_c' => $row['option_c'], 'option_d' => $row['option_d'], 'correct_option' => $correct, 'mark' => $mark];
        }
        session(['import_questions_' . $exam->id => $valid]);
        return view('admin.import-questions', ['exam' => $exam, 'rows' => $rows, 'validCount' => count($valid)]);
    }

    public function questionsConfirm(Exam $exam)
    {
        $valid = session('import_questions_' . $exam->id, []);
        if (!$valid) return redirect()->route('admin.import.questions', $exam)->with('error', 'Nothing to import. Upload the file again.');
        DB::transaction(function () use ($exam, $valid) {
            foreach ($valid as $q) {
                $q['question'] = mb_convert_encoding((string) $q['question'], 'UTF-8', 'UTF-8');
                $q['option_a'] = mb_convert_encoding((string) $q['option_a'], 'UTF-8', 'UTF-8');
                $q['option_b'] = mb_convert_encoding((string) $q['option_b'], 'UTF-8', 'UTF-8');
                $q['option_c'] = mb_convert_encoding((string) $q['option_c'], 'UTF-8', 'UTF-8');
                $q['option_d'] = mb_convert_encoding((string) $q['option_d'], 'UTF-8', 'UTF-8');
                $exam->objectiveQuestions()->create($q);
            }
        });
        session()->forget('import_questions_' . $exam->id);
        return redirect()->route('admin.questions', $exam)->with('success', count($valid) . ' questions imported.');
    }

    /* ------------------------------------------------------------------ THEORY QUESTIONS */

    public function theoryQuestionsForm(Exam $exam)
    {
        return view('admin.import-theory-questions', ['exam' => $exam, 'rows' => null]);
    }

    public function theoryQuestionsTemplate()
    {
        $csv = "question,mark\n"
             . "\"Explain the water cycle and name its main stages.\",5\n"
             . "\"State two uses of water.\",2\n";
        return response($csv, 200, ['Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename="theory-questions-template.csv"']);
    }

    public function theoryQuestionsPreview(Request $r, Exam $exam)
    {
        $sessionKey = 'import_theory_questions_' . $exam->id;
        session()->forget($sessionKey);
        $r->validate(['file' => 'required|file|mimes:csv,txt|max:2048']);
        $data = Csv::read($r->file('file')->getRealPath(), 2000);

        if (!in_array('question', $data['header'])) {
            return back()->with('error', 'The file must have a question column. The mark column is optional.');
        }

        $rows = []; $valid = [];
        foreach ($data['rows'] as $i => $row) {
            $question = $row['question'];
            $mark = ($row['mark'] ?? '') === '' ? 0 : $row['mark'];

            if ($question === '')                          $problem = 'Question is empty';
            elseif (!is_numeric($mark) || $mark < 0)       $problem = 'Mark must be zero or a positive number';
            else                                            $problem = null;

            $rows[] = ['line' => $i + 2, 'question' => $question, 'mark' => $mark, 'problem' => $problem];
            if (!$problem) $valid[] = ['question' => $question, 'mark' => $mark];
        }

        session([$sessionKey => $valid]);
        return view('admin.import-theory-questions', ['exam' => $exam, 'rows' => $rows, 'validCount' => count($valid)]);
    }

    public function theoryQuestionsConfirm(Exam $exam)
    {
        $sessionKey = 'import_theory_questions_' . $exam->id;
        $valid = session($sessionKey, []);
        if (!$valid) return redirect()->route('admin.import.theory', $exam)->with('error', 'Nothing to import. Upload the file again.');

        $exam->theoryQuestions()->createMany($valid);
        session()->forget($sessionKey);
        return redirect()->route('admin.questions', $exam)->with('success', count($valid) . ' theory questions imported.');
    }

    public function theoryMarksForm(Exam $exam)
    {
        $key = $this->theoryMarksSessionKey($exam);
        return view('admin.import-theory-marks', [
            'exam' => $exam,
            'rows' => session($key . '_rows'),
            'validCount' => count(session($key, [])),
            'invalidCount' => session($key . '_invalid_count', 0),
        ]);
    }

    public function theoryMarksTemplate(Exam $exam)
    {
        $attempts = Attempt::with('student')->where('exam_id', $exam->id)
            ->whereIn('status', ['theory', 'theory_expired', 'completed'])
            ->get()->sortBy(fn ($attempt) => $attempt->student->name);
        $stream = fopen('php://temp', 'r+');
        fputcsv($stream, ['admission_no', 'name', 'theory_score']);
        foreach ($attempts as $attempt) {
            fputcsv($stream, [$attempt->student->admission_no, $attempt->student->name, $attempt->theory_score ?? '']);
        }
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="theory-marks-exam-' . $exam->id . '.csv"',
        ]);
    }

    public function theoryMarksPreview(Request $r, Exam $exam)
    {
        $r->validate(['file' => 'required|file|mimes:csv,txt|max:2048']);
        $data = Csv::read($r->file('file')->getRealPath(), 2000);
        foreach (['admission_no', 'theory_score'] as $column) {
            if (!in_array($column, $data['header'], true)) return back()->with('error', "Missing CSV column: $column");
        }

        $key = $this->theoryMarksSessionKey($exam);
        session()->forget([$key, $key . '_rows', $key . '_invalid_count']);
        $attempts = Attempt::with('student')->where('exam_id', $exam->id)->get();
        $byAdmissionNo = $attempts->keyBy(fn ($attempt) => strtoupper($attempt->student->admission_no));
        $ids = array_map(fn ($row) => strtoupper(trim($row['admission_no'] ?? '')), $data['rows']);
        $counts = array_count_values(array_filter($ids));
        $rows = [];
        $valid = [];
        $invalidCount = 0;

        foreach ($data['rows'] as $index => $row) {
            $admissionNo = strtoupper(trim($row['admission_no'] ?? ''));
            $attempt = $byAdmissionNo->get($admissionNo);
            $value = trim((string) ($row['theory_score'] ?? ''));
            $problems = [];
            $score = null;

            if ($admissionNo === '') $problems[] = 'Admission number is empty';
            elseif (!$attempt) $problems[] = 'Student has no attempt for this examination';
            elseif ($attempt->status === 'objective') $problems[] = 'Objective section is not finished';
            if ($admissionNo !== '' && ($counts[$admissionNo] ?? 0) > 1) $problems[] = 'Admission number is repeated in this file';

            if ($value !== '') {
                if (!is_numeric($value) || (float) $value < 0 || (float) $value > (float) $exam->theory_total) {
                    $problems[] = 'Theory score must be between 0 and ' . (float) $exam->theory_total;
                } else {
                    $score = round((float) $value, 2);
                }
            }

            if (!$problems && $score !== null) $valid[] = ['attempt_id' => $attempt->id, 'score' => $score];
            if ($problems) $invalidCount++;
            $rows[] = [
                'line' => $index + 2,
                'admission_no' => $admissionNo,
                'name' => $attempt->student->name ?? trim((string) ($row['name'] ?? '')),
                'score' => $score,
                'status' => $problems ? implode('; ', $problems) : ($score === null ? 'No mark provided; skipped' : 'Ready'),
                'problem' => (bool) $problems,
            ];
        }

        session([
            $key => $valid,
            $key . '_rows' => $rows,
            $key . '_invalid_count' => $invalidCount,
        ]);
        return redirect()->route('admin.import.theory-marks', $exam);
    }

    public function theoryMarksConfirm(Exam $exam)
    {
        $key = $this->theoryMarksSessionKey($exam);
        $valid = session($key, []);
        if (session($key . '_invalid_count', 0) > 0) {
            return redirect()->route('admin.import.theory-marks', $exam)
                ->with('error', 'Nothing was imported. Correct every invalid row and preview the file again.');
        }
        if (!$valid) return redirect()->route('admin.import.theory-marks', $exam)
            ->with('error', 'Nothing to import. Upload and preview the file again.');

        $attemptIds = collect($valid)->pluck('attempt_id')->all();
        $eligibleIds = Attempt::where('exam_id', $exam->id)
            ->whereIn('status', ['theory', 'theory_expired', 'completed'])
            ->whereIn('id', $attemptIds)->pluck('id')->all();
        if (count($eligibleIds) !== count($attemptIds)) {
            return redirect()->route('admin.import.theory-marks', $exam)
                ->with('error', 'An exam attempt changed after preview. Upload the template and preview again.');
        }

        DB::transaction(function () use ($valid) {
            foreach ($valid as $entry) {
                Attempt::whereKey($entry['attempt_id'])->update([
                    'theory_score' => $entry['score'],
                    'status' => 'completed',
                ]);
            }
        });

        session()->forget([$key, $key . '_rows', $key . '_invalid_count']);
        return redirect()->route('admin.marks', $exam)->with('success', count($valid) . ' theory marks imported.');
    }

    private function theoryMarksSessionKey(Exam $exam): string
    {
        return 'import_theory_scores_' . $exam->id;
    }
}
