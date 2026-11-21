@extends('layouts.app')

@section('content')
@php
  $props = [
    'iconSprite' => asset('images/icons.svg'),
    'stats' => [
      ['label' => 'Classes', 'value' => $classes, 'href' => route('admin.classes'), 'icon' => 'school'],
      ['label' => 'Students', 'value' => $students, 'href' => route('admin.students'), 'icon' => 'users'],
      ['label' => 'Subjects', 'value' => $subjects, 'href' => route('admin.subjects'), 'icon' => 'book-open'],
      ['label' => 'Examinations', 'value' => $exams, 'href' => route('admin.exams'), 'icon' => 'clipboard-list'],
    ],
    'sections' => [
      [
        'key' => 'school',
        'title' => 'School setup',
        'icon' => 'school',
        'links' => [
          ['label' => 'Manage classes', 'href' => route('admin.classes'), 'icon' => 'school'],
          ['label' => 'Manage students', 'href' => route('admin.students'), 'icon' => 'users'],
          ['label' => 'Teachers and assignments', 'href' => route('admin.teachers'), 'icon' => 'user-plus'],
          ['label' => 'Subjects offered by each class', 'href' => route('admin.classsubjects'), 'icon' => 'book-open'],
          ['label' => 'Terms and dates', 'href' => route('admin.terms'), 'icon' => 'calendar'],
        ],
      ],
      [
        'key' => 'exams',
        'title' => 'Examinations',
        'icon' => 'clipboard-list',
        'links' => [
          ['label' => 'Manage examinations', 'href' => route('admin.exams'), 'icon' => 'clipboard-list'],
          ['label' => 'Upload exam questions', 'href' => route('admin.exams'), 'icon' => 'file-text'],
          ['label' => 'CBT results and scores', 'href' => route('admin.results'), 'icon' => 'chart'],
        ],
      ],
      [
        'key' => 'reports',
        'title' => 'Marks and reports',
        'icon' => 'file-text',
        'links' => [
          ['label' => 'Enter student marks', 'href' => route('admin.marksheets'), 'icon' => 'check-circle'],
          ['label' => 'Class results and report cards', 'href' => route('admin.broadsheet'), 'icon' => 'file-text'],
          ['label' => 'School fees', 'href' => route('admin.fees'), 'icon' => 'receipt'],
        ],
      ],
    ],
  ];
@endphp
<div data-react-page="admin" data-props="{{ json_encode($props, JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_HEX_TAG) }}"></div>
@endsection

@section('scripts')
  @vite('resources/js/app.js')
@endsection
