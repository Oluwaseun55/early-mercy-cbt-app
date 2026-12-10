@extends('layouts.app')
@section('content')
<h3 class="emc-page-title"><x-icon name="users" />Welcome, {{$student->name}}</h3>
<p>Class: {{$student->schoolClass->name}} {{$student->schoolClass->arm}}</p>
<h5 class="emc-section-title"><x-icon name="clipboard-list" />Available examinations</h5>
@forelse($exams as $exam)
  <div class="card card-body mb-2">
    <div class="d-flex justify-content-between align-items-center">
      <div><strong>{{$exam->title}}</strong><br><small>{{$exam->subject->name}} | Objective: {{$exam->objective_minutes}} min | Theory question copying: {{$exam->theory_minutes}} min</small></div>
      <form method="post" action="{{route('student.start',$exam)}}">@csrf<button class="btn btn-primary emc-icon-button"><x-icon name="log-in" />Start / Continue</button></form>
    </div>
  </div>
@empty
  <p>No published examination is available for your class.</p>
@endforelse
<details class="emc-password-panel mt-4">
  <summary class="emc-icon-label"><x-icon name="key" />Change my password</summary>
  <form method="post" action="{{route('student.password')}}" class="card card-body mt-2" style="max-width:420px">
    @csrf
    <label class="form-label" for="student-current-password">Current password</label>
    <input id="student-current-password" class="form-control mb-2" type="password" name="current_password" autocomplete="current-password" required>
    <label class="form-label" for="student-new-password">New password</label>
    <input id="student-new-password" class="form-control mb-2" type="password" name="password" minlength="6" autocomplete="new-password" required>
    <label class="form-label" for="student-confirm-password">Repeat new password</label>
    <input id="student-confirm-password" class="form-control mb-2" type="password" name="password_confirmation" minlength="6" autocomplete="new-password" required>
    <button class="btn btn-primary emc-icon-button" type="submit"><x-icon name="key" />Change password</button>
    <small class="text-muted mt-2">Forgot your password? Ask the administrator or your class teacher to reset it.</small>
  </form>
</details>
@endsection
