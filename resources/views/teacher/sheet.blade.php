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

@if($cbtExams->isNotEmpty())
<div class="card card-body mb-3">
  <h5>CBT scores for this class and subject</h5>
  <p class="text-muted mb-3">Review objective and theory marks, save theory marks, then add the combined CBT total to the report-card Exam column.</p>
  @foreach($cbtExams as $exam)
    @php $examAttempts = $attemptsByExam[$exam->id] ?? collect(); @endphp
    <div class="border rounded p-3 mb-3">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h6 class="mb-0">{{ $exam->title }}</h6>
        <span class="badge {{ $exam->is_published ? 'bg-success' : 'bg-secondary' }}">{{ $exam->is_published ? 'Published' : 'Unpublished' }}</span>
      </div>
      @if($who === 'teacher')
        <form method="post" action="{{ route('teacher.sheet.cbt.theory', [$class, $subject, $exam]) }}" class="mt-3">
          @csrf
      @elseif($who === 'admin')
        <form method="post" action="{{ route('admin.sheet.cbt.theory', [$class, $subject, $exam]) }}" class="mt-3">
          @csrf
      @endif
        <div class="table-responsive">
          <table class="table table-sm align-middle">
            <thead>
              <tr>
                <th>Student</th>
                <th>CBT / 30</th>
                <th>Theory / 40</th>
                <th>Exam / {{ $cfg['exam_max'] }}</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              @forelse($examAttempts as $attempt)
                @php
                  $objectiveReady = $attempt->status !== 'objective';
                  $theoryReady = (float) $exam->theory_total === 0.0 || $attempt->theory_score !== null;
                  $cbtScaled = $objectiveReady && (float) $exam->objective_total > 0
                    ? round(min((float) $attempt->objective_score / (float) $exam->objective_total, 1) * 30, 1)
                    : null;
                  $theoryScaled = $objectiveReady && (float) $exam->theory_total > 0
                    ? ($attempt->theory_score !== null ? round(min((float) $attempt->theory_score / (float) $exam->theory_total, 1) * 40, 1) : null)
                    : null;
                  $examScaled = $theoryReady
                    ? ((float) $exam->theory_total > 0
                        ? round((float) ($cbtScaled ?? 0) + (float) ($theoryScaled ?? 0), 1)
                        : round(min((float) $attempt->objective_score / (float) $exam->objective_total, 1) * 70, 1))
                    : null;
                @endphp
                <tr>
                  <td>{{ $attempt->student->name }}<div class="text-muted small">{{ $attempt->student->admission_no }}</div></td>
                  <td>
                    @if($objectiveReady)
                      @if($who === 'teacher' || $who === 'admin')
                        <input class="form-control form-control-sm" type="number" step="0.5" min="0" max="{{ $exam->objective_total }}"
                          name="objective_scores[{{ $attempt->id }}]" value="{{ $attempt->objective_score }}"
                          aria-label="Objective mark for {{ $attempt->student->name }}"
                          {{ $term->is_locked ? 'disabled' : '' }}>
                        <small class="text-muted">Scaled: {{ $cbtScaled !== null ? $cbtScaled.' / 30' : '—' }}</small>
                      @else
                        {{ $attempt->objective_score.' / '.$exam->objective_total }}
                      @endif
                    @else
                      In progress
                    @endif
                  </td>
                  <td>
                    @if((float) $exam->theory_total > 0)
                      @if($who === 'teacher' || $who === 'admin')
                        <input class="form-control form-control-sm" type="number" step="0.5" min="0" max="{{ $exam->theory_total }}"
                          name="scores[{{ $attempt->id }}]" value="{{ $attempt->theory_score }}"
                          {{ $term->is_locked ? 'disabled' : '' }}>
                      @else
                        {{ $attempt->theory_score !== null ? $attempt->theory_score.' / '.$exam->theory_total : 'Pending' }}
                      @endif
                    @else
                      <span class="text-muted">Not applicable</span>
                    @endif
                  </td>
                  <td>{{ $examScaled !== null ? $examScaled.' / '.$cfg['exam_max'] : '—' }}</td>
                  <td>{{ $objectiveReady && $theoryReady ? 'Ready to import' : ($objectiveReady ? 'Theory pending' : 'Objective in progress') }}</td>
                </tr>
              @empty
                <tr><td colspan="5" class="text-muted">No students have submitted this CBT exam yet.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      @if($who === 'teacher' || $who === 'admin')
        @unless($term->is_locked)
          @if($examAttempts->isNotEmpty())
            <button class="btn btn-outline-primary mb-2" type="submit">Save objective and theory marks</button>
          @endif
        @endunless
        </form>
      @endif
      @unless($term->is_locked)
        @if($examAttempts->isNotEmpty())
          <form method="post" action="{{ route($who . '.sheet.cbt', [$class, $subject]) }}">
            @csrf
            <input type="hidden" name="exam_id" value="{{ $exam->id }}">
            <button class="btn btn-primary" type="submit">Add combined CBT result to Exam column</button>
          </form>
        @endif
      @else
        <span class="badge bg-dark">Term is locked</span>
      @endunless
    </div>
  @endforeach
</div>
@endif

<form method="post" action="{{ route($who . '.sheet.save',[$class,$subject]) }}" id="sheetForm">@csrf
<div class="table-responsive"><table class="table table-sm align-middle">
  @php
    $cols = collect($cfg['parts'])->map(fn($p)=>['key'=>$p['key'],'label'=>$p['label'],'max'=>$p['max']]);
  @endphp
  <tr>
    <th>#</th><th>Student</th>
    @foreach($cols as $col)<th style="width:100px">{{ $col['label'] }}<br><small>/{{ $col['max'] }}</small></th>@endforeach
    <th style="width:100px">CBT Marks<br><small>/30</small></th>
    <th style="width:100px">Theory Marks<br><small>/40</small></th>
    <th style="width:100px">Exam<br><small>/{{ $cfg['exam_max'] }}</small></th>
    <th>Total<br><small>/100</small></th>
  </tr>
  @forelse($students as $i=>$s)
  @php $sc = $scores[$s->id] ?? null; @endphp
  <tr>
    <td>{{ $i+1 }}</td><td>{{ $s->name }}<div class="text-muted small">{{ $s->admission_no }}</div></td>
    @foreach($cols as $col)
      @php $f = $col['key']; @endphp
      <td><input class="form-control form-control-sm mark" type="number" inputmode="decimal" step="0.5" min="0" max="{{ $col['max'] }}"
           name="scores[{{ $s->id }}][{{ $f }}]" value="{{ old('scores.'.$s->id.'.'.$f, $sc && $sc->$f !== null ? (float)$sc->$f : '') }}" {{ $term->is_locked ? 'disabled' : '' }}></td>
    @endforeach
    @php
      $latestAttempt = $latestCbtAttempts->get($s->id);
      $latestCbt = null;
      $latestTheory = null;
      $latestExam = null;
      if ($latestCbtExam && $latestAttempt) {
        $objectiveReady = $latestAttempt->status !== 'objective';
        if ($objectiveReady && (float) $latestCbtExam->objective_total > 0) {
          $latestCbt = round(min((float) $latestAttempt->objective_score / (float) $latestCbtExam->objective_total, 1) * 30, 1);
        }
        if ((float) $latestCbtExam->theory_total > 0 && $latestAttempt->theory_score !== null) {
          $latestTheory = round(min((float) $latestAttempt->theory_score / (float) $latestCbtExam->theory_total, 1) * 40, 1);
        }
        if ($latestCbt !== null && ((float) $latestCbtExam->theory_total === 0.0 || $latestTheory !== null)) {
          $latestExam = (float) $latestCbtExam->theory_total > 0
            ? round($latestCbt + ($latestTheory ?? 0), 1)
            : round(min((float) $latestAttempt->objective_score / (float) $latestCbtExam->objective_total, 1) * 70, 1);
        }
      }
    @endphp
    <td>
      @if($latestCbtExam && $latestAttempt && $latestAttempt->status !== 'objective')
        <input class="form-control form-control-sm mark" type="number" inputmode="decimal" step="0.5" min="0" max="{{ $latestCbtExam->objective_total }}"
          name="scores[{{ $s->id }}][cbt_objective]" value="{{ old('scores.'.$s->id.'.cbt_objective', (float) $latestAttempt->objective_score) }}"
          aria-label="Objective mark for {{ $s->name }}" {{ $term->is_locked ? 'disabled' : '' }}>
        <small class="text-muted d-block text-center">{{ $latestCbt !== null ? rtrim(rtrim(number_format($latestCbt,1),'0'),'.').' / 30' : '—' }}</small>
      @else
        <span class="text-muted">{{ $latestCbt !== null ? rtrim(rtrim(number_format($latestCbt,1),'0'),'.').' / 30' : 'No CBT attempt' }}</span>
      @endif
    </td>
    <td>
      @if($latestCbtExam && (float) $latestCbtExam->theory_total > 0 && $latestAttempt && $latestAttempt->status !== 'objective')
        <input class="form-control form-control-sm mark" type="number" inputmode="decimal" step="0.5" min="0" max="{{ $latestCbtExam->theory_total }}"
          name="scores[{{ $s->id }}][cbt_theory]" value="{{ old('scores.'.$s->id.'.cbt_theory', $latestAttempt->theory_score !== null ? (float) $latestAttempt->theory_score : '') }}"
          aria-label="Theory mark for {{ $s->name }}" {{ $term->is_locked ? 'disabled' : '' }}>
        <small class="text-muted d-block text-center">{{ $latestTheory !== null ? rtrim(rtrim(number_format($latestTheory,1),'0'),'.').' / 40' : 'Not entered' }}</small>
      @else
        <span class="text-muted">{{ (float) ($latestCbtExam->theory_total ?? 0) > 0 ? 'No theory mark' : 'N/A' }}</span>
      @endif
    </td>
    <td><input class="form-control form-control-sm mark" type="number" inputmode="decimal" step="0.1" min="0" max="{{ $cfg['exam_max'] }}"
         name="scores[{{ $s->id }}][exam]" value="{{ old('scores.'.$s->id.'.exam', $sc && $sc->exam !== null ? (float)$sc->exam : ($latestExam !== null ? $latestExam : '')) }}" {{ $term->is_locked ? 'disabled' : '' }}></td>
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
window.setInterval(()=>{if(!dirty)window.location.reload();},30000);
</script>
@endif
@endsection
