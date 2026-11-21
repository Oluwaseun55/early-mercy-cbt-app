@extends('layouts.app')
@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
  <h3 class="emc-page-title"><x-icon name="chart" />CBT results</h3>
  <a class="btn btn-outline-secondary" href="{{ route('admin.dashboard') }}">Back to dashboard</a>
</div>
<p>Objective scores are available after a student finishes the objective section. Theory scores appear after marking. Use the exam link to enter or upload theory marks.</p>
<div class="table-responsive">
  <table class="table table-sm align-middle">
    <thead><tr><th>Student</th><th>Class</th><th>Examination</th><th>Subject</th><th>Objective</th><th>Theory</th><th>Raw CBT total</th><th>Status</th><th></th></tr></thead>
    <tbody>
      @forelse($attempts as $attempt)
        @php
          $objectiveReady = $attempt->status !== 'objective';
          $totalReady = $objectiveReady && ((float) $attempt->exam->theory_total === 0.0 || $attempt->theory_score !== null);
          $rawTotal = $totalReady ? (float) $attempt->objective_score + (float) ($attempt->theory_score ?? 0) : null;
        @endphp
        <tr>
          <td>{{$attempt->student->name}}<div class="text-muted small">{{$attempt->student->admission_no}}</div></td>
          <td>{{$attempt->student->schoolClass->label()}}</td>
          <td>{{$attempt->exam->title}}</td>
          <td>{{$attempt->exam->subject->name}}</td>
          <td>{{$objectiveReady ? $attempt->objective_score.' / '.$attempt->exam->objective_total : 'In progress'}}</td>
          <td>{{$attempt->theory_score !== null ? $attempt->theory_score.' / '.$attempt->exam->theory_total : 'Pending'}}</td>
          <td>{{$rawTotal !== null ? $rawTotal.' / '.((float)$attempt->exam->objective_total+(float)$attempt->exam->theory_total) : '—'}}</td>
          <td>{{ucfirst(str_replace('_',' ',$attempt->status))}}</td>
          <td><a class="btn btn-sm btn-outline-emc" href="{{ route('admin.marks',$attempt->exam) }}">Manage marks</a></td>
        </tr>
      @empty
        <tr><td colspan="9">No CBT attempts have been submitted yet.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
@endsection
