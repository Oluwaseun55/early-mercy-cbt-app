@extends('layouts.app')
@section('content')
<h3 class="emc-page-title">Enter student marks</h3>
@if(!$term)
  <div class="alert alert-warning">No current term is set. Add and select the current term before entering marks.</div>
@else
  <p>Select a class and subject. Blank cells mean a mark has not been entered; enter 0 when a student received zero.</p>
  @forelse($classes as $class)
    <section class="card card-body mb-3">
      <h4>{{ $class->label() }}</h4>
      @if($class->subjects->isEmpty())
        <p class="mb-0 text-muted">No subjects are assigned to this class yet.</p>
      @else
        <div class="d-flex flex-wrap gap-2">
          @foreach($class->subjects as $subject)
            <a class="btn btn-outline-emc" href="{{ route('admin.sheet', [$class, $subject]) }}">{{ $subject->name }}</a>
          @endforeach
        </div>
      @endif
    </section>
  @empty
    <div class="alert alert-info">No classes have been created yet.</div>
  @endforelse
@endif
@endsection
