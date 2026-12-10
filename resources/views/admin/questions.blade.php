@extends('layouts.app')
@section('content')
@php
  // ---- Summary numbers used for the "is this exam ready?" checks ----
  $need   = $exam->objective_count;                       // questions each student will get
  $have   = $objective->count();                          // questions in the bank
  $marks  = $objective->pluck('mark')->map(fn($m)=>(float)$m)->unique(); // distinct mark values
  $locked = $exam->attempts()->exists();                  // students already started?
  $theorySum = (float)$theory->sum('mark');
@endphp
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
  <div class="d-flex align-items-center gap-2">
    <a class="btn btn-outline-secondary emc-icon-button" href="{{ route('admin.exams') }}" title="Back to examinations">
      <x-icon name="arrow-left" />Back
    </a>
    <h3 class="mb-0">Question bank: {{$exam->title}}</h3>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <a class="btn btn-outline-emc emc-icon-button" href="{{route('admin.import.questions',$exam)}}"><x-icon name="clipboard-list" />Upload objective</a>
    <a class="btn btn-outline-emc emc-icon-button" href="{{route('admin.import.theory',$exam)}}"><x-icon name="file-text" />Upload theory</a>
    <a class="btn btn-primary emc-icon-button" href="{{ route('admin.import.questions', $exam) }}" title="Continue to objective question upload">
      Next<x-icon name="arrow-right" />
    </a>
  </div>
</div>

{{-- READINESS CHECKS --}}
<div class="card card-body mb-3">
  <h5>Readiness check</h5>
  <ul class="mb-0">
    <li>Objective bank: <b>{{$have}}</b> questions, each student gets <b>{{$need}}</b>
      @if($have >= $need)<span class="badge bg-success">OK</span>@else<span class="badge bg-danger">Add {{$need-$have}} more</span>@endif</li>
    <li>Objective marks:
      @if($marks->count() <= 1)
        @php $each = $marks->first() ?? 0; $expected = $each * $need; @endphp
        {{$need}} x {{$each}} = <b>{{$expected}}</b> vs exam total <b>{{(float)$exam->objective_total}}</b>
        @if(abs($expected-(float)$exam->objective_total) < 0.001)<span class="badge bg-success">OK</span>@else<span class="badge bg-warning text-dark">Does not match - fix the marks or edit the exam total</span>@endif
      @else
        <span class="badge bg-warning text-dark">Questions have different marks, so each student's possible total can differ. Use equal marks.</span>
      @endif</li>
    <li>Theory marks: questions add up to <b>{{$theorySum}}</b> vs exam theory total <b>{{(float)$exam->theory_total}}</b>
      @if(abs($theorySum-(float)$exam->theory_total) < 0.001)<span class="badge bg-success">OK</span>@else<span class="badge bg-warning text-dark">Does not match</span>@endif</li>
  </ul>
  @if($locked)<div class="text-muted mt-2">Edits to questions already used by students create a new version for future attempts. Removing a question hides it from future attempts while keeping existing attempts and results intact.</div>@endif
</div>

{{-- ADD OBJECTIVE --}}
<div class="card card-body mb-4"><h5>Add objective question</h5>
<form method="post" action="{{route('admin.objective.store',$exam)}}">@csrf
  <textarea class="form-control mb-2" name="question" placeholder="Question" required></textarea>
  <div class="row g-2">@foreach(['a','b','c','d'] as $x)<div class="col-md-6"><input class="form-control" name="option_{{$x}}" placeholder="Option {{strtoupper($x)}}" required></div>@endforeach</div>
  <div class="row g-2 mt-2">
    <div class="col"><select class="form-select" name="correct_option"><option>A</option><option>B</option><option>C</option><option>D</option></select></div>
    <div class="col"><input class="form-control" name="mark" type="number" step="0.5" value="1" required></div>
    <div class="col"><button class="btn btn-primary">Save objective</button></div>
  </div>
</form></div>

{{-- ADD THEORY --}}
<div class="card card-body mb-3"><h5>Add fixed theory question</h5>
<form method="post" action="{{route('admin.theory.store',$exam)}}">@csrf
  <textarea class="form-control mb-2" name="question" placeholder="Theory question" required></textarea>
  <div class="row"><div class="col"><input class="form-control" type="number" step="0.5" name="mark" value="0" required></div><div class="col"><button class="btn btn-primary">Save theory</button></div></div>
</form></div>

{{-- LISTS WITH EDIT / DELETE --}}
<h5>Objective questions ({{$have}})</h5>
<ol>@foreach($objective as $q)
  <li class="mb-2">{{$q->question}} <small class="text-muted">[Correct: {{$q->correct_option}} | {{(float)$q->mark}} mark]</small>
    <a class="btn btn-sm btn-outline-secondary" href="{{route('admin.objective.edit',$q)}}">Edit</a>
    <form class="d-inline" method="post" action="{{route('admin.objective.delete',$q)}}" onsubmit="return confirm('Remove this question from future attempts? Existing student attempts will be preserved.')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Remove</button></form>
  </li>@endforeach</ol>

@if($archivedObjective->isNotEmpty())
<h5>Removed objective questions ({{$archivedObjective->count()}})</h5>
<ul>@foreach($archivedObjective as $q)
  <li class="mb-2">{{$q->question}} <small class="text-muted">[Archived; retained for past attempts]</small>
    <form class="d-inline" method="post" action="{{route('admin.objective.restore',$q)}}" onsubmit="return confirm('Restore this question for future attempts?')">@csrf<button class="btn btn-sm btn-outline-primary">Restore</button></form>
  </li>@endforeach</ul>
@endif

<h5>Theory questions ({{$theory->count()}})</h5>
<ol>@foreach($theory as $q)
  <li class="mb-2">{{$q->question}} <small class="text-muted">[{{(float)$q->mark}} marks]</small>
    <a class="btn btn-sm btn-outline-secondary" href="{{route('admin.theory.edit',$q)}}">Edit</a>
    <form class="d-inline" method="post" action="{{route('admin.theory.delete',$q)}}" onsubmit="return confirm('Delete this theory question?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form>
  </li>@endforeach</ol>
<a href="{{route('admin.exams')}}">Back to exams</a>
@endsection
