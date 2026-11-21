@extends('layouts.app')
@section('content')
<h3 class="emc-page-title"><x-icon name="receipt" />School fees (bills page of the report card)</h3>
<p class="text-muted">Enter the amount of each fee for a class and term. Leave a box empty if that item is not charged. Each student's <b>outstanding fees</b> are entered on the "Attendance and comments" page.</p>
<form method="get" action="{{ route('admin.fees') }}" class="card card-body mb-3">
  <div class="row g-2">
    <div class="col-md-5"><select class="form-select" name="class_id" required><option value="">Choose class</option>@foreach($classes as $c)<option value="{{ $c->id }}" @selected($class && $class->id==$c->id)>{{ $c->label() }}</option>@endforeach</select></div>
    <div class="col-md-5"><select class="form-select" name="term_id">@foreach($terms as $t)<option value="{{ $t->id }}" @selected($term && $term->id==$t->id)>{{ $t->label() }}</option>@endforeach</select></div>
    <div class="col-md-2"><button class="btn btn-primary w-100 emc-icon-button"><x-icon name="search" />Show</button></div>
  </div>
</form>
@if($class && $term)
<form method="post" action="{{ route('admin.fees.save') }}" class="card card-body" style="max-width:520px">@csrf
  <input type="hidden" name="school_class_id" value="{{ $class->id }}"><input type="hidden" name="term_id" value="{{ $term->id }}">
  <h5>{{ $class->label() }} &mdash; {{ $term->label() }}</h5>
  @foreach($items as $i=>$item)
    <div class="row g-2 mb-2 align-items-center"><div class="col-7">{{ $item }}</div>
      <div class="col-5"><input class="form-control" type="number" step="0.01" min="0" name="amount[{{ $i }}]" value="{{ old('amount.'.$i, $amounts[$item] ?? '') }}" placeholder="&#8358;"></div></div>
  @endforeach
  <button class="btn btn-primary mt-2 emc-icon-button"><x-icon name="check-circle" />Save fees</button>
</form>
@endif
@endsection
