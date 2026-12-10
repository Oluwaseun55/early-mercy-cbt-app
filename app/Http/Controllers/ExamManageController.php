<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\{Exam, ObjectiveQuestion, TheoryQuestion, SchoolClass, Subject};

/**
 * Edit / delete / publish for exams and their questions.
 * Objective questions used by attempts are versioned or archived to preserve historical results.
 */
class ExamManageController extends Controller
{
    /* ------------------------------------------------------------ EXAM */

    // Turn an exam on/off for students
    public function togglePublish(Exam $exam)
    {
        if (!$exam->is_published) {
            // Cannot publish an exam that would crash when a student starts it
            $have = $exam->objectiveQuestions()->where('is_active', true)->count();
            if ($have < $exam->objective_count) {
                return back()->with('error', "Cannot publish: needs {$exam->objective_count} objective questions but only $have exist.");
            }
        }
        $exam->update(['is_published' => !$exam->is_published]);
        return back()->with('success', $exam->is_published ? 'Exam is now LIVE for students.' : 'Exam hidden from students.');
    }

    public function editExam(Exam $exam)
    {
        return view('admin.exam-edit', [
            'exam' => $exam,
            'classes' => SchoolClass::with('subjects')->get(),
            'subjects' => Subject::orderBy('name')->get(),
            'locked' => $exam->attempts()->exists(), // true = students already started
        ]);
    }

    public function updateExam(Request $r, Exam $exam)
    {
        $d = $r->validate([
            'title' => 'required',
            'school_class_id' => 'sometimes|required|exists:school_classes,id',   // 'sometimes' = field may be missing when locked
            'subject_id' => 'sometimes|required|exists:subjects,id',
            'objective_count' => 'required|integer|min:1',
            'objective_minutes' => 'required|integer|min:1',
            'theory_minutes' => 'required|integer|min:1',
            'objective_total' => 'required|numeric|min:1',
            'theory_total' => 'required|numeric|min:0',
        ]);
        // If students already started, class / subject / number of questions can no longer change
        if ($exam->attempts()->exists()) {
            unset($d['school_class_id'], $d['subject_id'], $d['objective_count']);
        }
        $exam->update($d);
        // Make sure the class offers this exam's subject, so mark sheets and the CBT score import can find it
        $exam->schoolClass->subjects()->syncWithoutDetaching([$exam->subject_id]);
        return redirect()->route('admin.exams')->with('success', 'Exam updated.');
    }

    public function deleteExam(Exam $exam)
    {
        if ($exam->attempts()->exists()) {
            return back()->with('error', 'This exam already has student attempts and results, so it cannot be deleted. Hide it instead (Unpublish).');
        }
        $exam->delete(); // its questions are removed automatically (database cascade)
        return redirect()->route('admin.exams')->with('success', 'Exam deleted.');
    }

    /* ------------------------------------------------------------ OBJECTIVE QUESTIONS */

    public function editObjective(ObjectiveQuestion $question)
    {
        return view('admin.objective-edit', ['q' => $question, 'locked' => $question->exam->attempts()->exists()]);
    }

    public function updateObjective(Request $r, ObjectiveQuestion $question)
    {
        $d = $r->validate([
            'question' => 'required', 'option_a' => 'required', 'option_b' => 'required',
            'option_c' => 'required', 'option_d' => 'required',
            'correct_option' => 'required|in:A,B,C,D', 'mark' => 'required|numeric|min:0.1',
        ]);

        $versioned = DB::transaction(function () use ($question, $d) {
            if (!$this->hasAttemptsUsingQuestion($question)) {
                $question->update($d);
                return false;
            }

            $question->update(['is_active' => false]);
            $question->exam->objectiveQuestions()->create($d);
            return true;
        });

        $message = $versioned
            ? 'Question updated for future attempts. Existing attempts keep their original question and score.'
            : 'Question updated.';

        return redirect()->route('admin.questions', $question->exam_id)->with('success', $message);
    }

    public function deleteObjective(ObjectiveQuestion $question)
    {
        if ($this->hasAttemptsUsingQuestion($question)) {
            $question->update(['is_active' => false]);
            $message = 'Question removed from future attempts. Existing attempts and results are preserved.';
        } else {
            $question->delete();
            $message = 'Question deleted.';
        }

        $examId = $question->exam_id;
        return redirect()->route('admin.questions', $examId)->with('success', $message);
    }

    public function restoreObjective(ObjectiveQuestion $question)
    {
        $question->update(['is_active' => true]);
        return redirect()->route('admin.questions', $question->exam_id)->with('success', 'Question restored for future attempts.');
    }

    private function hasAttemptsUsingQuestion(ObjectiveQuestion $question): bool
    {
        return $question->exam->attempts()
            ->get(['objective_question_ids'])
            ->contains(fn ($attempt) => collect($attempt->objective_question_ids ?? [])
                ->contains(fn ($id) => (int) $id === (int) $question->id));
    }

    /* ------------------------------------------------------------ THEORY QUESTIONS (no scoring impact, always editable) */

    public function editTheory(TheoryQuestion $question)
    {
        return view('admin.theory-edit', ['q' => $question]);
    }

    public function updateTheory(Request $r, TheoryQuestion $question)
    {
        $question->update($r->validate(['question' => 'required', 'mark' => 'required|numeric|min:0']));
        return redirect()->route('admin.questions', $question->exam_id)->with('success', 'Theory question updated.');
    }

    public function deleteTheory(TheoryQuestion $question)
    {
        $examId = $question->exam_id;
        $question->delete();
        return redirect()->route('admin.questions', $examId)->with('success', 'Theory question deleted.');
    }
}
