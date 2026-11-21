@extends('layouts.app')
@section('content')
@php($studentLoginUrl = config('school.student_login_url') ?: route('student.login'))
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
  <h3 class="emc-page-title mb-0"><x-icon name="users" />Students</h3>
  <a class="btn btn-outline-emc emc-icon-button" href="{{route('admin.import.students')}}"><x-icon name="file-text" />Import from CSV</a>
</div>
<div class="card card-body mb-3">
  <div class="row align-items-center g-3">
    <div class="col-auto"><canvas id="student-login-qr" width="220" height="220" data-url="{{ $studentLoginUrl }}" aria-label="QR code for student login"></canvas></div>
    <div class="col">
      <h5>Student phone access</h5>
      <p>Scan this QR code to open the student login page. Students still need an account and their login credentials.</p>
      <p class="mb-2"><a id="student-login-link" href="{{ $studentLoginUrl }}">{{ $studentLoginUrl }}</a></p>
      <a id="download-student-login-qr" class="btn btn-sm btn-outline-secondary" download="student-login-qr.png" hidden>Download QR code</a>
      <p id="student-login-qr-status" class="text-danger mb-0" role="status"></p>
    </div>
  </div>
</div>
<form method="post" action="{{route('admin.students.store')}}" class="card card-body mb-3">
  @csrf
  <p class="mb-2">Register a student. The system generates a unique login ID and temporary password after you save.</p>
  <div class="row g-2">
    <div class="col-md-4"><input class="form-control" name="name" placeholder="Full name" required></div>
    <div class="col-md-4"><select class="form-select" name="school_class_id" required><option value="">Class</option>@foreach($classes as $c)<option value="{{$c->id}}">{{$c->name}} {{$c->arm}}</option>@endforeach</select></div>
    <div class="col-md-4"><button class="btn btn-primary emc-icon-button"><x-icon name="user-plus" />Register student</button></div>
  </div>
</form>
<div class="table-responsive">
  <table class="table">
    <tr><th>Name</th><th>Admission no.</th><th>Class</th><th></th></tr>
    @foreach($items as $i)
      <tr>
        <td>{{$i->name}}</td><td>{{$i->admission_no}}</td><td>{{$i->schoolClass->name}} {{$i->schoolClass->arm}}</td>
        <td class="text-nowrap">
          <form class="d-inline" method="post" action="{{route('admin.students.reset',$i)}}">@csrf<button class="btn btn-sm btn-outline-secondary emc-icon-button"><x-icon name="key" />Reset password</button></form>
          <form class="d-inline" method="post" action="{{route('admin.students.delete',$i)}}" onsubmit="return confirm('Delete this student and their results?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger emc-icon-button"><x-icon name="alert" />Delete</button></form>
        </td>
      </tr>
    @endforeach
  </table>
</div>
@endsection

@section('scripts')
  @vite('resources/js/student-login-qr.js')
@endsection
