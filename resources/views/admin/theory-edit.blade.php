@extends('layouts.app')
@section('content')
<h3>Edit theory question</h3>
<form method="post" action="{{route('admin.theory.update',$q)}}" class="card card-body">@csrf @method('PUT')
 <textarea class="form-control mb-2" name="question" required>{{old('question',$q->question)}}</textarea>
 <label class="form-label">Marks</label><input class="form-control mb-3" style="max-width:160px" type="number" step="0.5" name="mark" value="{{old('mark',(float)$q->mark)}}" required>
 <div><button class="btn btn-primary">Save</button> <a class="btn btn-outline-secondary" href="{{route('admin.questions',$q->exam_id)}}">Cancel</a></div>
</form>
@endsection
