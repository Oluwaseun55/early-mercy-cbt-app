@extends('layouts.app')
@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
  <h3 class="mb-0">Import objective questions: {{ $exam->title }}</h3>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary emc-icon-button" href="{{ route('admin.questions', $exam) }}" title="Back to question bank">
      <x-icon name="arrow-left" />Back
    </a>
    <a class="btn btn-outline-emc emc-icon-button" href="{{ route('admin.import.theory', $exam) }}" title="Go to theory question upload">
      Next<x-icon name="arrow-right" />
    </a>
  </div>
</div>

<div class="card card-body mb-4">
  <ol class="mb-3">
    <li>Download the template. Columns: <b>question, option_a, option_b, option_c, option_d, correct, mark</b>.</li>
    <li><b>correct</b> is the letter A, B, C or D. <b>mark</b> is optional (default 1).</li>
    <li>Upload the CSV, check the preview, then confirm.</li>
  </ol>
  <p class="mb-2"><a href="{{ route('admin.import.questions.template') }}">Download template</a></p>
  <form method="post" action="{{ route('admin.import.questions.preview',$exam) }}" enctype="multipart/form-data" class="d-flex gap-2 flex-wrap">
    @csrf
    <input class="form-control" style="max-width:360px" type="file" name="file" accept=".csv,.txt" required>
    <button class="btn btn-primary">Next: preview</button>
  </form>
</div>

@if($rows !== null)
  <div class="alert {{ $validCount ? 'alert-info' : 'alert-warning' }}">{{ $validCount }} of {{ count($rows) }} questions are ready to import.</div>
  <div class="table-responsive">
  <table class="table table-sm align-middle">
    <tr><th>Line</th><th>Question</th><th>Answer</th><th>Status</th></tr>
    @foreach($rows as $row)
      <tr class="{{ $row['problem'] ? 'table-danger' : '' }}">
        <td>{{ $row['line'] }}</td><td>{{ \Illuminate\Support\Str::limit($row['question'], 80) }}</td><td>{{ $row['correct'] }}</td><td>{{ $row['problem'] ?? 'OK' }}</td>
      </tr>
    @endforeach
  </table>
  </div>
  @if($validCount)
    <form method="post" action="{{ route('admin.import.questions.confirm',$exam) }}">@csrf
      <button class="btn btn-primary">Confirm and import {{ $validCount }} questions</button>
    </form>
  @endif
@endif
@endsection
