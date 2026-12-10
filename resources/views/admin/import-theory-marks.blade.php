@extends('layouts.app')
@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
  <h3>Upload theory marks: {{$exam->title}}</h3>
  <a class="btn btn-outline-secondary" href="{{ route('admin.marks', $exam) }}">Back to CBT results</a>
</div>
<div class="card card-body mb-3">
  <ol>
    <li><a href="{{ route('admin.import.theory-marks.template', $exam) }}">Download the populated template</a>. It includes students with a CBT attempt whose objective section is complete.</li>
    <li>Enter theory scores from 0 to {{$exam->theory_total}}. Keep admission numbers unchanged; blank scores are skipped.</li>
    <li>Upload the CSV, review every row, then confirm. Any invalid row blocks the whole import.</li>
  </ol>
  <form method="post" action="{{ route('admin.import.theory-marks.preview', $exam) }}" enctype="multipart/form-data" class="d-flex flex-wrap gap-2">
    @csrf
    <input class="form-control" style="max-width:380px" type="file" name="file" accept=".csv,.txt" required>
    <button class="btn btn-primary">Next: preview theory marks</button>
  </form>
</div>
@if($rows !== null)
  <div class="alert {{ $invalidCount ? 'alert-warning' : 'alert-info' }}">
    {{ $validCount }} scores are ready; {{ $invalidCount }} invalid rows. No marks have been saved yet.
  </div>
  <div class="table-responsive">
    <table class="table table-sm align-middle">
      <tr><th>Line</th><th>Admission no.</th><th>Student</th><th>Theory / {{$exam->theory_total}}</th><th>Status</th></tr>
      @foreach($rows as $row)
        <tr class="{{ $row['problem'] ? 'table-danger' : '' }}">
          <td>{{$row['line']}}</td><td>{{$row['admission_no']}}</td><td>{{$row['name']}}</td><td>{{$row['score'] ?? '—'}}</td><td>{{$row['status']}}</td>
        </tr>
      @endforeach
    </table>
  </div>
  @if($validCount && !$invalidCount)
    <form method="post" action="{{ route('admin.import.theory-marks.confirm', $exam) }}">
      @csrf
      <button class="btn btn-primary">Confirm and import {{$validCount}} theory marks</button>
    </form>
  @endif
@endif
@endsection
