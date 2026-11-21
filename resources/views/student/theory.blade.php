@extends('layouts.app')
@section('content')
<div class="d-flex justify-content-between">
  <h3 class="emc-page-title"><x-icon name="file-text" />Theory Questions</h3>
  <h4 class="text-danger">Copying time: <span id="timer">--:--</span></h4>
</div>
<div class="alert alert-info">Write these questions and your answers in your physical examination booklet. Do not enter answers on this computer. The questions are the same for all students taking this examination.</div>
<div class="card card-body">
  <h4>{{$attempt->exam->title}} — {{$attempt->exam->subject->name}}</h4>
  <ol>@foreach($questions as $q)<li class="mb-4">{{$q->question}} @if($q->mark>0)<strong>({{$q->mark}} marks)</strong>@endif</li>@endforeach</ol>
</div>
<p id="offlineStatus" class="alert alert-warning mt-3" role="status" hidden></p>
<p id="offlineSupportWarning" class="alert alert-warning mt-3" role="status" hidden></p>
<form id="finishForm" method="post" action="{{route('student.finish',$attempt)}}">@csrf
  <button class="btn btn-primary mt-3" disabled id="finishBtn">Finish examination when time expires</button>
</form>
<script>
const attemptId={{$attempt->id}};
const stateKey='emc_exam_'+attemptId;
const localKey='emc_answers_'+attemptId;
const token=document.querySelector('input[name=_token]').value;
const syncUrl=@json(route('student.offline-sync',$attempt));
const finishForm=document.getElementById('finishForm');
const finishBtn=document.getElementById('finishBtn');
const statusMessage=document.getElementById('offlineStatus');
let state={
 answers:@json($attempt->objective_answers??[]),
 stage:'theory',
 objectiveCompletedAt:{{$attempt->theory_started_at->getTimestamp()}}*1000,
 theoryDeadline:Date.now()+{{$remaining}}*1000,
 theoryFinishedAt:null
};
let syncInProgress=false;
let finishing=false;
try{
 const previous=JSON.parse(localStorage.getItem(stateKey)||'null');
 if(previous&&previous.answers&&typeof previous.answers==='object')state={...state,...previous};
 const savedAnswers=JSON.parse(localStorage.getItem(localKey)||'{}');
 state.answers={...savedAnswers,...state.answers};
}catch(error){statusMessage.hidden=false;statusMessage.textContent='This browser cannot read saved exam progress. Keep the connection available and contact the exam supervisor.';}
if(!state.objectiveCompletedAt)state.objectiveCompletedAt={{$attempt->theory_started_at->getTimestamp()}}*1000;
if(state.stage==='objective')state.stage='theory';
if(!state.theoryDeadline)state.theoryDeadline=Date.now()+{{$remaining}}*1000;
function persist(){
 try{
  localStorage.setItem(localKey,JSON.stringify(state.answers));
  localStorage.setItem(stateKey,JSON.stringify(state));
 }catch(error){
  statusMessage.hidden=false;
  statusMessage.textContent='This browser cannot save the exam on this device. Keep the connection available and contact the exam supervisor.';
 }
}
function showConnectionStatus(){
 statusMessage.hidden=false;
 statusMessage.textContent=navigator.onLine
  ?'The server could not be reached. Your progress remains saved on this device and will retry when connection returns.'
  :'You are offline. Your progress is saved on this device and will sync when connection returns.';
}
async function syncState(){
 if(!navigator.onLine||syncInProgress)return false;
 syncInProgress=true;
 try{
  const response=await fetch(syncUrl,{
   method:'POST',
   headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':token},
   body:JSON.stringify({
    answers:state.answers,
    complete:true,
    objective_completed_at:state.objectiveCompletedAt,
    theory_finished_at:state.theoryFinishedAt
   })
  });
  if(!response.ok){
   if(response.status===419||response.status===403)throw new Error('Your login session may have expired. Keep this page open and sign in again on this device before syncing.');
   if(response.status===409||response.status===422)throw new Error('The server could not accept the saved exam timing. Keep this page open and contact the exam supervisor.');
   throw new Error('The server could not synchronize exam progress. Your saved answers remain on this device.');
  }
  const result=await response.json();
  if(!result.ok)throw new Error('The server did not confirm exam progress.');
  statusMessage.hidden=true;
  return true;
 }catch(error){
  statusMessage.hidden=false;
  statusMessage.textContent=error.message;
  return false;
 }finally{
  syncInProgress=false;
 }
}
function submitFinishedExam(){
 if(finishing)return;
 finishing=true;
 finishForm.submit();
}
async function finishExam(finishedAt=state.theoryDeadline){
 if(state.stage==='finished')return;
 state.stage='finished';
 state.theoryFinishedAt=finishedAt;
 persist();
 finishBtn.disabled=false;
 finishBtn.textContent='Finish examination';
 if(navigator.onLine&&await syncState())submitFinishedExam();
 else showConnectionStatus();
}
finishForm.addEventListener('submit',event=>{
 event.preventDefault();
 if(state.stage!=='finished'){
  if(confirm('Finish this examination?'))finishExam();
  return;
 }
 if(!navigator.onLine){showConnectionStatus();return;}
 syncState().then(synced=>{if(synced)submitFinishedExam();});
});
window.addEventListener('online',()=>{
 syncState().then(synced=>{if(synced&&state.stage==='finished')submitFinishedExam();});
});
window.addEventListener('offline',showConnectionStatus);
setInterval(()=>{
 if(!navigator.onLine||!statusMessage.hidden)syncState();
},15000);
persist();
if(state.stage==='finished'){
 finishBtn.disabled=false;
 finishBtn.textContent='Finish examination';
}
function tick(){
 const seconds=Math.max(0,Math.round((state.theoryDeadline-Date.now())/1000));
 document.getElementById('timer').textContent=String(Math.floor(seconds/60)).padStart(2,'0')+':'+String(seconds%60).padStart(2,'0');
 if(seconds<=0){finishExam(state.theoryDeadline);return;}
 setTimeout(tick,500);
}
tick();
document.addEventListener('visibilitychange',tick);
if(navigator.onLine)syncState().then(synced=>{if(synced&&state.stage==='finished')submitFinishedExam();});
else showConnectionStatus();
if(!('serviceWorker' in navigator)||!window.isSecureContext){
 const warning=document.getElementById('offlineSupportWarning');
 warning.hidden=false;
 warning.textContent='Offline reload requires a secure HTTPS connection (or localhost). Keep this exam page open to continue offline.';
}else{
 navigator.serviceWorker.ready.then(()=>caches.open('emc-exam-v1')).then(cache=>cache.put(location.href,new Response(document.documentElement.outerHTML,{headers:{'Content-Type':'text/html;charset=UTF-8'}}))).catch(()=>{
  const warning=document.getElementById('offlineSupportWarning');
  warning.hidden=false;
  warning.textContent='This browser could not prepare the exam for offline reload. Keep this exam page open and contact the exam supervisor.';
 });
}
</script>
@endsection
