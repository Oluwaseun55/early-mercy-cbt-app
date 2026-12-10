@extends('layouts.app') @section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
  <div class="d-flex align-items-center gap-2">
    <a class="btn btn-outline-secondary emc-icon-button" href="{{ route('admin.dashboard') }}" title="Back to admin dashboard"><x-icon name="arrow-left" />Back</a>
    <h3 class="mb-0">Examinations</h3>
  </div>
</div>
<form method="post" action="{{route('admin.exams.store')}}" class="card card-body mb-4">@csrf<div class="row g-2"><div class="col-md-3"><input class="form-control" name="title" placeholder="Exam title" required></div><div class="col-md-3"><select class="form-select" id="exam-class" name="school_class_id" required><option value="">Class</option>@foreach($classes as $c)<option value="{{$c->id}}">{{$c->name}} {{$c->arm}}</option>@endforeach</select></div><div class="col-md-3"><select class="form-select" id="exam-subject" name="subject_id" required><option value="">Subject</option>@foreach($subjects as $s)<option value="{{$s->id}}">{{$s->name}}</option>@endforeach</select><div class="form-check mt-1"><input class="form-check-input" type="checkbox" id="exam-show-all-subjects"><label class="form-check-label small" for="exam-show-all-subjects">Show all subjects</label></div><small id="exam-subject-hint" class="text-muted d-block"></small></div><div class="col-md-3"><input class="form-control" type="number" name="objective_count" placeholder="No. objective questions" min="1" required></div><div class="col-md-3"><input class="form-control" type="number" name="objective_minutes" placeholder="Objective minutes" min="1" required></div><div class="col-md-3"><input class="form-control" type="number" name="theory_minutes" placeholder="Theory display minutes" min="1" required></div><div class="col-md-2"><input class="form-control" type="number" step="0.5" name="objective_total" placeholder="Obj total" required></div><div class="col-md-2"><input class="form-control" type="number" step="0.5" name="theory_total" placeholder="Theory total" required></div><div class="col-md-2"><label><input type="checkbox" name="is_published" value="1"> Publish</label></div></div><button class="btn btn-primary mt-3">Create exam</button></form><form method="get" action="{{route('admin.exams')}}" class="d-flex flex-wrap gap-2 align-items-center mb-3">
  <strong>Show:</strong>
  <select class="form-select w-auto" name="class_id" onchange="this.form.submit()"><option value="">All classes</option>@foreach($classes as $c)<option value="{{$c->id}}" @selected((string)$filterClass===(string)$c->id)>{{$c->name}} {{$c->arm}}</option>@endforeach</select>
  <select class="form-select w-auto" name="subject_id" onchange="this.form.submit()"><option value="">All subjects</option>@foreach($subjects as $s)<option value="{{$s->id}}" @selected((string)$filterSubject===(string)$s->id)>{{$s->name}}</option>@endforeach</select>
  <noscript><button class="btn btn-sm btn-outline-secondary">Filter</button></noscript>
  @if($filterClass||$filterSubject)<a class="btn btn-sm btn-outline-secondary" href="{{route('admin.exams')}}">Clear</a>@endif
  <span class="text-muted small">{{$items->count()}} exam(s)</span>
</form>
<div class="table-responsive"><table class="table align-middle">
<tr><th>Exam</th><th>Class</th><th>Subject</th><th>Status</th><th>Manage</th></tr>
@foreach($items as $i)
<tr>
 <td>{{$i->title}}</td><td>{{$i->schoolClass->name}} {{$i->schoolClass->arm}}</td><td>{{$i->subject->name}}</td>
 <td>@if($i->is_published)<span class="badge bg-success">LIVE</span>@else<span class="badge bg-secondary">Hidden</span>@endif</td>
 <td class="text-nowrap">
  <a href="{{route('admin.questions',$i)}}">Questions</a> |
  <a href="{{route('admin.import.questions',$i)}}">Upload objective</a> |
  <a href="{{route('admin.import.theory',$i)}}">Upload theory</a> |
  <a href="{{route('admin.marks',$i)}}">Theory marks</a> |
  <a href="{{route('admin.exams.edit',$i)}}">Edit</a>
  <form class="d-inline" method="post" action="{{route('admin.exams.publish',$i)}}">@csrf
    <button class="btn btn-sm {{ $i->is_published ? 'btn-outline-secondary' : 'btn-primary' }}">{{ $i->is_published ? 'Unpublish' : 'Publish' }}</button></form>
  @if($i->attempts_count)
    <button class="btn btn-sm btn-outline-danger" disabled title="Student attempts and results must be preserved">Delete locked</button>
    <small class="text-muted">Unpublish to hide; questions can still be managed.</small>
  @else
    <form class="d-inline" method="post" action="{{route('admin.exams.delete',$i)}}" onsubmit="return confirm('Delete this exam and all its questions?')">@csrf @method('DELETE')
      <button class="btn btn-sm btn-outline-danger">Delete</button></form>
  @endif
 </td>
</tr>
@endforeach
@if($items->isEmpty())<tr><td colspan="5" class="text-muted">No examinations found for this selection.</td></tr>@endif
</table></div>@endsection
@section('scripts')
@include('admin.partials.class-subject-select')
@endsection
