@extends('layouts.app')
@section('content')
@php $res = $data['result'] ?? null; $isAdmin = $who === 'admin'; @endphp
<h3>Attendance and comments</h3>

<form method="get" action="{{ route($who.'.remarks') }}" class="card card-body mb-3">
  <div class="row g-2">
    <div class="col-md-5"><select class="form-select" name="class_id" required><option value="">Choose class</option>
      @foreach($classes as $c)<option value="{{ $c->id }}" @selected($class && $class->id==$c->id)>{{ $c->label() }}</option>@endforeach</select></div>
    <div class="col-md-5"><select class="form-select" name="term_id">@foreach($terms as $t)<option value="{{ $t->id }}" @selected($term && $term->id==$t->id)>{{ $t->label() }}{{ $t->is_current ? ' (current)' : '' }}</option>@endforeach</select></div>
    <div class="col-md-2"><button class="btn btn-primary w-100">Show</button></div>
  </div>
</form>

@if($data && $res)
<div class="d-flex align-items-center gap-2 mb-3">
  <h4 class="mb-0">{{ $class->label() }}</h4>
  <span class="badge bg-secondary">{{ $data['students']->count() }} {{ $data['students']->count() === 1 ? 'student' : 'students' }}</span>
</div>
@if(!$term->days_opened)<div class="alert alert-warning">The administrator has not set "days school opened" for this term (Terms page), so the card will show "-".</div>@endif
@if($term->is_locked)<div class="alert alert-dark">This term is locked.</div>@endif
<form method="post" action="{{ route($who.'.remarks.save') }}">@csrf
  <input type="hidden" name="class_id" value="{{ $class->id }}"><input type="hidden" name="term_id" value="{{ $term->id }}">
  <div class="d-flex gap-2 mb-2 flex-wrap">
    <button type="button" class="btn btn-outline-emc" onclick="fillSuggestions()">Fill empty comments with suggestions</button>
    <span class="text-muted align-self-center small">Suggestions come from each student's average. Edit any comment before saving.</span>
  </div>
  <div class="table-responsive"><table class="table table-sm align-top">
    <tr><th>Student</th><th>Avg</th><th style="width:110px">Days present{{ $term->days_opened ? ' /'.$term->days_opened : '' }}</th><th>Class teacher's comment</th><th style="width:160px">Promotion</th>@if($isAdmin)<th>Head teacher's comment</th><th style="width:130px">Outstanding fees</th>@endif<th>Ratings</th></tr>
    @foreach($data['students'] as $s)
      @php $rem = $data['remarks'][$s->id] ?? null; $avg = $res['rows'][$s->id]['average']; $sug = \App\Support\Report::suggest($avg, $comments); @endphp
      <tr>
        <td>{{ $s->name }}</td><td>{{ $avg ?? '-' }}</td>
        <td><input class="form-control form-control-sm" type="number" min="0" name="rows[{{ $s->id }}][present]" value="{{ old('rows.'.$s->id.'.present', $rem->days_present ?? '') }}" {{ $term->is_locked ? 'disabled' : '' }}></td>
        <td><textarea class="form-control form-control-sm ct" rows="2" data-suggest="{{ $sug }}" name="rows[{{ $s->id }}][ct]" {{ $term->is_locked ? 'disabled' : '' }}>{{ old('rows.'.$s->id.'.ct', $rem->class_teacher_comment ?? '') }}</textarea></td>
        <td><select class="form-select form-select-sm" name="rows[{{ $s->id }}][promotion]" {{ $term->is_locked ? 'disabled' : '' }}><option value=""></option>
          @foreach(config('school.promotion') as $p)<option @selected(old('rows.'.$s->id.'.promotion', $rem->promotion ?? '')==$p)>{{ $p }}</option>@endforeach</select></td>
        @if($isAdmin)<td><textarea class="form-control form-control-sm" rows="2" name="rows[{{ $s->id }}][head]" {{ $term->is_locked ? 'disabled' : '' }}>{{ old('rows.'.$s->id.'.head', $rem->head_comment ?? '') }}</textarea></td>
        <td><input class="form-control form-control-sm" type="number" step="0.01" min="0" name="rows[{{ $s->id }}][fees]" value="{{ old('rows.'.$s->id.'.fees', $rem->outstanding_fees ?? '') }}" {{ $term->is_locked ? 'disabled' : '' }}></td>@endif
        <td class="text-nowrap"><a href="{{ route($who.'.ratings',[$s,'term_id'=>$term->id]) }}">{{ !empty($rem->ratings) ? 'Edit' : 'Set' }}</a></td>
      </tr>
    @endforeach
  </table></div>
  @unless($term->is_locked)<button class="btn btn-primary">Save</button>@endunless
</form>
@unless($term->is_locked)
<form method="post" action="{{ route($who.'.ratings.default') }}" class="card card-body mt-4" style="max-width:560px">@csrf
  <input type="hidden" name="class_id" value="{{ $class->id }}"><input type="hidden" name="term_id" value="{{ $term->id }}">
  <b>Quick start for the affective / psychomotor ratings</b>
  <div class="text-muted small mb-2">Gives every student who has no ratings yet the same rating for all traits. Then open "Set/Edit" for students who need different ratings. (Save the table above first.)</div>
  <div class="d-flex gap-2"><select class="form-select" style="max-width:220px" name="value">@foreach(config('school.rating_scale') as $n=>$name)<option value="{{ $n }}" @selected($n==4)>{{ $n }} - {{ $name }}</option>@endforeach</select>
  <button class="btn btn-outline-emc">Apply to students without ratings</button></div>
</form>
@endunless
<script>
// Put the suggested comment into every EMPTY class-teacher box (never overwrites what was typed)
function fillSuggestions(){document.querySelectorAll('textarea.ct').forEach(t=>{if(t.value.trim()==='')t.value=t.dataset.suggest||'';});}
</script>
@endif
@endsection
