@extends('layouts.app')
@section('content')
@php
  $bs = $who.'.broadsheet'; $cardsRoute = $who.'.cards'; $cardRoute = $who.'.card';
  $res = $data['result'] ?? null;
  $printReady = $data && $data['subjects'] !== [] && $data['students']->isNotEmpty() && $res['final'];
@endphp
<h3>Class results and report cards</h3>

{{-- Choose class and term --}}
<form method="get" action="{{ route($bs) }}" class="card card-body mb-3">
  <div class="row g-2">
    <div class="col-md-5"><select class="form-select" name="class_id" required><option value="">Choose class</option>
      @foreach($classes as $c)<option value="{{ $c->id }}" @selected($class && $class->id==$c->id)>{{ $c->label() }}</option>@endforeach</select></div>
    <div class="col-md-5"><select class="form-select" name="term_id">
      @foreach($terms as $t)<option value="{{ $t->id }}" @selected($term && $term->id==$t->id)>{{ $t->label() }}{{ $t->is_current ? ' (current)' : '' }}</option>@endforeach</select></div>
    <div class="col-md-2"><button class="btn btn-primary w-100">Show</button></div>
  </div>
</form>
@if($classes->isEmpty())<div class="alert alert-info">No class available.</div>@endif
@if($terms->isEmpty())<div class="alert alert-warning">No term exists yet. The administrator must add one (Terms page).</div>@endif

@if($data && $res)
  @if($class)
    <div class="d-flex align-items-center gap-2 mb-3">
      <h4 class="mb-0">{{ $class->label() }}</h4>
      <span class="badge bg-secondary">{{ $data['students']->count() }} {{ $data['students']->count() === 1 ? 'student' : 'students' }}</span>
    </div>
  @endif
  @if($data['subjects'] === [])<div class="alert alert-warning">This class has no subjects yet. Tick them on "Subjects offered by each class".</div>@endif
  @if($data['students']->isEmpty())<div class="alert alert-warning">This class has no registered students.</div>@endif
  @if($printReady)
    <div class="alert alert-success">All marks are complete. Positions are final.</div>
  @else
    <div class="alert alert-warning">Some marks are still missing, so positions are <b>provisional</b>. Complete every required test and exam mark for every student before printing report cards.</div>
  @endif

  <div class="d-flex gap-2 mb-3 flex-wrap">
    @if($printReady)
      <a class="btn btn-primary" target="_blank" href="{{ route($cardsRoute,['class_id'=>$class->id,'term_id'=>$term->id]) }}">Print all report cards (with school bills page)</a>
      <a class="btn btn-outline-emc" target="_blank" href="{{ route($cardsRoute,['class_id'=>$class->id,'term_id'=>$term->id,'bills'=>0]) }}">Results pages only</a>
    @else
      <button class="btn btn-primary" type="button" disabled>Printing locked until all marks are complete</button>
    @endif
    <a class="btn btn-outline-emc" href="{{ route($who.'.remarks',['class_id'=>$class->id,'term_id'=>$term->id]) }}">Attendance and comments</a>
  </div>

  <div class="table-responsive">
  <table class="table table-sm table-bordered align-middle text-center">
    <tr class="table-light">
      <th class="text-start">Student</th>
      @foreach($data['subjects'] as $name)<th>{{ $name }}</th>@endforeach
      <th>Total</th><th>Avg</th><th>Pos</th><th class="text-start">Status</th><th></th>
    </tr>
    @foreach($data['students'] as $s)
      @php $row = $res['rows'][$s->id]; @endphp
      <tr>
        <td class="text-start">{{ $s->name }}</td>
        @foreach($data['subjects'] as $subId=>$name)
          @php $c = $row['subjects'][$subId]; @endphp
          <td class="{{ $c ? ($c['incomplete'] ? 'table-warning' : '') : 'table-danger' }}">{{ $c ? rtrim(rtrim(number_format($c['total'],1),'0'),'.').' '.$c['grade'] : '-' }}</td>
        @endforeach
        <td>{{ $row['count'] ? rtrim(rtrim(number_format($row['grand'],1),'0'),'.') : '-' }}</td>
        <td>{{ $row['average'] ?? '-' }}</td>
        <td>{{ $row['position'] ?? '-' }}</td>
        <td class="text-start small">@if($row['complete'])<span class="badge bg-success">Complete</span>@else Awaiting: {{ implode(', ', $row['pending']) }}@endif</td>
        <td>@if($printReady)<a target="_blank" href="{{ route($cardRoute,[$s,'term_id'=>$term->id]) }}">Card</a>@else<span class="text-muted">Awaiting all class marks</span>@endif</td>
      </tr>
    @endforeach
    <tr class="table-light"><td class="text-start"><b>Class average</b></td>
      @foreach($data['subjects'] as $subId=>$name)<td>{{ $res['stats'][$subId]['avg'] ?? '-' }}</td>@endforeach
      <td colspan="5"></td></tr>
  </table>
  </div>
  <p class="text-muted small">Red = no marks yet. Yellow = marks partly entered (CA1, CA2 or Exam missing).</p>
@endif
@endsection
