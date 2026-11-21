{{-- ===================================================================================
     EARLY MERCY COLLEGE - TERMINAL REPORT CARD  (A4 portrait)
     Page 1 = results, attendance, ratings, comments.   Page 2 = school bills (optional).
     Print with the browser: Print > "Save as PDF" (works fully offline).
     All numbers and wording come from config/school.php and the database.
     =================================================================================== --}}
@php
  // Small formatting helpers
  $fmt   = fn($n) => rtrim(rtrim(number_format((float)$n, 1), '0'), '.');   // 85.0 -> 85, 72.5 -> 72.5
  $money = fn($n) => '&#8358;' . number_format((float)$n, 2);
  $parts = $cfg['parts'];                                                   // CA columns from config
  $caMax = collect($parts)->sum('max');                                     // e.g. 30
  $bands = $cfg['bands'];
@endphp
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Report cards - {{ $class->label() }} - {{ $term->label() }}</title>
<link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
<link rel="stylesheet" href="{{ asset('css/theme.css') }}">
@vite('resources/js/app.js')
<style>
  body{background:#e9ecea!important;font-size:9.5pt;color:#111;font-family:Arial,Helvetica,'Liberation Sans',sans-serif!important;}
  .page{box-sizing:border-box;width:min(210mm,calc(100vw - 24px));min-height:297mm;margin:12px auto;padding:9mm 10mm;background:#fff;border:3px solid var(--emc-red);position:relative;page-break-after:always;break-after:page;box-shadow:0 2px 10px rgba(0,0,0,.15);}
  .page:last-of-type{page-break-after:auto;}
  /* Header */
  .head{display:flex;align-items:center;gap:12px;border-bottom:4px solid var(--emc-green);padding-bottom:6px;margin-bottom:6px;}
  .head img{height:74px;}
  .head h1{margin:0;color:var(--emc-red);font-weight:800;font-size:20pt;line-height:1;}
  .head .motto{color:var(--emc-green);font-weight:700;font-size:8pt;letter-spacing:.08em;text-transform:uppercase;}
  .title{background:var(--emc-red);color:#fff;text-align:center;font-weight:700;letter-spacing:.06em;padding:3px 0;margin-bottom:6px;font-size:10pt;}
  /* Student information grid */
  .info{display:grid;grid-template-columns:1.3fr 1fr 1fr;gap:2px 14px;border:1px solid #bbb;padding:5px 8px;margin-bottom:6px;font-size:9pt;}
  .info b{color:var(--emc-red);} .info div{white-space:nowrap;}
  /* Tables */
  table.t{width:100%;border-collapse:collapse;}
  table.t th,table.t td{border:1px solid #777;padding:1px 4px;text-align:center;font-size:8.5pt;line-height:1.25;}
  table.t th{background:var(--emc-green);color:#fff;font-weight:600;}
  table.t td.l,table.t th.l{text-align:left;}
  table.t tr.alt td{background:#f4f8f4;}
  .tch{display:block;color:#777;font-size:6.5pt;line-height:1;}
  .g{font-weight:700;} .g.f{color:#c00;}
  .low{color:#c00;font-weight:700;}
  .two{display:grid;grid-template-columns:1.25fr 1fr;gap:8px;margin-top:6px;}
  .box{border:1px solid #777;padding:4px 6px;font-size:8.5pt;}
  .box h6{margin:0 0 3px;color:#fff;background:var(--emc-red);padding:2px 6px;font-size:8.5pt;font-weight:700;}
  .comment{border-bottom:1px dotted #555;min-height:15px;font-style:italic;}
  .sig{margin-top:2px;font-size:8pt;color:#333;}
  .prov{background:#fff3cd;border:1px solid #e0c36a;padding:2px 6px;font-size:8pt;margin:4px 0;}
  .foot{text-align:center;font-size:7pt;color:#888;margin-top:5px;}
  .stamp{display:inline-block;border:2px solid var(--emc-green);color:var(--emc-green);font-weight:800;padding:1px 8px;border-radius:4px;letter-spacing:.06em;}
  .stamp.bad{border-color:#c00;color:#c00;}
  @media print{
    body{background:#fff!important;} .no-print{display:none!important;}
    .page{margin:0;box-shadow:none;width:auto;min-height:0;height:277mm;padding:6mm 8mm;}
    @page{size:A4 portrait;margin:6mm;}
  }
  @media screen and (max-width:760px){
    .page{min-height:0;padding:5mm;}
    .info{grid-template-columns:1fr 1fr;}
    .two{grid-template-columns:1fr;}
    .head h1{font-size:15pt;}
    table.t th,table.t td{font-size:7.5pt;}
  }
</style></head><body>

@php
  $cardCount = $only ? 1 : $students->count();
  $resultsRoute = session('admin_id') ? 'admin.broadsheet' : 'teacher.broadsheet';
  $backUrl = route($resultsRoute, ['class_id' => $class->id, 'term_id' => $term->id]);
@endphp
<div class="no-print container py-3">
  <div data-react-page="report-cards" data-props="{{ json_encode(['total' => $cardCount, 'backUrl' => $backUrl, 'iconSprite' => asset('images/icons.svg')], JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_HEX_TAG) }}"></div>
</div>

@foreach($students as $s)
  @continue($only && $only != $s->id)
  @php
    $row = $result['rows'][$s->id];
    $rem = $remarks[$s->id] ?? null;
    $present = $rem->days_present ?? null;
    $opened  = $term->days_opened;
    $absent  = ($present !== null && $opened) ? max($opened - $present, 0) : null;
    $ratings = $rem->ratings ?? [];
  @endphp

  {{-- ============================ PAGE 1: RESULTS ============================ --}}
  <div class="page" data-report-card data-student-key="{{ $s->id }}" data-search="{{ \Illuminate\Support\Str::lower($s->name . ' ' . $s->admission_no) }}">
    <div class="head">
      <img src="{{ asset('images/logo.svg') }}" alt="">
      <div><h1>Early Mercy College</h1><div class="motto">The Sure Mercies of David &middot; Ibadan</div></div>
    </div>
    <h2 class="title">STUDENT'S TERMINAL REPORT &mdash; {{ strtoupper($term->name) }}, {{ $term->session }} SESSION</h2>

    <div class="info">
      <div><b>Name:</b> {{ $s->name }}</div>
      <div><b>Class:</b> {{ $class->label() }}</div>
      <div><b>Login ID:</b> {{ $s->admission_no }}</div>
      <div><b>No. of times school opened:</b> {{ $opened ?? '-' }}</div>
      <div><b>No. of times present:</b> {{ $present ?? '-' }}</div>
      <div><b>No. of times absent:</b> {{ $absent ?? '-' }}</div>
      <div><b>Next term begins:</b> {{ $term->next_term_begins ? $term->next_term_begins->format('j M Y') : '-' }}</div>
      <div><b>Next term ends:</b> {{ $term->next_term_ends ? $term->next_term_ends->format('j M Y') : '-' }}</div>
      <div>@if($cfg['show_position'])<b>Position:</b> {{ $row['position'] ? \App\Support\Report::ordinal($row['position']).' of '.$result['ranked'] : '-' }}@endif</div>
    </div>

    {{-- Subjects table --}}
    <table class="t">
      <caption class="visually-hidden">{{ $s->name }}'s subject results for {{ $term->label() }}</caption>
      <tr>
        <th scope="col" class="l" style="width:26%">Subject</th>
        @foreach($parts as $p)<th scope="col">{{ $p['label'] }}<br><small>{{ $p['max'] }}</small></th>@endforeach
        <th scope="col">CA<br><small>{{ $caMax }}</small></th><th scope="col">Exam<br><small>{{ $cfg['exam_max'] }}</small></th><th scope="col">Total<br><small>100</small></th>
        <th scope="col">Grade</th><th scope="col">Remark</th><th scope="col">Class Avg</th>
      </tr>
      @foreach($subjects as $subId=>$name)
        @php $c = $row['subjects'][$subId]; $st = $result['stats'][$subId]; @endphp
        <tr class="{{ $loop->even ? 'alt' : '' }}">
          <td class="l">{{ $name }}@if(!empty($teachers[$subId]))<span class="tch">{{ $teachers[$subId] }}</span>@endif</td>
          @if($c)
            @foreach($parts as $p)<td>{{ $c[$p['key']] !== null ? $fmt($c[$p['key']]) : '-' }}</td>@endforeach
            <td>{{ $c['ca'] !== null ? $fmt($c['ca']) : '-' }}</td>
            <td>{{ $c['exam'] !== null ? $fmt($c['exam']) : '-' }}</td>
            <td class="g">{{ $fmt($c['total']) }}</td>
            <td class="g {{ str_starts_with($c['grade'],'F') ? 'f' : '' }}">{{ $c['grade'] }}</td>
            <td>{{ $c['remark'] }}</td>
          @else
            @foreach($parts as $p)<td>-</td>@endforeach<td>-</td><td>-</td><td>-</td><td>-</td><td>Awaiting</td>
          @endif
          <td>{{ $st ? $fmt($st['avg']) : '-' }}</td>
        </tr>
      @endforeach
      <tr><td class="l g" colspan="{{ count($parts) + 3 }}">TOTAL SCORE (out of {{ count($subjects) * 100 }})</td><td class="g">{{ $row['count'] ? $fmt($row['grand']) : '-' }}</td><td colspan="3" class="g">AVERAGE: {{ $row['average'] ?? '-' }}%</td></tr>
    </table>
    @unless($row['complete'])
      <div class="prov"><b>Provisional:</b> still awaiting {{ implode(', ', $row['pending']) }}.</div>
    @endunless

    {{-- Ratings (left) + keys (right) --}}
    <div class="two">
      <div class="box">
        <h6>AFFECTIVE / PSYCHOMOTOR ASSESSMENT</h6>
        <table class="t">
          <tr><th class="l">Trait</th>@foreach($cfg['rating_scale'] as $n=>$nm)<th style="width:7%">{{ $n }}</th>@endforeach</tr>
          @foreach($cfg['traits'] as $group=>$items)
            <tr><td class="l g" colspan="{{ count($cfg['rating_scale']) + 1 }}" style="background:#eef3ee">{{ $group }}</td></tr>
            @foreach($items as $key=>$label)
              <tr><td class="l">{{ $label }}</td>@foreach($cfg['rating_scale'] as $n=>$nm)<td>{{ ($ratings[$key] ?? null) == $n ? '✔' : '' }}</td>@endforeach</tr>
            @endforeach
          @endforeach
        </table>
        <div class="mt-1" style="font-size:7.5pt">Rating: {{ collect($cfg['rating_scale'])->map(fn($l,$n)=>"$n = $l")->implode(' · ') }}</div>
      </div>

      <div>
        <div class="box mb-2">
          <h6>KEY TO RATING (GRADES)</h6>
          <table class="t">
            <tr><th>Marks</th><th>Grade</th><th>Remark</th></tr>
            @foreach($bands as $i=>[$min,$g,$remark])
              <tr><td>{{ $min }} - {{ $i==0 ? 100 : $bands[$i-1][0]-1 }}</td><td class="g">{{ $g }}</td><td>{{ $remark }}</td></tr>
            @endforeach
          </table>
        </div>
        <div class="box">
          <h6>SUMMARY</h6>
          <div>Subjects offered: <b>{{ count($subjects) }}</b> &nbsp; Done: <b>{{ $row['count'] }}</b></div>
          <div>Number in class: <b>{{ $students->count() }}</b></div>
          @if($rem && $rem->promotion)
            <div class="mt-1 text-center"><span class="stamp {{ str_contains($rem->promotion,'repeat') ? 'bad' : '' }}">{{ strtoupper($rem->promotion) }}</span></div>
          @endif
        </div>
      </div>
    </div>

    {{-- Comments --}}
    <div class="box mt-2">
      <b>Class Teacher's Comment:</b> <div class="comment">{{ $rem->class_teacher_comment ?? '' }}</div>
      <div class="sig">Name: {{ optional($class->classTeacher)->name ?? '________________' }} &nbsp;&nbsp; Signature &amp; Date: ____________________</div>
      <div class="mt-2"><b>Principal's Comment:</b></div><div class="comment">{{ $rem->head_comment ?? '' }}</div>
      <div class="sig">Signature &amp; Date: ____________________</div>
    </div>
    <div class="foot">Early Mercy College &middot; {{ $s->name }} &middot; {{ $class->label() }} &middot; {{ $term->label() }}</div>
  </div>

  {{-- ============================ PAGE 2: SCHOOL BILLS ============================ --}}
  @if($bills)
  @php
    $subTotal = array_sum($fees);                       // sum of the class fees for this term
    $outstanding = (float) ($rem->outstanding_fees ?? 0);
  @endphp
  <div class="page" data-report-card data-student-key="{{ $s->id }}" data-search="{{ \Illuminate\Support\Str::lower($s->name . ' ' . $s->admission_no) }}">
    <div class="head">
      <img src="{{ asset('images/logo.svg') }}" alt="">
      <div><h1>Early Mercy College</h1><div class="motto">The Sure Mercies of David &middot; Ibadan</div></div>
    </div>
    <div class="title">SCHOOL BILLS</div>
    <div class="info" style="grid-template-columns:1fr 1fr">
      <div><b>To Mr &amp; Mrs:</b> {{ $s->name }}'s Parent/Guardian</div><div><b>Class:</b> {{ $class->label() }}</div>
      <div><b>Fee for the:</b> {{ $term->name }}</div><div><b>Session:</b> {{ $term->session }}</div>
    </div>
    @if($term->next_term_begins)<p class="mb-2"><b>Next term begins:</b> {{ $term->next_term_begins->format('l, jS F, Y') }}</p>@endif

    <table class="t" style="max-width:520px;margin:0 auto">
      <tr><th class="l">Description</th><th style="width:160px">Amount</th></tr>
      @foreach($cfg['bill_items'] as $item)
        <tr><td class="l">{{ $item }}</td><td style="text-align:right">{!! isset($fees[$item]) ? $money($fees[$item]) : '' !!}</td></tr>
      @endforeach
      <tr><td class="l g">SUB TOTAL</td><td class="g" style="text-align:right">{!! $money($subTotal) !!}</td></tr>
      <tr><td class="l g">OUTSTANDING FEES</td><td class="g" style="text-align:right">{!! $money($outstanding) !!}</td></tr>
      <tr><td class="l g" style="background:#f0f0f0">GRAND TOTAL</td><td class="g" style="text-align:right;background:#f0f0f0">{!! $money($subTotal + $outstanding) !!}</td></tr>
    </table>

    <div class="box" style="margin-top:24px">
      <b>ACKNOWLEDGMENT:</b> I, Parent/Guardian of <b>{{ $s->name }}</b>, hereby acknowledge the receipt of the just concluded terminal
      examination results and bills for next term. Payment shall be made as directed. Thanks and God bless.
      <div class="mt-4">Parent's/Guardian's Signature: ______________________________ &nbsp;&nbsp; Date: ________________</div>
    </div>
    <div class="foot">Early Mercy College &middot; School bills &middot; {{ $s->name }}</div>
  </div>
  @endif
@endforeach
</body></html>
