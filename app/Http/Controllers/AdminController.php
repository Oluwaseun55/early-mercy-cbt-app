<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request; use Illuminate\Support\Facades\{DB,Hash}; use App\Models\{Admin,SchoolClass,Student,Subject,Exam,ObjectiveQuestion,TheoryQuestion,Attempt,Term};
class AdminController extends Controller {
 public function dashboard(){return view('admin.dashboard',['classes'=>SchoolClass::count(),'students'=>Student::count(),'subjects'=>Subject::count(),'exams'=>Exam::count()]);}
 public function markSheets(){return view('admin.mark-sheets',['classes'=>SchoolClass::with('subjects')->orderBy('name')->get(),'term'=>Term::where('is_current',true)->first()]);}
 public function passwordForm(){return view('auth.admin-change-password');}
 public function updatePassword(Request $r){
  $d=$r->validate(['current_password'=>'required|string','password'=>'required|string|min:12|confirmed|different:current_password']);
  $admin=Admin::findOrFail(session('admin_id'));
  if(!Hash::check($d['current_password'],$admin->password))return back()->withErrors(['current_password'=>'The current password is incorrect.']);
  $admin->update(['password'=>Hash::make($d['password']),'must_change_password'=>false]);
  session(['admin_password_change_required'=>false]);
  return redirect()->route('admin.dashboard')->with('success','Administrator password changed.');
 }
 public function classes(){return view('admin.classes',['items'=>SchoolClass::all()]);}
 public function storeClass(Request $r){$r->validate(['name'=>'required','arm'=>'nullable']); SchoolClass::create($r->only('name','arm')); return back()->with('success','Class added.');}
 public function students(){return view('admin.students',['items'=>Student::with('schoolClass')->get(),'classes'=>SchoolClass::all()]);}
 public function storeStudent(Request $r){$d=$r->validate(['school_class_id'=>'required|exists:school_classes,id','name'=>'required|string|max:100']); $id=Student::newLoginId(); $password=Student::newPassword(); Student::create(['school_class_id'=>$d['school_class_id'],'admission_no'=>$id,'name'=>$d['name'],'password'=>Hash::make($password)]); return back()->with('success','Student registered. Login ID: '.$id.' Temporary password: '.$password.'. Give these credentials to the student; the password will not be shown again.');}
 public function deleteStudent(Student $student){$student->delete(); return back()->with('success','Student removed.');}
 public function resetStudentPassword(Student $student){$password=Student::newPassword(); $student->update(['password'=>Hash::make($password)]); return back()->with('success','Temporary password for '.$student->name.': '.$password.' Share it securely; it will not be shown again.');}
 public function subjects(){return view('admin.subjects',['items'=>Subject::all()]);}
 public function storeSubject(Request $r){$d=$r->validate(['name'=>'required','code'=>'nullable']); Subject::create($d); return back()->with('success','Subject added.');}
 public function exams(Request $r){$items=Exam::with(['schoolClass','subject'])->withCount('attempts')->when($r->filled('class_id'),fn($q)=>$q->where('school_class_id',$r->class_id))->when($r->filled('subject_id'),fn($q)=>$q->where('subject_id',$r->subject_id))->latest()->get(); return view('admin.exams',['items'=>$items,'classes'=>SchoolClass::with('subjects')->get(),'subjects'=>Subject::orderBy('name')->get(),'filterClass'=>$r->input('class_id'),'filterSubject'=>$r->input('subject_id')]);}
 public function storeExam(Request $r){$d=$r->validate(['school_class_id'=>'required|exists:school_classes,id','subject_id'=>'required|exists:subjects,id','title'=>'required','objective_count'=>'required|integer|min:1','objective_minutes'=>'required|integer|min:1','theory_minutes'=>'required|integer|min:1','objective_total'=>'required|numeric|min:1','theory_total'=>'required|numeric|min:0']); $d['is_published']=$r->boolean('is_published'); Exam::create($d); SchoolClass::find($d['school_class_id'])->subjects()->syncWithoutDetaching([$d['subject_id']]); return redirect()->route('admin.exams')->with('success','Examination created.');}
 public function questions(Exam $exam){return view('admin.questions',['exam'=>$exam,'objective'=>$exam->objectiveQuestions()->where('is_active',true)->get(),'archivedObjective'=>$exam->objectiveQuestions()->where('is_active',false)->get(),'theory'=>$exam->theoryQuestions]);}
 public function storeObjective(Request $r, Exam $exam){$d=$r->validate(['question'=>'required','option_a'=>'required','option_b'=>'required','option_c'=>'required','option_d'=>'required','correct_option'=>'required|in:A,B,C,D','mark'=>'required|numeric|min:0.1']); $exam->objectiveQuestions()->create($d); return back()->with('success','Objective question added.');}
 public function storeTheory(Request $r, Exam $exam){$d=$r->validate(['question'=>'required','mark'=>'required|numeric|min:0']); $exam->theoryQuestions()->create($d); return back()->with('success','Theory question added.');}
 public function marks(Exam $exam){$attempts=$exam->attempts()->with('student')->whereIn('status',['theory','theory_expired','completed'])->get(); return view('admin.marks',['exam'=>$exam,'attempts'=>$attempts]);}
 public function saveMarks(Request $r, Exam $exam){$r->validate(['scores'=>'sometimes|array','scores.*'=>'nullable|numeric|min:0']); $updates=[]; $errors=[]; foreach($r->input('scores',[]) as $id=>$score){$attempt=Attempt::where('exam_id',$exam->id)->findOrFail($id); if($score===null||$score==='')continue; if((float)$score>(float)$exam->theory_total){$errors[]=$attempt->student->name.' has a theory score above '.$exam->theory_total.'.'; continue;} $updates[$attempt->id]=(float)$score;} if($errors)return back()->withInput()->with('error','Nothing saved. '.implode(' ',$errors)); DB::transaction(function()use($updates){foreach($updates as $id=>$score)Attempt::whereKey($id)->update(['theory_score'=>$score,'status'=>'completed']);}); return back()->with('success','Theory marks saved.');}
 public function results(){return view('admin.results',['attempts'=>Attempt::with(['student.schoolClass','exam.subject'])->latest('updated_at')->get()]);}
}
