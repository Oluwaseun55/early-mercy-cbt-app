@extends('layouts.app')

@section('content')
@php
  $props = [
    'logo' => asset('images/logo.svg'),
    'iconSprite' => asset('images/icons.svg'),
    'studentUrl' => route('student.login'),
    'registerUrl' => config('school.self_registration') ? route('student.register') : null,
    'teacherUrl' => route('teacher.login'),
    'adminUrl' => route('login'),
  ];
@endphp
<div data-react-page="home" data-props="{{ json_encode($props, JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_HEX_TAG) }}"></div>
@endsection

@section('scripts')
  @vite('resources/js/app.js')
@endsection
