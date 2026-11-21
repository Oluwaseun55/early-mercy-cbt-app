<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Hash, DB};
use Illuminate\Support\Str;
use App\Models\{Teacher, SchoolClass, Subject, Student, Term, Score, Exam, Attempt};
use App\Support\{Csv, School};

/** Teacher side: login, mark sheets (CA1, CA2, Exam) and optional import of CBT results. */
class TeacherController extends Controller
{
    /* ---------------------------------------------------------- LOGIN */

    public function loginForm() { return view('teacher.login'); }

    public function login(Request $r)
    {
        $d = $r->validate(['username' => 'required', 'password' => 'required']);
        $t = Teacher::where('username', $d['username'])->first();
        if (!$t || !Hash::check($d['password'], $t->password)) return back()->withErrors(['username' => 'Invalid teacher login.']);
        $r->session()->regenerate();
        session(['teacher_id' => $t->id, 'teacher_name' => $t->name]);
        return redirect()->route('teacher.dashboard');
    }

    public function logout()
    {
        session()->forget(['teacher_id', 'teacher_name']);
        return redirect()->route('teacher.login');
    }

    public function changePassword(Request $r)
    {
        $r->validate(['password' => 'required|min:6|confirmed']);
        Teacher::findOrFail(session('teacher_id'))->update(['password' => Hash::make($r->password)]);
        return back()->with('success', 'Password changed.');
    }

    /* ---------------------------------------------------------- DASHBOARD */

    public function dashboard()
    {
        $t = Teacher::findOrFail(session('teacher_id'));
        return view('teacher.dashboard', [
            'teacher' => $t,
            'term' => Term::where('is_current', true)->first(),
            'sheets' => $t->sheets(),
            'headOf' => $t->classesAsClassTeacher()->get(),
        ]);
    }

    /* ---------------------------------------------------------- STUDENTS OF MY CLASS (class teacher) */

    // Only the class teacher of that class may open these pages
    private function ownClass(SchoolClass $c): void
    {
        $t = Teacher::findOrFail(session('teacher_id'));
        abort_unless($t->isClassTeacherOf($c->id), 403, 'Only the class teacher can manage the students of this class.');
    }

    public function students(SchoolClass $schoolClass)
    {
        $this->ownClass($schoolClass);
        return view('teacher.students', ['class' => $schoolClass, 'students' => $schoolClass->students()->orderBy('name')->get()]);
    }

    // Register ONE student (gets a login ID + password automatically). Needed for report cards even if the class never does CBT.
    public function addStudent(Request $r, SchoolClass $schoolClass)
    {
        $this->ownClass($schoolClass);
        $d = $r->validate(['name' => 'required|string|max:100']);
        $name = preg_replace('/\s+/', ' ', trim($d['name']));
        $dup = $schoolClass->students()->get()->contains(fn ($s) => strtolower(preg_replace('/\s+/', '', $s->name)) === strtolower(preg_replace('/\s+/', '', $name)));
        if ($dup) return back()->withInput()->with('error', "$name is already registered in this class.");
        $password = Student::newPassword();
        $s = Student::create(['school_class_id' => $schoolClass->id, 'admission_no' => Student::newLoginId(), 'name' => $name, 'password' => Hash::make($password)]);
        return back()->with('new_student', ['name' => $s->name, 'id' => $s->admission_no, 'password' => $password]);
    }

    public function resetStudentPassword(Student $student)
    {
        $this->ownClass($student->schoolClass);
        $password = Student::newPassword();
        $student->update(['password' => Hash::make($password)]);
        return back()->with('new_student', ['name' => $student->name, 'id' => $student->admission_no, 'password' => $password]);
    }

    /* ---------------------------------------------------------- MARK SHEET */

    // Common checks: teacher allowed? a current term exists?
    private function guard(SchoolClass $c, Subject $s, bool $isAdmin = false): array
    {
        if ($isAdmin) return [null, Term::where('is_current', true)->first()];
        $t = Teacher::findOrFail(session('teacher_id'));
        abort_unless($t->canMark($c->id, $s->id), 403, 'You are not assigned to this class and subject.');
        return [$t, Term::where('is_current', true)->first()];
    }

    public function sheet(SchoolClass $schoolClass, Subject $subject)
    {
        return $this->showSheet($schoolClass, $subject, false);
    }

    public function adminSheet(SchoolClass $schoolClass, Subject $subject)
    {
        return $this->showSheet($schoolClass, $subject, true);
    }

    private function showSheet(SchoolClass $schoolClass, Subject $subject, bool $isAdmin)
    {
        [$t, $term] = $this->guard($schoolClass, $subject, $isAdmin);
        $students = $schoolClass->students()->orderBy('name')->get();
        $scores = $term ? Score::where('term_id', $term->id)->where('subject_id', $subject->id)->whereIn('student_id', $students->pluck('id'))->get()->keyBy('student_id') : collect();
        return view('teacher.sheet', [
            'class' => $schoolClass, 'subject' => $subject, 'term' => $term, 'students' => $students, 'scores' => $scores,
            'cfg' => School::settings($schoolClass),
            'who' => $isAdmin ? 'admin' : 'teacher',
            // CBT exams for this class+subject that can feed the exam column
            'cbtExams' => Exam::where('school_class_id', $schoolClass->id)->where('subject_id', $subject->id)->get(),
        ]);
    }

    public function adminMarksTemplate(Request $r, SchoolClass $schoolClass, Subject $subject)
    {
        return $this->downloadMarksTemplate($r, $schoolClass, $subject, true);
    }

    public function marksTemplate(Request $r, SchoolClass $schoolClass, Subject $subject)
    {
        return $this->downloadMarksTemplate($r, $schoolClass, $subject, false);
    }

    private function downloadMarksTemplate(Request $r, SchoolClass $schoolClass, Subject $subject, bool $isAdmin)
    {
        [, $term] = $this->guard($schoolClass, $subject, $isAdmin);
        if (!$term) return back()->with('error', 'No current term is set.');

        $cbtExam = null;
        if ($r->filled('exam_id')) {
            $cbtExam = Exam::where('school_class_id', $schoolClass->id)
                ->where('subject_id', $subject->id)
                ->findOrFail($r->input('exam_id'));
        }

        $fields = collect(School::settings($schoolClass)['parts'])->pluck('key')->all();
        $fields = $cbtExam ? array_merge($fields, ['cbt_score', 'theory_score']) : array_merge($fields, ['exam']);
        $students = $schoolClass->students()->orderBy('name')->get();
        $scores = Score::where('term_id', $term->id)->where('subject_id', $subject->id)
            ->whereIn('student_id', $students->pluck('id'))->get()->keyBy('student_id');
        $attempts = $cbtExam
            ? Attempt::where('exam_id', $cbtExam->id)->whereIn('student_id', $students->pluck('id'))->get()->keyBy('student_id')
            : collect();
        $stream = fopen('php://temp', 'r+');
        fputcsv($stream, array_merge(['admission_no', 'name'], $fields));
        foreach ($students as $student) {
            $score = $scores->get($student->id);
            $attempt = $attempts->get($student->id);
            $marks = $cbtExam
                ? array_merge(
                    array_map(fn ($field) => $score?->$field ?? '', array_slice($fields, 0, count($fields) - 2)),
                    [$attempt && $attempt->status !== 'objective' ? $attempt->objective_score : '', $attempt?->theory_score ?? '']
                )
                : array_map(fn ($field) => $score?->$field ?? '', $fields);
            fputcsv($stream, array_merge(
                [$student->admission_no, $student->name],
                $marks
            ));
        }
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);

        $filename = 'marks-' . Str::slug($schoolClass->label() . '-' . $subject->name) . '-term-' . $term->id
            . ($cbtExam ? '-cbt-' . $cbtExam->id : '') . '.csv';
        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    public function adminMarksImportForm(SchoolClass $schoolClass, Subject $subject)
    {
        return $this->showMarksImportForm($schoolClass, $subject, true);
    }

    public function marksImportForm(SchoolClass $schoolClass, Subject $subject)
    {
        return $this->showMarksImportForm($schoolClass, $subject, false);
    }

    private function showMarksImportForm(SchoolClass $schoolClass, Subject $subject, bool $isAdmin)
    {
        [, $term] = $this->guard($schoolClass, $subject, $isAdmin);
        $cbtExam = $this->selectedCbtExam(request(), $schoolClass, $subject);
        $key = $term ? $this->marksImportSessionKey($schoolClass, $subject, $term, $cbtExam) : '';
        return view('teacher.import-marks', [
            'class' => $schoolClass,
            'subject' => $subject,
            'term' => $term,
            'cfg' => School::settings($schoolClass),
            'who' => $isAdmin ? 'admin' : 'teacher',
            'cbtExams' => Exam::where('school_class_id', $schoolClass->id)->where('subject_id', $subject->id)->get(),
            'cbtExam' => $cbtExam,
            'rows' => $key ? session($key . '_rows') : null,
            'validCount' => $key ? count(session($key, [])) : 0,
            'invalidCount' => $key ? session($key . '_invalid_count', 0) : 0,
        ]);
    }

    public function adminMarksImportPreview(Request $r, SchoolClass $schoolClass, Subject $subject)
    {
        return $this->previewMarksImport($r, $schoolClass, $subject, true);
    }

    public function marksImportPreview(Request $r, SchoolClass $schoolClass, Subject $subject)
    {
        return $this->previewMarksImport($r, $schoolClass, $subject, false);
    }

    private function previewMarksImport(Request $r, SchoolClass $schoolClass, Subject $subject, bool $isAdmin)
    {
        [, $term] = $this->guard($schoolClass, $subject, $isAdmin);
        if (!$term) return back()->with('error', 'No current term is set.');
        if ($term->is_locked) return back()->with('error', 'This term is locked. Marks cannot be changed.');

        $r->validate(['file' => 'required|file|mimes:csv,txt|max:2048']);
        $data = Csv::read($r->file('file')->getRealPath(), 2000);
        $cbtExam = $this->selectedCbtExam($r, $schoolClass, $subject);
        $partFields = collect(School::settings($schoolClass)['parts'])->pluck('key')->all();
        if ($cbtExam && (float) $cbtExam->objective_total + (float) $cbtExam->theory_total <= 0) {
            return back()->with('error', 'That CBT exam has no total marks.');
        }
        $fields = $cbtExam ? array_merge($partFields, ['cbt_score', 'theory_score']) : array_merge($partFields, ['exam']);
        $required = array_merge(['admission_no'], $fields);
        foreach ($required as $column) {
            if (!in_array($column, $data['header'], true)) return back()->with('error', "Missing CSV column: $column");
        }

        $key = $this->marksImportSessionKey($schoolClass, $subject, $term, $cbtExam);
        session()->forget([$key, $key . '_rows', $key . '_invalid_count']);
        $settings = School::settings($schoolClass);
        $maxima = collect($settings['parts'])->pluck('max', 'key')->all()
            + ($cbtExam ? [] : ['exam' => $settings['exam_max']]);
        $students = $schoolClass->students()->get()->keyBy(fn ($student) => strtoupper($student->admission_no));
        $attempts = $cbtExam
            ? Attempt::where('exam_id', $cbtExam->id)->whereIn('student_id', $students->pluck('id'))->get()->keyBy('student_id')
            : collect();
        $ids = array_map(fn ($row) => strtoupper(trim($row['admission_no'] ?? '')), $data['rows']);
        $counts = array_count_values(array_filter($ids));
        $rows = [];
        $valid = [];
        $invalidCount = 0;

        foreach ($data['rows'] as $index => $row) {
            $admissionNo = strtoupper(trim($row['admission_no'] ?? ''));
            $student = $students->get($admissionNo);
            $problems = [];
            $scores = [];
            $attempt = $student && $cbtExam ? $attempts->get($student->id) : null;
            $theoryScore = $attempt?->theory_score === null ? null : (float) $attempt->theory_score;
            $theoryWasEntered = false;

            if ($admissionNo === '') $problems[] = 'Admission number is empty';
            elseif (!$student) $problems[] = 'Student is not in this class';
            if ($admissionNo !== '' && ($counts[$admissionNo] ?? 0) > 1) $problems[] = 'Admission number is repeated in this file';

            if ($cbtExam) {
                $uploadedCbt = trim((string) ($row['cbt_score'] ?? ''));
                $currentCbt = $attempt && $attempt->status !== 'objective' ? (float) $attempt->objective_score : null;
                if (($currentCbt === null && $uploadedCbt !== '')
                    || ($currentCbt !== null && ($uploadedCbt === '' || !is_numeric($uploadedCbt) || abs((float) $uploadedCbt - $currentCbt) > 0.001))) {
                    $problems[] = 'CBT score does not match the app record; download a fresh template';
                }

                $uploadedTheory = trim((string) ($row['theory_score'] ?? ''));
                if ($uploadedTheory !== '') {
                    if (!$attempt) {
                        $problems[] = 'Student has no attempt for this CBT exam';
                    } elseif ($attempt->status === 'objective') {
                        $problems[] = 'Objective section is not finished';
                    } elseif (!is_numeric($uploadedTheory) || (float) $uploadedTheory < 0 || (float) $uploadedTheory > (float) $cbtExam->theory_total) {
                        $problems[] = 'Theory score must be between 0 and ' . (float) $cbtExam->theory_total;
                    } else {
                        $theoryScore = round((float) $uploadedTheory, 2);
                        $theoryWasEntered = true;
                    }
                }
            }

            foreach ($maxima as $field => $maximum) {
                $value = trim((string) ($row[$field] ?? ''));
                if ($value === '') continue;
                if (!is_numeric($value) || (float) $value < 0 || (float) $value > $maximum) {
                    $problems[] = strtoupper($field) . " must be between 0 and $maximum";
                    continue;
                }
                $scores[$field] = round((float) $value, 2);
            }

            $computedExam = null;
            if ($cbtExam && $attempt && $attempt->status !== 'objective') {
                if ((float) $cbtExam->theory_total <= 0 || $theoryScore !== null) {
                    $computedExam = $this->scaledCbtScore($cbtExam, $schoolClass, $attempt, $theoryScore);
                    $scores['exam'] = $computedExam;
                }
            }

            if (!$problems && !$scores) {
                $status = 'No marks provided; skipped';
            } else {
                $status = $problems ? implode('; ', $problems) : 'Ready';
            }
            if ($problems) $invalidCount++;
            elseif ($scores) $valid[] = [
                'student_id' => $student->id,
                'scores' => $scores,
                'attempt_id' => $cbtExam && $attempt && $attempt->status !== 'objective' && ($theoryWasEntered || $computedExam !== null) ? $attempt->id : null,
                'objective_score' => $cbtExam && $attempt && $attempt->status !== 'objective' && ($theoryWasEntered || $computedExam !== null)
                    ? (float) $attempt->objective_score
                    : null,
                'theory_score' => $theoryWasEntered ? $theoryScore : null,
            ];
            $rows[] = [
                'line' => $index + 2,
                'admission_no' => $admissionNo,
                'name' => $student->name ?? trim((string) ($row['name'] ?? '')),
                'scores' => $scores,
                'cbt_score' => $cbtExam && $attempt && $attempt->status !== 'objective' ? (float) $attempt->objective_score : null,
                'theory_score' => $cbtExam ? $theoryScore : null,
                'computed_exam' => $computedExam,
                'status' => $status,
                'problem' => (bool) $problems,
            ];
        }

        session([
            $key => $valid,
            $key . '_rows' => $rows,
            $key . '_invalid_count' => $invalidCount,
        ]);
        return redirect()->route(($isAdmin ? 'admin' : 'teacher') . '.sheet.import', array_filter([
            $schoolClass, $subject, 'exam_id' => $cbtExam?->id,
        ]));
    }

    public function adminMarksImportConfirm(Request $r, SchoolClass $schoolClass, Subject $subject)
    {
        return $this->confirmMarksImport($r, $schoolClass, $subject, true);
    }

    public function marksImportConfirm(Request $r, SchoolClass $schoolClass, Subject $subject)
    {
        return $this->confirmMarksImport($r, $schoolClass, $subject, false);
    }

    private function confirmMarksImport(Request $r, SchoolClass $schoolClass, Subject $subject, bool $isAdmin)
    {
        [, $term] = $this->guard($schoolClass, $subject, $isAdmin);
        if (!$term) return back()->with('error', 'No current term is set.');
        if ($term->is_locked) return back()->with('error', 'This term is locked. Marks cannot be changed.');

        $cbtExam = $this->selectedCbtExam($r, $schoolClass, $subject);
        $key = $this->marksImportSessionKey($schoolClass, $subject, $term, $cbtExam);
        $valid = session($key, []);
        if (session($key . '_invalid_count', 0) > 0) {
            return redirect()->route(($isAdmin ? 'admin' : 'teacher') . '.sheet.import', array_filter([$schoolClass, $subject, 'exam_id' => $cbtExam?->id]))
                ->with('error', 'Nothing was imported. Correct every invalid row and preview the file again.');
        }
        if (!$valid) return redirect()->route(($isAdmin ? 'admin' : 'teacher') . '.sheet.import', array_filter([$schoolClass, $subject, 'exam_id' => $cbtExam?->id]))
            ->with('error', 'Nothing to import. Upload and preview the file again.');

        $studentIds = $schoolClass->students()->pluck('id')->all();
        $attemptIds = collect($valid)->pluck('attempt_id')->filter()->all();
        $attemptsById = collect();
        if ($cbtExam && $attemptIds) {
            $attemptsById = Attempt::where('exam_id', $cbtExam->id)
                ->whereIn('student_id', $studentIds)
                ->where('status', '!=', 'objective')
                ->whereIn('id', $attemptIds)->get()->keyBy('id');
            if ($attemptsById->count() !== count($attemptIds)) {
                return redirect()->route(($isAdmin ? 'admin' : 'teacher') . '.sheet.import', [$schoolClass, $subject, 'exam_id' => $cbtExam->id])
                    ->with('error', 'A CBT attempt changed after preview. Download a fresh template and preview again.');
            }
            foreach ($valid as $entry) {
                if ($entry['attempt_id'] && (float) $attemptsById->get($entry['attempt_id'])->objective_score !== $entry['objective_score']) {
                    return redirect()->route(($isAdmin ? 'admin' : 'teacher') . '.sheet.import', [$schoolClass, $subject, 'exam_id' => $cbtExam->id])
                        ->with('error', 'A CBT score changed after preview. Download a fresh template and preview again.');
                }
            }
        }
        foreach ($valid as $entry) {
            if (!in_array($entry['student_id'], $studentIds, true)) {
                return redirect()->route(($isAdmin ? 'admin' : 'teacher') . '.sheet.import', array_filter([$schoolClass, $subject, 'exam_id' => $cbtExam?->id]))
                    ->with('error', 'The class roster changed after preview. Upload the template and preview again.');
            }
        }

        DB::transaction(function () use ($valid, $term, $subject) {
            foreach ($valid as $entry) {
                $score = Score::firstOrNew([
                    'student_id' => $entry['student_id'],
                    'subject_id' => $subject->id,
                    'term_id' => $term->id,
                ]);
                $score->fill($entry['scores']);
                $score->save();
                if ($entry['attempt_id'] && $entry['theory_score'] !== null) {
                    Attempt::whereKey($entry['attempt_id'])->update([
                        'theory_score' => $entry['theory_score'],
                        'status' => 'completed',
                    ]);
                }
            }
        });

        session()->forget([$key, $key . '_rows', $key . '_invalid_count']);
        return redirect()->route(($isAdmin ? 'admin' : 'teacher') . '.sheet', [$schoolClass, $subject])
            ->with('success', count($valid) . ' students’ marks imported. Blank CSV cells were left unchanged.');
    }

    private function marksImportSessionKey(SchoolClass $schoolClass, Subject $subject, Term $term, ?Exam $cbtExam = null): string
    {
        return 'import_scores_' . $schoolClass->id . '_' . $subject->id . '_' . $term->id . ($cbtExam ? '_exam_' . $cbtExam->id : '');
    }

    private function selectedCbtExam(Request $r, SchoolClass $schoolClass, Subject $subject): ?Exam
    {
        if (!$r->filled('exam_id')) return null;

        return Exam::where('school_class_id', $schoolClass->id)
            ->where('subject_id', $subject->id)
            ->findOrFail($r->input('exam_id'));
    }

    private function scaledCbtScore(Exam $exam, SchoolClass $schoolClass, Attempt $attempt, ?float $theoryScore): float
    {
        $outOf = (float) $exam->objective_total + (float) $exam->theory_total;
        $raw = (float) $attempt->objective_score + (float) ($theoryScore ?? 0);

        return round(min($raw / $outOf, 1) * School::settings($schoolClass)['exam_max'], 1);
    }

    public function saveSheet(Request $r, SchoolClass $schoolClass, Subject $subject)
    {
        return $this->storeSheet($r, $schoolClass, $subject, false);
    }

    public function adminSaveSheet(Request $r, SchoolClass $schoolClass, Subject $subject)
    {
        return $this->storeSheet($r, $schoolClass, $subject, true);
    }

    private function storeSheet(Request $r, SchoolClass $schoolClass, Subject $subject, bool $isAdmin)
    {
        [$t, $term] = $this->guard($schoolClass, $subject, $isAdmin);
        if (!$term) return back()->with('error', 'No current term is set. Ask the administrator.');
        if ($term->is_locked) return back()->with('error', 'This term is locked. Marks cannot be changed.');

        // Maximum for every column, e.g. ['ca1'=>15,'ca2'=>10,'ca3'=>5,'exam'=>70] (from config/school.php)
        $cfg = School::settings($schoolClass);
        $max = collect($cfg['parts'])->pluck('max', 'key')->all() + ['exam' => $cfg['exam_max']];
        $studentIds = $schoolClass->students()->pluck('id')->all();
        $existing = Score::where('term_id', $term->id)->where('subject_id', $subject->id)->get()->keyBy('student_id');

        // 1) Validate EVERYTHING first; save nothing if there is any mistake
        $clean = []; $errors = [];
        foreach ((array) $r->input('scores', []) as $sid => $fields) {
            if (!in_array((int) $sid, $studentIds)) continue; // ignore students outside this class
            foreach ($max as $field => $limit) {
                $v = trim((string) ($fields[$field] ?? ''));
                if ($v === '') { $clean[(int) $sid][$field] = null; continue; }   // blank = not entered
                if (!is_numeric($v) || $v < 0 || $v > $limit) {
                    $name = Student::find($sid)->name ?? $sid;
                    $errors[] = "$name: " . strtoupper($field) . " must be between 0 and $limit.";
                    continue;
                }
                $clean[(int) $sid][$field] = round((float) $v, 2);
            }
        }
        if ($errors) return back()->withInput()->with('error', 'Nothing saved. ' . implode(' ', array_slice($errors, 0, 5)) . (count($errors) > 5 ? ' ...' : ''));

        // 2) Save all rows together (all-or-nothing)
        DB::transaction(function () use ($clean, $existing, $term, $subject) {
            foreach ($clean as $sid => $vals) {
                $hasAny = count(array_filter($vals, fn ($x) => $x !== null)) > 0;
                if (!$hasAny && !isset($existing[$sid])) continue; // nothing typed and nothing stored
                Score::updateOrCreate(['student_id' => $sid, 'subject_id' => $subject->id, 'term_id' => $term->id], $vals + ['ca1' => null, 'ca2' => null, 'ca3' => null, 'exam' => null]);
            }
        });
        return back()->with('success', 'Marks saved.');
    }

    /* ---------------------------------------------------------- CBT -> EXAM COLUMN */

    // Copies each student's CBT result into the EXAM column, scaled to the exam maximum
    public function importCbt(Request $r, SchoolClass $schoolClass, Subject $subject)
    {
        return $this->copyCbtScores($r, $schoolClass, $subject, false);
    }

    public function adminImportCbt(Request $r, SchoolClass $schoolClass, Subject $subject)
    {
        return $this->copyCbtScores($r, $schoolClass, $subject, true);
    }

    private function copyCbtScores(Request $r, SchoolClass $schoolClass, Subject $subject, bool $isAdmin)
    {
        [$t, $term] = $this->guard($schoolClass, $subject, $isAdmin);
        if (!$term) return back()->with('error', 'No current term is set.');
        if ($term->is_locked) return back()->with('error', 'This term is locked.');

        $exam = Exam::where('id', $r->input('exam_id'))->where('school_class_id', $schoolClass->id)->where('subject_id', $subject->id)->firstOrFail();
        if ((float) $exam->objective_total + (float) $exam->theory_total <= 0) return back()->with('error', 'That exam has no total marks.');
        $done = 0; $skipped = 0;
        foreach (Attempt::where('exam_id', $exam->id)->get() as $a) {
            // Theory marks must have been entered by the admin first (when the exam has a theory part)
            $ready = $exam->theory_total > 0 ? $a->theory_score !== null : $a->status !== 'objective';
            if (!$ready) { $skipped++; continue; }
            $scaled = $this->scaledCbtScore($exam, $schoolClass, $a, $a->theory_score === null ? null : (float) $a->theory_score);
            Score::updateOrCreate(['student_id' => $a->student_id, 'subject_id' => $subject->id, 'term_id' => $term->id], ['exam' => $scaled]);
            $done++;
        }
        return back()->with('success', "Exam column filled from CBT for $done students." . ($skipped ? " $skipped students are not finished yet (theory marks missing)." : ''));
    }
}
