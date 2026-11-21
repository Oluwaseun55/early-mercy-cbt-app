@extends('layouts.app')
@section('content')
<h3 class="emc-page-title"><x-icon name="users" />{{ $teacher->name }} <small class="text-muted">({{ $teacher->username }})</small></h3>

{{-- 1. Class teacher role --}}
<div class="card card-body mb-3">
  <h5 class="emc-section-title"><x-icon name="school" />Class teacher of</h5>
  <p class="text-muted mb-2">A class teacher can record marks for EVERY subject of that class and print its report cards.</p>
  @forelse($headOf as $c)
    <form class="d-inline" method="post" action="{{ route('admin.teachers.removeclass',[$teacher,$c]) }}">@csrf @method('DELETE')
      <span class="badge bg-success fs-6">{{ $c->label() }}</span> <button class="btn btn-sm btn-outline-danger emc-icon-button"><x-icon name="alert" />remove</button></form>
  @empty <div class="text-muted">Not a class teacher yet.</div> @endforelse
  <form method="post" action="{{ route('admin.teachers.setclass',$teacher) }}" class="d-flex gap-2 mt-3">@csrf
    <select class="form-select" style="max-width:260px" name="school_class_id" required><option value="">Choose class</option>
      @foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->label() }}</option>@endforeach</select>
    <button class="btn btn-primary emc-icon-button"><x-icon name="check-circle" />Make class teacher</button>
  </form>
</div>

{{-- 2. Individual subjects --}}
<div class="card card-body mb-3">
  <h5 class="emc-section-title"><x-icon name="book-open" />Subjects this teacher records marks for</h5>
  <ul>@forelse($assignments as $a)
    <li>{{ $a->schoolClass->label() }} - {{ $a->subject->name }}
      <form class="d-inline" method="post" action="{{ route('admin.assignments.delete',$a) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger emc-icon-button"><x-icon name="alert" />remove</button></form></li>
  @empty <li class="text-muted">None yet.</li> @endforelse</ul>
  <form method="post" action="{{ route('admin.teachers.assign',$teacher) }}" class="row g-2">@csrf
    <div class="col-md-4"><select class="form-select" name="school_class_id" required><option value="">Class</option>@foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->label() }}</option>@endforeach</select></div>
    <div class="col-md-4"><select class="form-select" name="subject_id" required><option value="">Subject</option>@foreach($subjects as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
    <div class="col-md-4"><button class="btn btn-primary emc-icon-button"><x-icon name="check-circle" />Assign</button></div>
  </form>
</div>

<form class="d-inline" method="post" action="{{ route('admin.teachers.reset',$teacher) }}">@csrf<button class="btn btn-outline-secondary emc-icon-button"><x-icon name="key" />Reset password</button></form>
<form class="d-inline" method="post" action="{{ route('admin.teachers.delete',$teacher) }}" onsubmit="return confirm('Remove this teacher? Marks they entered are kept.')">@csrf @method('DELETE')<button class="btn btn-outline-danger emc-icon-button"><x-icon name="alert" />Delete teacher</button></form>
<a class="ms-2 emc-icon-label" href="{{ route('admin.teachers') }}"><x-icon name="arrow-left" />Back</a>
@endsection
