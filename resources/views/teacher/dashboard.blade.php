@extends('layouts.app')

@section('content')
@php
  $props = [
    'iconSprite' => asset('images/icons.svg'),
    'name' => $teacher->name,
    'term' => $term ? $term->label() : null,
    'locked' => (bool) ($term && $term->is_locked),
    'sheets' => $sheets->map(fn ($p) => [
      'className' => $p['class']->label(),
      'subject' => $p['subject']->name,
      'studentCount' => $p['studentCount'],
      'readyAttemptCount' => $p['readyAttemptCount'],
      'href' => route('teacher.sheet', [$p['class'], $p['subject']]),
    ])->values(),
    'classes' => $headOf->map(fn ($c) => [
      'id' => $c->id,
      'label' => $c->label(),
        'studentCount' => $c->students()->count(),
      'resultsUrl' => route('teacher.broadsheet', ['class_id' => $c->id]),
      'studentsUrl' => route('teacher.students', $c),
        'remarksUrl' => route('teacher.remarks', ['class_id' => $c->id]),
        'isClassTeacher' => true,
    ])->values(),
  ];
@endphp
<div data-react-page="teacher" data-props="{{ json_encode($props, JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_HEX_TAG) }}"></div>

<details class="emc-password-panel">
  <summary class="emc-icon-label"><x-icon name="key" />Change my password</summary>
  <form method="post" action="{{ route('teacher.password') }}" class="card card-body mt-2" style="max-width:380px">
    @csrf
    <label class="form-label" for="teacher-new-password">New password</label>
    <input id="teacher-new-password" class="form-control mb-2" type="password" name="password" minlength="6" autocomplete="new-password" required>
    <label class="form-label" for="teacher-confirm-password">Repeat new password</label>
    <input id="teacher-confirm-password" class="form-control mb-2" type="password" name="password_confirmation" minlength="6" autocomplete="new-password" required>
    <button class="btn btn-primary emc-icon-button" type="submit"><x-icon name="key" />Change password</button>
  </form>
</details>
@endsection

@section('scripts')
  @vite('resources/js/app.js')
@endsection
