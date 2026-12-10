@extends('layouts.app')
@section('content')
<h3>Edit exam</h3>
@if($locked)<div class="alert alert-warning">Students have already started this exam, so class, subject and number of objective questions are locked.</div>@endif
<form method="post" action="{{route('admin.exams.update',$exam)}}" class="card card-body">@csrf @method('PUT')
 <div class="row g-3">
  <div class="col-md-6"><label class="form-label">Title</label><input class="form-control" name="title" value="{{old('title',$exam->title)}}" required></div>
  <div class="col-md-3"><label class="form-label">Class</label>
    <select class="form-select" id="exam-class" name="school_class_id" {{ $locked ? 'disabled' : '' }}>@foreach($classes as $c)<option value="{{$c->id}}" @selected($c->id==$exam->school_class_id)>{{$c->name}} {{$c->arm}}</option>@endforeach</select></div>
  <div class="col-md-3"><label class="form-label">Subject</label>
    <select class="form-select" id="exam-subject" name="subject_id" {{ $locked ? 'disabled' : '' }}>@foreach($subjects as $s)<option value="{{$s->id}}" @selected($s->id==$exam->subject_id)>{{$s->name}}</option>@endforeach</select>
    @unless($locked)<div class="form-check mt-1"><input class="form-check-input" type="checkbox" id="exam-show-all-subjects"><label class="form-check-label small" for="exam-show-all-subjects">Show all subjects</label></div><small id="exam-subject-hint" class="text-muted d-block"></small>@endunless</div>
  <div class="col-md-3"><label class="form-label">No. of objective questions</label><input class="form-control" type="number" min="1" name="objective_count" value="{{old('objective_count',$exam->objective_count)}}" {{ $locked ? 'readonly' : '' }} required></div>
  <div class="col-md-3"><label class="form-label">Objective minutes</label><input class="form-control" type="number" min="1" name="objective_minutes" value="{{old('objective_minutes',$exam->objective_minutes)}}" required></div>
  <div class="col-md-3"><label class="form-label">Theory display minutes</label><input class="form-control" type="number" min="1" name="theory_minutes" value="{{old('theory_minutes',$exam->theory_minutes)}}" required></div>
  <div class="col-md-3"><label class="form-label">Objective total</label><input class="form-control" type="number" step="0.5" name="objective_total" value="{{old('objective_total',(float)$exam->objective_total)}}" required></div>
  <div class="col-md-3"><label class="form-label">Theory total</label><input class="form-control" type="number" step="0.5" name="theory_total" value="{{old('theory_total',(float)$exam->theory_total)}}" required></div>
 </div>
 <div class="mt-3"><button class="btn btn-primary">Save changes</button> <a class="btn btn-outline-secondary" href="{{route('admin.exams')}}">Cancel</a></div>
</form>
@endsection
@section('scripts')
@unless($locked)@include('admin.partials.class-subject-select')@endunless
@endsection
