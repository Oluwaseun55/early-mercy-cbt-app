@extends('layouts.app')
@section('content')
<div class="row justify-content-center">
  <div class="col-md-5">
    <div class="card"><div class="card-body">
      <h3 class="emc-page-title"><x-icon name="users" />Student Login</h3>
      <p>Student accounts are created by the school. Ask the administrator or your class teacher for your login ID and password.</p>
      <form method="post" action="{{route('student.authenticate')}}">@csrf
        <div class="mb-3"><label>Login ID (e.g. EMC12345)</label><input class="form-control" name="admission_no" required></div>
        <div class="mb-3"><label>Password</label><input class="form-control" type="password" name="password" required></div>
        <button class="btn btn-primary emc-icon-button"><x-icon name="log-in" />Sign in</button>
      </form>
      <hr>
      @if(config('school.self_registration'))<a class="emc-icon-label" href="{{route('student.register')}}"><x-icon name="user-plus" />New student? Register here</a><br>@endif
      <a class="emc-icon-label" href="{{route('login')}}"><x-icon name="users" />Administrator login</a>
    </div></div>
  </div>
</div>
@endsection
