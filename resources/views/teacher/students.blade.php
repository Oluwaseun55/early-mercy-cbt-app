@extends('layouts.app')
@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
  <h3 class="emc-page-title"><x-icon name="users" />{{ $class->label() }}: students and login IDs</h3><a class="emc-icon-label" href="{{ route('teacher.dashboard') }}"><x-icon name="arrow-left" />Back</a>
</div>
<p class="text-muted">Every student needs a login ID to be part of the school records and to get a report card, even if the class never does CBT. Register a student here and the ID is created for you.</p>
<div class="alert alert-light border"><strong>{{ $students->count() }}</strong> {{ $students->count() === 1 ? 'student is' : 'students are' }} currently registered in {{ $class->label() }}.</div>

{{-- Shown ONCE right after adding a student or resetting a password --}}
@if(session('new_student'))
  @php $n = session('new_student'); @endphp
  <div class="alert alert-success"><b>{{ $n['name'] }}</b><br>Login ID: <b>{{ $n['id'] }}</b> &nbsp; Password: <b>{{ $n['password'] }}</b><br>
  <small>Write these down now. The password is not shown again (you can reset it later).</small></div>
@endif

<form method="post" action="{{ route('teacher.students.add',$class) }}" class="card card-body mb-4">@csrf
  <div class="row g-2"><div class="col-md-8"><input class="form-control" name="name" placeholder="Student's full name" value="{{ old('name') }}" required></div>
  <div class="col-md-4"><button class="btn btn-primary w-100 emc-icon-button"><x-icon name="user-plus" />Register student</button></div></div>
</form>

<div class="table-responsive"><table class="table table-sm align-middle">
  <tr><th>#</th><th>Name</th><th>Login ID</th><th></th></tr>
  @forelse($students as $i=>$s)
    <tr><td>{{ $i+1 }}</td><td>{{ $s->name }}</td><td>{{ $s->admission_no }}</td>
      <td><form method="post" action="{{ route('teacher.students.reset',$s) }}" onsubmit="return confirm('Make a new password for this student?')">@csrf<button class="btn btn-sm btn-outline-secondary emc-icon-button"><x-icon name="key" />New password</button></form></td></tr>
  @empty<tr><td colspan="4" class="text-muted">No students yet.</td></tr>@endforelse
</table></div>
@endsection
