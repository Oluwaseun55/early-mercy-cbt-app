@extends('layouts.app')
@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
  <h3>Upload marks: {{$class->label()}} — {{$subject->name}}</h3>
  <a class="btn btn-outline-secondary" href="{{ route($who . '.sheet',[$class,$subject]) }}">Back to mark sheet</a>
</div>
@if(!$term)
  <div class="alert alert-warning">No current term is set. Ask the administrator.</div>
@elseif($term->is_locked)
  <div class="alert alert-warning">This term is locked. Marks cannot be changed.</div>
@else
  @php($partFields = collect($cfg['parts'])->pluck('key')->all())
  @php($fields = $cbtExam ? array_merge($partFields, ['cbt_score', 'theory_score']) : array_merge($partFields, ['exam']))
  <div class="card card-body mb-3">
    <h5>1. Download the right template</h5>
    <p class="mb-2">Choose a CBT exam to get its app-filled CBT scores and a theory column. For a non-CBT exam, choose the standard template.</p>
    <form method="get" action="{{ route($who . '.sheet.import',[$class,$subject]) }}" class="d-flex flex-wrap gap-2 mb-2">
      <label class="visually-hidden" for="cbt-exam">CBT exam</label>
      <select class="form-select" id="cbt-exam" name="exam_id" style="max-width:380px">
        <option value="">Standard marks (no CBT)</option>
        @foreach($cbtExams as $exam)
          <option value="{{ $exam->id }}" {{ $cbtExam && $cbtExam->id === $exam->id ? 'selected' : '' }}>{{ $exam->title }}</option>
        @endforeach
      </select>
      <button class="btn btn-outline-secondary">Choose template</button>
    </form>
    <div class="d-flex flex-wrap gap-2 mb-3">
      <a class="btn btn-outline-secondary" href="{{ route($who . '.sheet.template', array_filter([$class,$subject,'exam_id'=>$cbtExam?->id])) }}">Download {{ $cbtExam ? $cbtExam->title : 'standard' }} template</a>
    </div>
    @if($cbtExam)
      <div class="alert alert-info py-2">
        <b>{{ $cbtExam->title }}:</b> Keep admission numbers, names, and the app-filled CBT objective scores unchanged. Enter CA marks and theory marks (theory maximum: {{ (float) $cbtExam->theory_total }}); the app calculates the report-card Exam mark. Blank mark cells leave existing marks unchanged.
      </div>
    @else
      <p class="mb-3">Keep admission numbers and names unchanged. Enter marks from 0 to each column's maximum; blank cells leave existing marks unchanged.</p>
    @endif
    <h5>2. Upload and preview</h5>
    <form method="post" action="{{ route($who . '.sheet.import.preview',[$class,$subject]) }}" enctype="multipart/form-data" class="d-flex flex-wrap gap-2">
      @csrf
      @if($cbtExam)<input type="hidden" name="exam_id" value="{{ $cbtExam->id }}">@endif
      <input class="form-control" style="max-width:380px" type="file" name="file" accept=".csv,.txt" required>
      <button class="btn btn-primary">{{ $cbtExam ? 'Next: preview CA and theory marks' : 'Next: preview marks' }}</button>
    </form>
    <p class="text-muted small mt-2 mb-0">Save as CSV UTF-8. Review the preview before confirming; an invalid row prevents the whole file from being imported.</p>
  </div>

  @if($rows !== null)
    <div class="alert {{ $invalidCount ? 'alert-warning' : 'alert-info' }}">
      {{ $validCount }} rows with marks are ready; {{ $invalidCount }} invalid rows. No marks have been saved yet.
    </div>
    <div class="table-responsive">
      <table class="table table-sm align-middle">
        <thead><tr><th>Line</th><th>Admission no.</th><th>Student</th>
          @foreach($fields as $field)<th>{{ $field === 'cbt_score' ? 'CBT OBJECTIVE SCORE' : strtoupper($field) }}</th>@endforeach
          @if($cbtExam)
            <th>Computed exam /{{ $cfg['exam_max'] }}</th>
          @endif
          <th>Status</th></tr></thead>
        <tbody>
          @foreach($rows as $row)
            <tr class="{{ $row['problem'] ? 'table-danger' : '' }}">
              <td>{{$row['line']}}</td><td>{{$row['admission_no']}}</td><td>{{$row['name']}}</td>
              @foreach($fields as $field)
                <td>{{ $field === 'cbt_score' ? ($row['cbt_score'] ?? '—') : ($field === 'theory_score' ? ($row['theory_score'] ?? '—') : ($row['scores'][$field] ?? '—')) }}</td>
              @endforeach
              @if($cbtExam)
                <td>{{ $row['computed_exam'] ?? '—' }}</td>
              @endif
              <td>{{$row['status']}}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @if($validCount && !$invalidCount)
      <form method="post" action="{{ route($who . '.sheet.import.confirm',[$class,$subject]) }}">
        @csrf
        @if($cbtExam)<input type="hidden" name="exam_id" value="{{ $cbtExam->id }}">@endif
        <button class="btn btn-primary">Confirm and import {{$validCount}} students</button>
      </form>
    @endif
  @endif
@endif
@endsection
