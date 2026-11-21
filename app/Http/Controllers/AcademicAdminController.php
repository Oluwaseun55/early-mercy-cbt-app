<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Models\{Teacher, TeacherSubject, SchoolClass, Subject, Term, ClassFee};
use App\Support\School;

/** Admin screens for: teachers, which subjects each class offers, and academic terms. */
class AcademicAdminController extends Controller
{
    /* ---------------------------------------------------------- TEACHERS */

    public function teachers()
    {
        return view('admin.teachers', ['items' => Teacher::withCount('assignments')->orderBy('name')->get()]);
    }

    public function storeTeacher(Request $r)
    {
        $d = $r->validate(['name' => 'required|max:100', 'username' => 'required|alpha_dash|unique:teachers', 'password' => 'required|min:6']);
        $d['password'] = Hash::make($d['password']);
        $t = Teacher::create($d);
        return redirect()->route('admin.teachers.manage', $t)->with('success', 'Teacher added. Now give them their class and subjects.');
    }

    // One teacher: set class-teacher roles and subject assignments
    public function manageTeacher(Teacher $teacher)
    {
        return view('admin.teacher-manage', [
            'teacher' => $teacher,
            'headOf' => $teacher->classesAsClassTeacher()->get(),
            'assignments' => $teacher->assignments()->with(['schoolClass', 'subject'])->get(),
            'classes' => SchoolClass::orderBy('name')->get(),
            'subjects' => Subject::orderBy('name')->get(),
        ]);
    }

    // Make this teacher the class teacher of a class (replaces the previous one)
    public function setClassTeacher(Request $r, Teacher $teacher)
    {
        $r->validate(['school_class_id' => 'required|exists:school_classes,id']);
        SchoolClass::findOrFail($r->school_class_id)->update(['class_teacher_id' => $teacher->id]);
        return back()->with('success', 'Class teacher saved.');
    }

    public function removeClassTeacher(Teacher $teacher, SchoolClass $schoolClass)
    {
        if ($schoolClass->class_teacher_id == $teacher->id) $schoolClass->update(['class_teacher_id' => null]);
        return back()->with('success', 'Class teacher role removed.');
    }

    // Give the teacher one subject in one class (also makes the class offer that subject)
    public function assign(Request $r, Teacher $teacher)
    {
        $d = $r->validate(['school_class_id' => 'required|exists:school_classes,id', 'subject_id' => 'required|exists:subjects,id']);
        TeacherSubject::firstOrCreate(['teacher_id' => $teacher->id] + $d);
        SchoolClass::find($d['school_class_id'])->subjects()->syncWithoutDetaching([$d['subject_id']]);
        return back()->with('success', 'Subject assigned.');
    }

    public function unassign(TeacherSubject $assignment)
    {
        $assignment->delete();
        return back()->with('success', 'Assignment removed.');
    }

    public function resetTeacherPassword(Teacher $teacher)
    {
        $password = Str::random(24);
        $teacher->update(['password' => Hash::make($password)]);
        return back()->with('success', 'Temporary password for ' . $teacher->name . ': ' . $password . ' Share it securely; it will not be shown again.');
    }

    public function deleteTeacher(Teacher $teacher)
    {
        $teacher->delete(); // class_teacher_id becomes empty automatically; marks already entered are kept
        return redirect()->route('admin.teachers')->with('success', 'Teacher removed. Marks they entered are kept.');
    }

    /* ---------------------------------------------------------- SUBJECTS PER CLASS */

    public function classSubjects()
    {
        return view('admin.class-subjects', ['classes' => SchoolClass::with('subjects')->orderBy('name')->get(), 'subjects' => Subject::orderBy('name')->get()]);
    }

    public function saveClassSubjects(Request $r, SchoolClass $schoolClass)
    {
        $r->validate(['subject_ids' => 'array', 'subject_ids.*' => 'exists:subjects,id']);
        $schoolClass->subjects()->sync($r->input('subject_ids', []));
        return back()->with('success', $schoolClass->label() . ': subjects saved.');
    }

    // Replace this class's subjects with the standard list for its level (junior / primary)
    public function applyLevelDefaults(SchoolClass $schoolClass)
    {
        $s = School::settings($schoolClass);
        $names = config('school.levels.' . $s['level'] . '.default_subjects', []);
        if (!$names) return back()->with('error', $schoolClass->label() . ' (' . $s['level_label'] . ') has no standard list because subjects differ by department. Tick them by hand.');
        $ids = collect($names)->map(fn ($n) => Subject::firstOrCreate(['name' => $n])->id)->all(); // creates any missing subject
        $schoolClass->subjects()->sync($ids);
        return back()->with('success', $schoolClass->label() . ': standard ' . $s['level_label'] . ' subjects applied (' . count($ids) . ').');
    }

    /* ---------------------------------------------------------- SCHOOL FEES (page 2 of the card) */

    public function fees(Request $r)
    {
        $classes = SchoolClass::orderBy('name')->get(); $terms = Term::orderByDesc('id')->get();
        $class = $r->filled('class_id') ? SchoolClass::find($r->class_id) : null;
        $term = $r->filled('term_id') ? Term::find($r->term_id) : (Term::where('is_current', true)->first() ?? $terms->first());
        $amounts = ($class && $term) ? ClassFee::where('school_class_id', $class->id)->where('term_id', $term->id)->pluck('amount', 'item')->all() : [];
        return view('admin.fees', ['classes' => $classes, 'terms' => $terms, 'class' => $class, 'term' => $term, 'amounts' => $amounts, 'items' => config('school.bill_items')]);
    }

    public function saveFees(Request $r)
    {
        $r->validate(['school_class_id' => 'required|exists:school_classes,id', 'term_id' => 'required|exists:terms,id']);
        $where = ['school_class_id' => $r->school_class_id, 'term_id' => $r->term_id];
        foreach (config('school.bill_items') as $i => $item) {
            $v = trim((string) $r->input("amount.$i", ''));
            if ($v !== '' && (!is_numeric($v) || $v < 0)) return back()->withInput()->with('error', "$item: amount must be a number.");
        }
        foreach (config('school.bill_items') as $i => $item) {
            $v = trim((string) $r->input("amount.$i", ''));
            if ($v === '') ClassFee::where($where)->where('item', $item)->delete();      // empty = item not charged
            else ClassFee::updateOrCreate($where + ['item' => $item], ['amount' => (float) $v]);
        }
        return back()->with('success', 'Fees saved.');
    }

    /* ---------------------------------------------------------- TERMS */

    public function terms()
    {
        return view('admin.terms', ['items' => Term::orderByDesc('id')->get()]);
    }

    public function storeTerm(Request $r)
    {
        $d = $r->validate(['session' => ['required', 'regex:/^\d{4}\/\d{4}$/'], 'name' => 'required|in:First Term,Second Term,Third Term', 'days_opened' => 'nullable|integer|min:1|max:366']);
        if (Term::where(['session' => $d['session'], 'name' => $d['name']])->exists()) return back()->with('error', 'That term already exists.');
        Term::create($d);
        return back()->with('success', 'Term added. Press "Make current" to start using it.');
    }

    // How many days the school opened this term (used for the attendance line on the card)
    public function setDays(Request $r, Term $term)
    {
        $term->update($r->validate(['days_opened' => 'nullable|integer|min:1|max:366', 'next_term_begins' => 'nullable|date', 'next_term_ends' => 'nullable|date']));
        return back()->with('success', 'Term details saved.');
    }

    // Only one term is current at a time
    public function makeCurrent(Term $term)
    {
        Term::query()->update(['is_current' => false]);
        $term->update(['is_current' => true]);
        return back()->with('success', $term->label() . ' is now the current term.');
    }

    public function toggleLock(Term $term)
    {
        $term->update(['is_locked' => !$term->is_locked]);
        return back()->with('success', $term->is_locked ? 'Term locked: teachers can no longer change marks.' : 'Term unlocked.');
    }
}
