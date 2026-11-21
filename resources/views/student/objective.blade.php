@extends('layouts.app')
@section('content')
<div id="objectiveSection">
  <div class="d-flex justify-content-between">
    <h3 class="emc-page-title"><x-icon name="clipboard-list" />Objective Examination</h3>
    <h4 class="text-danger">Time left: <span id="objectiveTimer">--:--</span></h4>
  </div>
  <p>{{$attempt->exam->title}} - {{$attempt->exam->subject->name}} <span id="saveStatus" class="badge bg-secondary">Saving answers on this device</span></p>
  <form id="examForm" method="post" action="{{route('student.objective.submit',$attempt)}}">@csrf
  @foreach($questions as $q)
  <div class="card card-body mb-3"><strong>{{ $loop->iteration }}. {{$q->question}}</strong>
  @foreach(($attempt->option_orders[$q->id] ?? ['A','B','C','D']) as $pos=>$orig)
  <label class="d-block mt-2"><input type="radio" name="answers[{{$q->id}}]" value="{{$orig}}" @checked(($saved[$q->id] ?? null)===$orig)> {{ ['A','B','C','D'][$pos] }}. {{$q->{'option_'.strtolower($orig)} }}</label>
  @endforeach
  </div>@endforeach
  <button class="btn btn-success emc-icon-button" type="submit"><x-icon name="check-circle" />Submit objective section</button></form>
</div>

<section id="theorySection" hidden>
  <div class="d-flex justify-content-between">
    <h3 class="emc-page-title"><x-icon name="file-text" />Theory Questions</h3>
    <h4 class="text-danger">Copying time: <span id="theoryTimer">--:--</span></h4>
  </div>
  <div class="alert alert-info">Write these questions and your answers in your physical examination booklet. Do not enter answers on this computer. The questions are the same for all students taking this examination.</div>
  <div class="card card-body">
    <h4>{{$attempt->exam->title}} — {{$attempt->exam->subject->name}}</h4>
    <ol>@foreach($theoryQuestions as $q)<li class="mb-4">{{$q->question}} @if($q->mark>0)<strong>({{$q->mark}} marks)</strong>@endif</li>@endforeach</ol>
  </div>
  <p id="offlineStatus" class="alert alert-warning mt-3" role="status" hidden></p>
  <form id="offlineFinishForm" method="post" action="{{route('student.finish',$attempt)}}">@csrf
    <button class="btn btn-primary mt-3" disabled id="finishBtn">Finish examination when time expires</button>
  </form>
</section>
<p id="offlineSupportWarning" class="alert alert-warning mt-3" role="status" hidden></p>

<script>
const attemptId={{$attempt->id}};
const form=document.getElementById('examForm');
const saveBadge=document.getElementById('saveStatus');
const localKey='emc_answers_'+attemptId;
const stateKey='emc_exam_'+attemptId;
const token=document.querySelector('input[name=_token]').value;
const syncUrl=@json(route('student.offline-sync',$attempt));
const theoryUrl=@json(route('student.theory',$attempt));
const objectiveSection=document.getElementById('objectiveSection');
const theorySection=document.getElementById('theorySection');
const offlineStatus=document.getElementById('offlineStatus');
const finishBtn=document.getElementById('finishBtn');
let state={answers:{},stage:'objective',objectiveDeadline:Date.now()+{{$remaining}}*1000,objectiveCompletedAt:null,theoryDeadline:null,theoryFinishedAt:null};
let syncInProgress=false;
let finishing=false;
try{
 const previous=JSON.parse(localStorage.getItem(stateKey)||'null');
 if(previous&&previous.answers&&typeof previous.answers==='object')state={...state,...previous};
 const savedAnswers=JSON.parse(localStorage.getItem(localKey)||'{}');
 state.answers={...savedAnswers,...state.answers};
}catch(error){saveBadge.textContent='Device storage unavailable';}

function persist(){
 try{
  localStorage.setItem(localKey,JSON.stringify(state.answers));
  localStorage.setItem(stateKey,JSON.stringify(state));
 }catch(error){
  offlineStatus.hidden=false;
  offlineStatus.textContent='This browser cannot save the exam on this device. Keep the connection available and contact the exam supervisor.';
 }
}
function collect(){
 const answers={};
 form.querySelectorAll('input[type=radio]:checked').forEach(input=>{answers[input.name.match(/\d+/)[0]]=input.value;});
 return answers;
}
function mergeAnswers(){
 Object.entries(state.answers).forEach(([questionId,answer])=>{
  const input=form.querySelector('input[name="answers['+questionId+']"][value="'+answer+'"]');
  if(input&&!form.querySelector('input[name="answers['+questionId+']"]:checked'))input.checked=true;
 });
}
function renderStage(){
 const isTheory=state.stage!=='objective';
 objectiveSection.hidden=isTheory;
 theorySection.hidden=!isTheory;
 if(isTheory)startTheoryTimer();
}
function showConnectionStatus(){
 if(!offlineStatus)return;
 offlineStatus.hidden=false;
 offlineStatus.textContent=navigator.onLine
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
    complete:state.stage!=='objective',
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
  if(offlineStatus){offlineStatus.hidden=true;}
  if(state.stage==='finished'&&!finishing){
   finishing=true;
   document.getElementById('offlineFinishForm').submit();
  }else if(state.stage==='theory'&&location.pathname.endsWith('/attempt/'+attemptId)){
   location.assign(theoryUrl);
  }
  return true;
 }catch(error){
  offlineStatus.hidden=false;
  offlineStatus.textContent=error.message;
  return false;
 }finally{
  syncInProgress=false;
 }
}
function updateConnectivity(){
 if(!navigator.onLine)showConnectionStatus();
 else syncState();
}
function startTheoryTimer(){
 if(!state.theoryDeadline){
  state.theoryDeadline=(state.objectiveCompletedAt||Date.now())+{{$attempt->exam->theory_minutes}}*60*1000;
  persist();
 }
 const timer=document.getElementById('theoryTimer');
 function tick(){
  const seconds=Math.max(0,Math.round((state.theoryDeadline-Date.now())/1000));
  timer.textContent=String(Math.floor(seconds/60)).padStart(2,'0')+':'+String(seconds%60).padStart(2,'0');
  if(seconds<=0){completeTheory(state.theoryDeadline);return;}
  setTimeout(tick,500);
 }
 tick();
}
async function completeObjective(completedAt=Date.now()){
 state.answers=collect();
 state.stage='theory';
 state.objectiveCompletedAt=completedAt;
 state.theoryDeadline=state.objectiveCompletedAt+{{$attempt->exam->theory_minutes}}*60*1000;
 persist();
 renderStage();
 if(navigator.onLine)await syncState();
 else showConnectionStatus();
}
async function completeTheory(finishedAt=state.theoryDeadline){
 if(state.stage==='finished')return;
 state.stage='finished';
 state.theoryFinishedAt=finishedAt;
 persist();
 finishBtn.disabled=false;
 finishBtn.textContent='Finish examination';
 if(navigator.onLine){
  await syncState();
 }else showConnectionStatus();
}
form.addEventListener('change',()=>{
 state.answers=collect();
 persist();
 saveBadge.className='badge bg-secondary';
 saveBadge.textContent='Saved on this device';
 if(navigator.onLine){
  fetch("{{route('student.autosave',$attempt)}}",{
   method:'POST',
   headers:{'Content-Type':'application/json','X-CSRF-TOKEN':token},
   body:JSON.stringify({answers:state.answers})
  }).then(response=>{
   if(!response.ok)throw new Error('Autosave failed.');
   saveBadge.className='badge bg-success';
   saveBadge.textContent='Saved and synced';
  }).catch(()=>{saveBadge.className='badge bg-warning text-dark';saveBadge.textContent='Saved on this device - sync pending';});
 }
});
form.addEventListener('submit',event=>{
 event.preventDefault();
 if(confirm('Submit objective answers and proceed to theory questions?'))completeObjective();
});
document.getElementById('offlineFinishForm').addEventListener('submit',event=>{
 if(state.stage==='finished'){
  event.preventDefault();
  if(navigator.onLine)syncState();
  else showConnectionStatus();
 }else{
  event.preventDefault();
  if(confirm('Finish this examination?'))completeTheory();
 }
});
window.addEventListener('online',updateConnectivity);
window.addEventListener('offline',updateConnectivity);
setInterval(()=>{
 if(state.stage!=='objective'&&(!navigator.onLine||!offlineStatus.hidden))syncState();
},15000);
mergeAnswers();
persist();
renderStage();
if(state.stage==='objective'){
 const timer=document.getElementById('objectiveTimer');
 function tick(){
  const seconds=Math.max(0,Math.round((state.objectiveDeadline-Date.now())/1000));
  timer.textContent=String(Math.floor(seconds/60)).padStart(2,'0')+':'+String(seconds%60).padStart(2,'0');
  if(seconds<=0){completeObjective(state.objectiveDeadline);return;}
  setTimeout(tick,500);
 }
 tick();
}
if(state.stage==='finished'){
 finishBtn.disabled=false;
 finishBtn.textContent='Finish examination';
 if(navigator.onLine)syncState();
}
if(!navigator.onLine)showConnectionStatus();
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
