<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request; use Illuminate\Support\Carbon; use Illuminate\Support\Facades\Hash; use App\Models\{Exam,Attempt,ObjectiveQuestion,Student};
class StudentController extends Controller {
 private function own(Attempt $a){abort_unless($a->student_id==session('student_id'),403); return $a;}
 public function dashboard(){ $s=Student::with('schoolClass')->findOrFail(session('student_id')); $exams=Exam::where('school_class_id',$s->school_class_id)->where('is_published',true)->with('subject')->get(); return view('student.dashboard',['student'=>$s,'exams'=>$exams]); }
 public function changePassword(Request $r)
 {
  $data=$r->validate([
   'current_password'=>'required|string',
   'password'=>'required|string|min:6|confirmed|different:current_password',
  ]);
  $student=Student::findOrFail(session('student_id'));
  if(!Hash::check($data['current_password'],$student->password))return back()->withErrors(['current_password'=>'The current password is incorrect.']);
  $student->update(['password'=>Hash::make($data['password'])]);
  return back()->with('success','Password changed.');
 }

 // Start (or resume) an exam attempt for the logged-in student.
 public function start(Exam $exam){
  $s=Student::findOrFail(session('student_id'));
  // Only the student's own class, and only published exams
  abort_unless($exam->school_class_id==$s->school_class_id && $exam->is_published,403);
  $a=Attempt::where('exam_id',$exam->id)->where('student_id',$s->id)->first();
  if(!$a){
   // Pick the random question set ONCE and save it, so refresh/re-login never changes it
   $pool=$exam->objectiveQuestions()->where('is_active',true)->inRandomOrder()->limit($exam->objective_count)->get();
   abort_if($pool->count()<$exam->objective_count,422,'The question bank does not contain enough objective questions.');
   $ids=$pool->pluck('id')->shuffle()->values()->all();
   // Shuffle the A-D options separately for every question
   $orders=[]; foreach($ids as $qid){$orders[$qid]=collect(['A','B','C','D'])->shuffle()->values()->all();}
   try{
    $a=Attempt::create(['exam_id'=>$exam->id,'student_id'=>$s->id,'objective_question_ids'=>$ids,'objective_answers'=>[],'option_orders'=>$orders,'objective_started_at'=>now(),'objective_ends_at'=>now()->addMinutes($exam->objective_minutes),'status'=>'objective']);
   }catch(\Illuminate\Database\QueryException $e){
    // Double-tap: the first request already created it, so just load that one
    $a=Attempt::where('exam_id',$exam->id)->where('student_id',$s->id)->firstOrFail();
   }
  }
  return redirect()->route('student.attempt',$a);
 }
 public function show(Attempt $attempt){$a=$this->own($attempt); if($a->status!='objective')return redirect()->route('student.theory',$a); if(now()->greaterThan($a->objective_ends_at))return $this->moveToTheory($a); $questions=ObjectiveQuestion::whereIn('id',$a->objective_question_ids)->get()->keyBy('id'); $ordered=collect($a->objective_question_ids)->map(fn($id)=>$questions[$id])->filter(); return view('student.objective',['saved'=>$a->objective_answers??[],'attempt'=>$a,'questions'=>$ordered,'theoryQuestions'=>$a->exam->theoryQuestions,'remaining'=>max(0,now()->diffInSeconds($a->objective_ends_at,false))]); }

 // Student pressed Submit (or the timer auto-submitted).
 public function submitObjective(Request $r,Attempt $attempt){
  $a=$this->own($attempt);
  if($a->status!='objective')return redirect()->route('student.theory',$a);
  // 30s grace for slow Wi-Fi; later answers are ignored (the autosaved ones are still scored)
  if(now()->lessThanOrEqualTo($a->objective_ends_at->copy()->addSeconds(30))){
   $a->update(['objective_answers'=>$this->cleanAnswers($a,$r->input('answers',[]))]);
  }
  return $this->moveToTheory($a);
 }
 public function autosave(Request $r,Attempt $attempt){$a=$this->own($attempt); if($a->status!='objective'||now()->greaterThan($a->objective_ends_at->copy()->addSeconds(30)))return response()->json(['ok'=>false],409); $a->update(['objective_answers'=>$this->cleanAnswers($a,$r->input('answers',[]))]); return response()->json(['ok'=>true]);}

 public function offlineSync(Request $r, Attempt $attempt)
 {
  $a=$this->own($attempt);
  $data=$r->validate([
   'answers'=>'sometimes|array',
   'answers.*'=>'in:A,B,C,D',
   'complete'=>'sometimes|boolean',
   'objective_completed_at'=>'nullable|integer|min:0|max:4102444800000',
   'theory_finished_at'=>'nullable|integer|min:0|max:4102444800000',
  ]);
  $answers=$this->cleanAnswers($a,$data['answers']??[]);
  $complete=(bool)($data['complete']??false);
  $completedAt=null;
  if($complete){
   if(empty($data['objective_completed_at']))return response()->json(['message'=>'The offline completion time is missing.'],422);
   $completedAt=$this->offlineTimestamp((int)$data['objective_completed_at']);
   if(!$a->objective_started_at||!$a->objective_ends_at
      ||$completedAt->lt($a->objective_started_at)
      ||$completedAt->gt($a->objective_ends_at->copy()->addSeconds(30))){
    return response()->json(['message'=>'The recorded objective completion time is outside this exam window.'],422);
   }
  }
  $theoryStartedAt=$a->theory_started_at;
  if($complete&&$a->status==='objective')$theoryStartedAt=$completedAt;
  elseif($complete&&in_array($a->status,['theory','theory_expired'],true)
      &&$a->theory_started_at
      &&$a->theory_started_at->gt($a->objective_ends_at->copy()->addSeconds(30))
      &&$completedAt->lt($a->theory_started_at))$theoryStartedAt=$completedAt;
  $theoryEndsAt=$theoryStartedAt?->copy()->addMinutes($a->exam->theory_minutes);
  $finishedAt=null;
  if(!empty($data['theory_finished_at'])){
   if(!$theoryStartedAt||!$theoryEndsAt)return response()->json(['message'=>'The theory section has not started.'],409);
   $finishedAt=$this->offlineTimestamp((int)$data['theory_finished_at']);
   if($finishedAt->lt($theoryStartedAt)||$finishedAt->gt($theoryEndsAt->copy()->addSeconds(30))){
    return response()->json(['message'=>'The recorded theory completion time is outside this exam window.'],422);
   }
  }

  if($complete){
   if($a->status==='objective'){
    $a->objective_answers=$answers;
    $a->objective_score=$this->computeScore($a);
    $a->theory_started_at=$completedAt;
    $a->theory_ends_at=$completedAt->copy()->addMinutes($a->exam->theory_minutes);
    $a->status='theory';
    $a->save();
   }elseif(in_array($a->status,['theory','theory_expired'],true)){
    $a->objective_answers=$answers;
    $a->objective_score=$this->computeScore($a);
    if($a->theory_started_at&&$a->theory_started_at->gt($a->objective_ends_at->copy()->addSeconds(30))
       &&$completedAt->lt($a->theory_started_at)){
     $a->theory_started_at=$completedAt;
     $a->theory_ends_at=$completedAt->copy()->addMinutes($a->exam->theory_minutes);
     if($a->status==='theory_expired'&&empty($data['theory_finished_at']))$a->status='theory';
    }
    $a->save();
   }elseif(!in_array($a->status,['theory_expired','completed'],true)){
    return response()->json(['message'=>'This exam attempt cannot be synchronized.'],409);
   }
  }elseif($a->status==='objective'){
   if(now()->greaterThan($a->objective_ends_at->copy()->addSeconds(30))){
    return response()->json(['message'=>'The objective section has expired. Reconnect and submit the saved completion record.'],409);
   }
   $a->update(['objective_answers'=>$answers]);
  }

  if($finishedAt&&$a->status==='theory')$a->update(['status'=>'theory_expired']);

  return response()->json(['ok'=>true,'status'=>$a->fresh()->status]);
 }

 private function offlineTimestamp(int $milliseconds): Carbon
 {
  return Carbon::createFromTimestampMsUTC($milliseconds)->setTimezone(config('app.timezone'));
 }

 // Keep only real question ids with letters A-D (stops tampered data)
 private function cleanAnswers(Attempt $a,$input){
  $clean=[];
  foreach((array)$input as $qid=>$ans){
   if(in_array((int)$qid,$a->objective_question_ids)&&in_array(strtoupper((string)$ans),['A','B','C','D']))$clean[(int)$qid]=strtoupper($ans);
  }
  return $clean;
 }
 // Score = sum of marks for every saved answer that matches the correct option
 private function computeScore(Attempt $a){
  $qs=ObjectiveQuestion::whereIn('id',$a->objective_question_ids)->get()->keyBy('id');
  $saved=$a->objective_answers??[]; $score=0;
  foreach($a->objective_question_ids as $id){$q=$qs[$id]??null; if($q && strtoupper($saved[$id]??'')===$q->correct_option)$score+=$q->mark;}
  return $score;
 }
 // Close the objective section (also used when the time simply runs out) and open theory.
 // IMPORTANT: scoring happens HERE, so a student whose phone died still gets the autosaved answers marked.
 private function moveToTheory(Attempt $a){
  if(!$a->theory_started_at){
   $a->update(['objective_score'=>$this->computeScore($a),'theory_started_at'=>now(),'theory_ends_at'=>now()->addMinutes($a->exam->theory_minutes),'status'=>'theory']);
  }
  return redirect()->route('student.theory',$a);
 }
 public function theory(Attempt $attempt){$a=$this->own($attempt); if($a->status==='objective')return redirect()->route('student.attempt',$a); if($a->status==='completed')return view('student.finished',['attempt'=>$a]); if(now()->greaterThan($a->theory_ends_at)){ $a->update(['status'=>'theory_expired']); return view('student.finished',['attempt'=>$a]); } return view('student.theory',['attempt'=>$a,'questions'=>$a->exam->theoryQuestions,'remaining'=>max(0,now()->diffInSeconds($a->theory_ends_at,false))]); }
 public function finish(Attempt $attempt){$a=$this->own($attempt); if($a->status==='theory' && now()->lessThan($a->theory_ends_at))return back()->withErrors(['time'=>'Please wait until the theory display period ends.']); if($a->status==='theory')$a->update(['status'=>'theory_expired']); return view('student.finished',['attempt'=>$a]); }
}
