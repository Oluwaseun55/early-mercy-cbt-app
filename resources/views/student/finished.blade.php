@extends('layouts.app')
@section('content')
<div class="card card-body">
  <h3 class="emc-page-title"><x-icon name="check-circle" />Examination session ended</h3>
  <p>Your examination session has ended. Your objective score has been recorded. Theory marks will be added after your physical answer booklet has been marked by the school.</p>
  <p>Objective score: <strong>{{$attempt->objective_score}}</strong> / {{$attempt->exam->objective_total}}</p>
  <p id="syncStatus" role="status">Checking for exam progress saved on this device...</p>
  <form method="post" action="{{route('student.logout')}}">@csrf<button class="btn btn-primary emc-icon-button"><x-icon name="log-out" />Log out</button></form>
</div>
<script>
const attemptId={{$attempt->id}};
const stateKey='emc_exam_'+attemptId,answersKey='emc_answers_'+attemptId;
const syncStatus=document.getElementById('syncStatus');
async function syncPendingExam(){
 try{
  const state=JSON.parse(localStorage.getItem(stateKey)||'null');
  if(!state||!state.answers){syncStatus.textContent='No unsynchronized exam progress was found on this device.';return;}
  const response=await fetch(@json(route('student.offline-sync',$attempt)),{
   method:'POST',
   headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('input[name=_token]').value},
   body:JSON.stringify({
    answers:state.answers,
    complete:true,
    objective_completed_at:state.objectiveCompletedAt||{{$attempt->theory_started_at?->getTimestamp() ?? 0}}*1000,
    theory_finished_at:state.theoryFinishedAt
   })
  });
  if(!response.ok)throw new Error('The saved answers could not be synchronized ('+response.status+').');
  localStorage.removeItem(stateKey);
  localStorage.removeItem(answersKey);
  if('caches' in window)await caches.delete('emc-exam-v1');
  syncStatus.textContent='All exam progress is synchronized with the school server.';
 }catch(error){
  syncStatus.textContent=navigator.onLine?'Saved progress could not be synchronized. Please stay signed in and try again.':'Offline. Saved progress will synchronize when connection returns.';
 }
}
window.addEventListener('online',syncPendingExam);
if(navigator.onLine)syncPendingExam();
</script>
@endsection
