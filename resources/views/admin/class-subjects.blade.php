@extends('layouts.app')
@section('content')
<h3 class="emc-page-title"><x-icon name="book-open" />Subjects offered by each class</h3>
<p class="text-muted">Tick the subjects each class studies. These become the rows of its report cards. (Assigning a subject to a teacher also ticks it here.)</p>
@foreach($classes as $c)
<form method="post" action="{{ route('admin.classsubjects.save',$c) }}" class="card card-body mb-3">@csrf
  <h5>{{ $c->label() }} <small class="text-muted">({{ \App\Support\School::settings($c)['level_label'] }})</small></h5>
  <div class="row">
    @foreach($subjects as $s)
    <div class="col-6 col-md-3"><label><input type="checkbox" name="subject_ids[]" value="{{ $s->id }}" @checked($c->subjects->contains('id',$s->id))> {{ $s->name }}</label></div>
    @endforeach
  </div>
  <div class="mt-2"><button class="btn btn-primary btn-sm emc-icon-button"><x-icon name="check-circle" />Save {{ $c->label() }}</button></div>
</form>
<form method="post" action="{{ route('admin.classsubjects.defaults',$c) }}" class="mb-4" style="margin-top:-8px" onsubmit="return confirm('Replace the ticked subjects of {{ $c->label() }} with the standard list for its level?')">@csrf
  <button class="btn btn-outline-emc btn-sm emc-icon-button"><x-icon name="book-open" />Use the standard subjects for {{ $c->label() }}</button>
</form>
@endforeach
@if($subjects->isEmpty())<div class="alert alert-warning">Add subjects first on the Subjects page.</div>@endif
@endsection
