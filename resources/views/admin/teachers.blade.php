@extends('layouts.app')
@section('content')
<h3 class="emc-page-title"><x-icon name="users" />Teachers</h3>
<p class="text-muted">Create each teacher's login, then use <b>Manage</b> to assign their classes and subjects. Share the username and initial password privately.</p>
<form method="post" action="{{ route('admin.teachers.store') }}" class="card card-body mb-4">@csrf
  <div class="row g-2">
    <div class="col-md-4"><input class="form-control" name="name" placeholder="Full name" required></div>
    <div class="col-md-3"><input class="form-control" name="username" placeholder="Username (no spaces)" required></div>
    <div class="col-md-3"><input class="form-control" type="password" name="password" placeholder="Initial password (6+ characters)" minlength="6" autocomplete="new-password" required></div>
    <div class="col-md-2"><button class="btn btn-primary w-100 emc-icon-button"><x-icon name="user-plus" />Add teacher</button></div>
  </div>
</form>
<div class="table-responsive"><table class="table align-middle">
  <tr><th>Name</th><th>Username</th><th>Subjects</th><th></th></tr>
  @foreach($items as $t)
  <tr><td>{{ $t->name }}</td><td>{{ $t->username }}</td><td>{{ $t->assignments_count }}</td>
      <td><a class="btn btn-sm btn-outline-emc emc-icon-button" href="{{ route('admin.teachers.manage',$t) }}"><x-icon name="settings" />Manage</a></td></tr>
  @endforeach
</table></div>
@endsection
