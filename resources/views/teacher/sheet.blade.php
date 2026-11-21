@extends('layouts.app')
@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
  <h3 class="emc-page-title"><x-icon name="clipboard-list" />{{ $class->label() }} &mdash; {{ $subject->name }}</h3>
  <a class="emc-icon-label" href="{{ route($who . '.dashboard') }}"><x-icon name="arrow-left" />Back</a>
</div>
@if(!$term)
  <div class="alert alert-warning">No current term is set. Ask the administrator.</div>
@else
<p class="text-muted">{{ $term->label() }} &middot; Leave a box EMPTY if the mark is not ready (an empty box is different from 0).
  @if($term->is_locked)<span class="badge bg-dark">Locked</span>@endif</p>

@unless($term->is_locked)
<div class="card card-body mb-3">
  <h5>Marks spreadsheet</h5>
  <p class="mb-2">Download a populated template, enter marks, then upload it for checking. Blank cells leave existing marks unchanged.</p>
  <div class="d-flex flex-wrap gap-2">
    <a class="btn btn-outline-emc" href="{{ route($who . '.sheet.import',[$class,$subject]) }}">Download or upload marks CSV</a>
  </div>
</div>
@endunless

<form method="post" action="{{ route($who . '.sheet.save',[$class,$subject]) }}" id="sheetForm">@csrf
<div class="table-responsive"><table class="table table-sm align-middle">
  @php
    // Every mark column: the CA parts from config, then the exam
    $cols = collect($cfg['parts'])->map(fn($p)=>['key'=>$p['key'],'label'=>$p['label'],'max'=>$p['max']])->push(['key'=>'exam','label'=>'Exam','max'=>$cfg['exam_max']]);
  @endphp
  <tr><th>#</th><th>Student</th>@foreach($cols as $col)<th style="width:100px">{{ $col['label'] }}<br><small>/{{ $col['max'] }}</small></th>@endforeach<th>Total<br><small>/100</small></th></tr>
  @forelse($students as $i=>$s)
  @php $sc = $scores[$s->id] ?? null; @endphp
  <tr>
    <td>{{ $i+1 }}</td><td>{{ $s->name }}<div class="text-muted small">{{ $s->admission_no }}</div></td>
    @foreach($cols as $col)
    @php $f = $col['key']; @endphp
    <td><input class="form-control form-control-sm mark" type="number" inputmode="decimal" step="0.5" min="0" max="{{ $col['max'] }}"
         name="scores[{{ $s->id }}][{{ $f }}]" value="{{ old('scores.'.$s->id.'.'.$f, $sc && $sc->$f !== null ? (float)$sc->$f : '') }}" {{ $term->is_locked ? 'disabled' : '' }}></td>
    @endforeach
    <td class="total fw-bold">-</td>
  </tr>
  @empty
  <tr><td colspan="8" class="text-muted">No students in this class yet.</td></tr>
  @endforelse
</table></div>
@unless($term->is_locked)<button class="btn btn-primary emc-icon-button"><x-icon name="check-circle" />Save marks</button>@endunless
</form>
<script>
// Live total per row (blank boxes count as nothing). Also warns before leaving with unsaved changes.
const form=document.getElementById('sheetForm'); let dirty=false;
function recalc(row){const t=[...row.querySelectorAll('.mark')].map(i=>i.value.trim()).filter(v=>v!=='').reduce((a,v)=>a+parseFloat(v||0),0);
  const any=[...row.querySelectorAll('.mark')].some(i=>i.value.trim()!=='');row.querySelector('.total').textContent=any?t:'-';}
form.querySelectorAll('tr').forEach(r=>{if(r.querySelector('.mark')){recalc(r);r.addEventListener('input',()=>{recalc(r);dirty=true;});}});
form.addEventListener('submit',()=>{dirty=false;});
window.addEventListener('beforeunload',e=>{if(dirty){e.preventDefault();e.returnValue='';}});
</script>
@endif
@endsection
