<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\{SchoolClass, Student, Term, Score, Teacher, TermRemark, TeacherSubject, ClassFee};
use App\Support\Report;
use App\Support\School;

/**
 * Class broadsheet and printable report cards.
 * Used by the administrator (any class) and by class teachers (only their own class).
 * Works for EVERY student, whether or not their class does CBT exams.
 */
class ReportController extends Controller
{
    // 'admin' or 'teacher' - decides which route names the views link to
    private function who(): string { return session('admin_id') ? 'admin' : 'teacher'; }

    // Classes this user may open
    private function allowedClasses()
    {
        if (session('admin_id')) return SchoolClass::orderBy('name')->get();
        $teacher = Teacher::findOrFail(session('teacher_id'));
        return $teacher->classesAsClassTeacher()->withCount('students')->orderBy('name')->get();
    }

    private function authorizeClass(SchoolClass $c): void
    {
        abort_unless($this->allowedClasses()->contains('id', $c->id), 403, 'Only the class teacher or administrator can open this.');
    }

    private function authorizeClassManagement(SchoolClass $c): void
    {
        if (session('admin_id')) return;
        $teacher = Teacher::findOrFail(session('teacher_id'));
        abort_unless($teacher->isClassTeacherOf($c->id), 403, 'Only the class teacher or administrator can change class comments and ratings.');
    }

    // Selected term: ?term_id=, otherwise the current term, otherwise the newest
    private function pickTerm(Request $r): ?Term
    {
        if ($r->filled('term_id')) return Term::find($r->term_id);
        return Term::where('is_current', true)->first() ?? Term::orderByDesc('id')->first();
    }

    // Load subjects, students and marks for one class + term, then let Report do the maths
    private function compute(SchoolClass $c, Term $term): array
    {
        $subjects = $c->subjects()->orderBy('name')->pluck('name', 'subjects.id')->all();
        $students = $c->students()->orderBy('name')->get();
        $scores = [];
        foreach (Score::where('term_id', $term->id)->whereIn('student_id', $students->pluck('id'))->get() as $s) {
            $scores[$s->student_id . '|' . $s->subject_id] = [
                'ca1' => $s->ca1 === null ? null : (float) $s->ca1,
                'ca2' => $s->ca2 === null ? null : (float) $s->ca2,
                'ca3' => $s->ca3 === null ? null : (float) $s->ca3,
                'exam' => $s->exam === null ? null : (float) $s->exam,
            ];
        }
        $result = Report::build($subjects, $students->pluck('name', 'id')->all(), $scores, School::settings($c)['bands']);
        // Attendance and comments saved for this class and term, keyed by student id
        $remarks = TermRemark::where('term_id', $term->id)->whereIn('student_id', $students->pluck('id'))->get()->keyBy('student_id');
        // Subject teacher names (shown small under each subject on the card)
        $teachers = TeacherSubject::with('teacher')->where('school_class_id', $c->id)->get()->groupBy('subject_id')
            ->map(fn ($g) => $g->pluck('teacher.name')->filter()->implode(', '))->all();
        // Fee items for the school bills page
        $fees = ClassFee::where('school_class_id', $c->id)->where('term_id', $term->id)->pluck('amount', 'item')->all();
        return ['subjects' => $subjects, 'students' => $students, 'result' => $result, 'remarks' => $remarks, 'teachers' => $teachers, 'fees' => $fees];
    }

    private function classReadyToPrint(array $data): bool
    {
        return $data['subjects'] !== [] && $data['students']->isNotEmpty() && $data['result']['final'];
    }

    private function blockedPrintRedirect(SchoolClass $class, Term $term, string $message)
    {
        return redirect()->route($this->who() . '.broadsheet', ['class_id' => $class->id, 'term_id' => $term->id])
            ->with('error', $message);
    }

    // Class table: every student, every subject, totals, positions, and who is still missing marks
    public function broadsheet(Request $r)
    {
        $classes = $this->allowedClasses();
        if (!session('admin_id')) {
            abort_if($classes->isEmpty(), 403, 'Only the class teacher or administrator can open class report cards.');
        }
        $class = $r->filled('class_id') ? $classes->firstWhere('id', (int) $r->class_id) : null;
        $term = $this->pickTerm($r);
        $data = ($class && $term) ? $this->compute($class, $term) : null;
        return view('report.broadsheet', ['who' => $this->who(), 'classes' => $classes, 'class' => $class, 'terms' => Term::orderByDesc('id')->get(), 'term' => $term, 'data' => $data]);
    }

    // Attendance + comments page (class teacher or admin)
    public function remarks(Request $r)
    {
        $classes = $this->allowedClasses();
        $class = $r->filled('class_id') ? $classes->firstWhere('id', (int) $r->class_id) : null;
        if (!session('admin_id')) {
            abort_if($classes->isEmpty(), 403, 'Only the class teacher or administrator can open attendance and comments.');
            abort_unless($class && $classes->contains('id', $class->id), 403, 'Only the class teacher or administrator can open attendance and comments.');
        }
        $term = $this->pickTerm($r);
        $data = ($class && $term) ? $this->compute($class, $term) : null;
        return view('report.remarks', ['who' => $this->who(), 'classes' => $classes, 'class' => $class, 'terms' => Term::orderByDesc('id')->get(),
                                       'term' => $term, 'data' => $data, 'comments' => $class ? School::settings($class)['comments'] : []]);
    }

    public function saveRemarks(Request $r)
    {
        $class = SchoolClass::findOrFail($r->class_id);
        $this->authorizeClass($class);
        $this->authorizeClassManagement($class);
        $term = Term::findOrFail($r->term_id);
        if ($term->is_locked) return back()->with('error', 'This term is locked.');

        $isAdmin = (bool) session('admin_id');
        $ids = $class->students()->pluck('id')->all();
        $maxDays = $term->days_opened ?: 366;
        $rows = [];

        // Validate first (save nothing if something is wrong)
        foreach ((array) $r->input('rows', []) as $sid => $f) {
            if (!in_array((int) $sid, $ids)) continue;
            $present = trim((string) ($f['present'] ?? ''));
            if ($present !== '' && (!ctype_digit($present) || (int) $present > $maxDays)) {
                return back()->withInput()->with('error', (Student::find($sid)->name ?? 'A student') . ": days present must be a whole number from 0 to $maxDays.");
            }
            $row = ['days_present' => $present === '' ? null : (int) $present,
                    'class_teacher_comment' => trim((string) ($f['ct'] ?? '')) ?: null,
                    'promotion' => in_array($f['promotion'] ?? '', config('school.promotion')) ? $f['promotion'] : null];
            // Only the administrator (head) writes the head's comment
            if ($isAdmin) {
                $row['head_comment'] = trim((string) ($f['head'] ?? '')) ?: null;
                $fee = trim((string) ($f['fees'] ?? ''));
                if ($fee !== '' && (!is_numeric($fee) || $fee < 0)) return back()->withInput()->with('error', 'Outstanding fees must be a number.');
                $row['outstanding_fees'] = $fee === '' ? null : (float) $fee;
            }
            $rows[(int) $sid] = $row;
        }
        foreach ($rows as $sid => $row) {
            TermRemark::updateOrCreate(['student_id' => $sid, 'term_id' => $term->id], $row);
        }
        return back()->with('success', 'Attendance and comments saved.');
    }

    /* ---------------- Affective / psychomotor ratings ---------------- */

    public function ratings(Request $r, Student $student)
    {
        $class = $student->schoolClass; $this->authorizeClass($class);
        $this->authorizeClassManagement($class);
        $term = $this->pickTerm($r); abort_unless($term, 404);
        $rem = TermRemark::where('student_id', $student->id)->where('term_id', $term->id)->first();
        return view('report.ratings', ['who' => $this->who(), 'student' => $student, 'class' => $class, 'term' => $term,
                                       'ratings' => $rem->ratings ?? [], 'cfg' => School::settings($class)]);
    }

    public function saveRatings(Request $r, Student $student)
    {
        $this->authorizeClass($student->schoolClass);
        $this->authorizeClassManagement($student->schoolClass);
        $term = Term::findOrFail($r->term_id);
        if ($term->is_locked) return back()->with('error', 'This term is locked.');
        $clean = [];
        foreach (collect(School::settings($student->schoolClass)['traits'])->flatMap(fn ($g) => array_keys($g)) as $key) {
            $v = (int) ($r->input('ratings.' . $key) ?? 0);
            if ($v >= 1 && $v <= 5) $clean[$key] = $v;
        }
        TermRemark::updateOrCreate(['student_id' => $student->id, 'term_id' => $term->id], ['ratings' => $clean]);
        return redirect()->route($this->who() . '.remarks', ['class_id' => $student->school_class_id, 'term_id' => $term->id])->with('success', 'Ratings saved for ' . $student->name . '.');
    }

    // Give every student who has NO ratings yet the same starting rating (teacher then adjusts exceptions)
    public function defaultRatings(Request $r)
    {
        $class = SchoolClass::findOrFail($r->class_id); $this->authorizeClass($class);
        $this->authorizeClassManagement($class);
        $term = Term::findOrFail($r->term_id);
        if ($term->is_locked) return back()->with('error', 'This term is locked.');
        $value = max(1, min(5, (int) $r->input('value', 4)));
        $all = collect(School::settings($class)['traits'])->flatMap(fn ($g) => array_keys($g))->mapWithKeys(fn ($k) => [$k => $value])->all();
        $n = 0;
        foreach ($class->students as $s) {
            $rem = TermRemark::firstOrNew(['student_id' => $s->id, 'term_id' => $term->id]);
            if (empty($rem->ratings)) { $rem->ratings = $all; $rem->save(); $n++; }
        }
        return back()->with('success', "Starting rating $value given to $n students. Open a student to change any trait.");
    }

    // Printable cards for the whole class
    public function cards(Request $r)
    {
        $class = SchoolClass::findOrFail($r->class_id);
        $this->authorizeClass($class);
        $this->authorizeClassManagement($class);
        $term = $this->pickTerm($r);
        abort_unless($term, 404, 'No term found.');
        $data = $this->compute($class, $term);
        if (!$this->classReadyToPrint($data)) {
            return $this->blockedPrintRedirect($class, $term, 'Complete every required test and exam mark for every student in this class before printing report cards.');
        }
        return view('report.cards', $data + ['class' => $class, 'term' => $term, 'only' => null, 'cfg' => School::settings($class), 'bills' => $r->input('bills', '1') === '1']);
    }

    // Printable card for one student
    public function card(Request $r, Student $student)
    {
        $class = $student->schoolClass;
        $this->authorizeClass($class);
        $this->authorizeClassManagement($class);
        $term = $this->pickTerm($r);
        abort_unless($term, 404, 'No term found.');
        $data = $this->compute($class, $term);
        if (!$this->classReadyToPrint($data)) {
            return $this->blockedPrintRedirect($class, $term, 'Complete every required test and exam mark for every student in this class before printing report cards.');
        }
        return view('report.cards', $data + ['class' => $class, 'term' => $term, 'only' => $student->id, 'cfg' => School::settings($class), 'bills' => $r->input('bills', '1') === '1']);
    }
}
