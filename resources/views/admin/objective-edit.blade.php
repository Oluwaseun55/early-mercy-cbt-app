@extends('layouts.app')
@section('content')
<h3>Edit objective question</h3>
@if($locked)<div class="alert alert-warning">Students have already taken this exam. You can fix typos, but the correct answer and mark are locked.</div>@endif
<form method="post" action="{{route('admin.objective.update',$q)}}" class="card card-body">@csrf @method('PUT')
 <textarea class="form-control mb-2" name="question" required>{{old('question',$q->question)}}</textarea>
 <div class="row g-2">@foreach(['a','b','c','d'] as $x)<div class="col-md-6"><input class="form-control" name="option_{{$x}}" value="{{old('option_'.$x,$q->{'option_'.$x})}}" required></div>@endforeach</div>
 <div class="row g-2 mt-2">
  <div class="col"><label class="form-label">Correct</label><select class="form-select" name="correct_option" {{ $locked ? 'disabled' : '' }}>@foreach(['A','B','C','D'] as $l)<option @selected($l==$q->correct_option)>{{$l}}</option>@endforeach</select></div>
  <div class="col"><label class="form-label">Mark</label><input class="form-control" type="number" step="0.5" name="mark" value="{{old('mark',(float)$q->mark)}}" {{ $locked ? 'readonly' : '' }} required></div>
 </div>
 <div class="mt-3"><button class="btn btn-primary">Save</button> <a class="btn btn-outline-secondary" href="{{route('admin.questions',$q->exam_id)}}">Cancel</a></div>
</form>
@endsection
