@extends('layouts.app') @section('content')<div class="row justify-content-center"><div class="col-md-5"><div class="card"><div class="card-body"><h3 class="emc-page-title"><x-icon name="user-plus" />Student Registration</h3>
<form method="post" action="{{route('student.register.store')}}">@csrf
<div class="mb-3"><label>Full name</label><input class="form-control" name="name" value="{{old('name')}}" required></div>
<div class="mb-3"><label>Class</label><select class="form-select" name="school_class_id" required><option value="">Select class</option>@foreach($classes as $c)<option value="{{$c->id}}">{{$c->name}} {{$c->arm}}</option>@endforeach</select></div>
<div class="mb-3"><label>Choose a password</label><input class="form-control" type="password" name="password" required></div>
<div class="mb-3"><label>Confirm password</label><input class="form-control" type="password" name="password_confirmation" required></div>
<button class="btn btn-primary emc-icon-button"><x-icon name="user-plus" />Register</button></form><hr><a class="emc-icon-label" href="{{route('student.login')}}"><x-icon name="arrow-left" />Back to login</a></div></div></div></div>@endsection
