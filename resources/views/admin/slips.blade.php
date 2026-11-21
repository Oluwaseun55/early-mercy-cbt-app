@extends('layouts.app')
@section('content')
{{-- Printable login slips: 2 per row on paper, cut along the border --}}
<style>
  .slip{border:2px dashed #999;border-radius:8px;padding:12px;background:#fff;break-inside:avoid;}
  .slip img{height:42px;}
  @media print{ .emc-navbar,.no-print,.alert{display:none!important} body{background:#fff!important} }
</style>
<div class="no-print d-flex justify-content-between align-items-center mb-3">
  <h3>Student login slips</h3>
  <button class="btn btn-primary" onclick="window.print()">Print slips</button>
</div>
@if(!$slips)
  <div class="alert alert-warning">No slips to show. Slips appear right after an import (for security the passwords are not stored in readable form).</div>
@else
  <div class="alert alert-warning no-print">Print or save these now. The passwords cannot be shown again; you can only reset a password later.</div>
  <div class="row g-3">
    @foreach($slips as $s)
      <div class="col-6"><div class="slip">
        <div class="d-flex align-items-center gap-2 mb-1"><img src="{{ asset('images/logo.svg') }}" alt=""><b>Early Mercy College CBT</b></div>
        <div>{{ $s['name'] }} &mdash; {{ $s['class'] }}</div>
        <div>Login ID: <b>{{ $s['id'] }}</b></div>
        <div>Password: <b>{{ $s['password'] }}</b></div>
      </div></div>
    @endforeach
  </div>
@endif
@endsection
