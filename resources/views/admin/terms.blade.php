@extends('layouts.app')
@section('content')
<h3 class="emc-page-title"><x-icon name="calendar" />Terms</h3>
<p class="text-muted">Teachers always record marks in the CURRENT term. Lock a term after results are approved so nobody can change marks.</p>
<form method="post" action="{{ route('admin.terms.store') }}" class="card card-body mb-4">@csrf
  <div class="row g-2">
    <div class="col-md-3"><input class="form-control" name="session" placeholder="Session e.g. 2026/2027" pattern="\d{4}/\d{4}" required></div>
    <div class="col-md-3"><select class="form-select" name="name"><option>First Term</option><option>Second Term</option><option>Third Term</option></select></div>
    <div class="col-md-3"><input class="form-control" type="number" name="days_opened" min="1" max="366" placeholder="Days school opened"></div>
    <div class="col-md-3"><button class="btn btn-primary emc-icon-button"><x-icon name="plus" />Add term</button></div>
  </div>
</form>
<table class="table align-middle">
  <tr><th>Term</th><th>Days opened / Next term begins / ends</th><th>Status</th><th></th></tr>
  @foreach($items as $t)
  <tr><td>{{ $t->label() }}</td>
    <td><form class="d-flex gap-1 flex-wrap" method="post" action="{{ route('admin.terms.days',$t) }}">@csrf
      <input class="form-control form-control-sm" style="width:80px" type="number" name="days_opened" value="{{ $t->days_opened }}" placeholder="Days">
      <input class="form-control form-control-sm" style="width:140px" type="date" name="next_term_begins" value="{{ optional($t->next_term_begins)->format('Y-m-d') }}" title="Next term begins">
      <input class="form-control form-control-sm" style="width:140px" type="date" name="next_term_ends" value="{{ optional($t->next_term_ends)->format('Y-m-d') }}" title="Next term ends">
      <button class="btn btn-sm btn-outline-secondary emc-icon-button"><x-icon name="check-circle" />Save</button></form></td>
    <td>@if($t->is_current)<span class="badge bg-success">Current</span>@endif @if($t->is_locked)<span class="badge bg-dark">Locked</span>@endif</td>
    <td class="text-nowrap">
      @unless($t->is_current)<form class="d-inline" method="post" action="{{ route('admin.terms.current',$t) }}">@csrf<button class="btn btn-sm btn-primary emc-icon-button"><x-icon name="check-circle" />Make current</button></form>@endunless
      <form class="d-inline" method="post" action="{{ route('admin.terms.lock',$t) }}">@csrf<button class="btn btn-sm btn-outline-secondary emc-icon-button"><x-icon name="lock" />{{ $t->is_locked ? 'Unlock' : 'Lock' }}</button></form>
    </td></tr>
  @endforeach
</table>
@endsection
