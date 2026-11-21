@extends('layouts.app')
@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
  <h3>CBT results and theory marks: {{$exam->title}}</h3>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary" href="{{ route('admin.results') }}">Back to CBT results</a>
    <a class="btn btn-outline-secondary" href="{{ route('admin.import.theory-marks', $exam) }}">Upload theory marks CSV</a>
  </div>
</div>
<p>Objective scores are calculated automatically. Enter theory scores here or upload the populated template. After theory marks are saved, use the class-subject mark sheet to import each completed CBT total into the report-card Exam column.</p>
<p><a href="{{ route('admin.import.theory-marks.template', $exam) }}">Download theory marks template</a></p>
<form method="post" action="{{route('admin.marks.save',$exam)}}">@csrf
  <div class="table-responsive">
    <table class="table align-middle">
      <tr><th>Student</th><th>Objective score / {{$exam->objective_total}}</th><th>Theory score / {{$exam->theory_total}}</th><th>Status</th></tr>
      @forelse($attempts as $a)
        <tr>
          <td>{{$a->student->name}}<div class="text-muted small">{{$a->student->admission_no}}</div></td>
          <td>{{$a->objective_score}}</td>
          <td><input class="form-control" type="number" step="0.5" min="0" max="{{$exam->theory_total}}" name="scores[{{$a->id}}]" value="{{$a->theory_score}}"></td>
          <td>{{ ucfirst(str_replace('_', ' ', $a->status)) }}</td>
        </tr>
      @empty
        <tr><td colspan="4">No students have completed the objective section yet.</td></tr>
      @endforelse
    </table>
  </div>
  <button class="btn btn-primary">Save theory marks</button>
</form>
@endsection
