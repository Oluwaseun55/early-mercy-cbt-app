@extends('layouts.app')
@section('content')
<h3>Import students from CSV</h3>

{{-- Step 1: upload --}}
<div class="card card-body mb-4">
  <ol class="mb-3">
    <li>Download the template and fill it in Excel (columns: <b>name</b>, <b>class</b>).</li>
    <li>Save as <b>CSV</b> and upload it below.</li>
    <li>Check the preview, then confirm. Login IDs and passwords are created automatically.</li>
  </ol>
  <p class="mb-2"><a href="{{ route('admin.import.students.template') }}">Download template</a>.
     Classes that exist: {{ $classes->map(fn($c)=>trim($c->name.' '.$c->arm))->implode(', ') ?: 'none yet - add them on the Classes page' }}</p>
  <form method="post" action="{{ route('admin.import.students.preview') }}" enctype="multipart/form-data" class="d-flex gap-2 flex-wrap">
    @csrf
    <input class="form-control" style="max-width:360px" type="file" name="file" accept=".csv,.txt" required>
    <button class="btn btn-primary">Next: preview</button>
  </form>
</div>

{{-- Step 2: preview (only after upload) --}}
@if($rows !== null)
  <div class="alert {{ $validCount ? 'alert-info' : 'alert-warning' }}">
    {{ $validCount }} of {{ count($rows) }} rows are ready to import. Rows with a problem are skipped.
  </div>
  <div class="table-responsive">
  <table class="table table-sm align-middle">
    <tr><th>Line</th><th>Name</th><th>Class</th><th>Status</th></tr>
    @foreach($rows as $row)
      <tr class="{{ $row['problem'] ? 'table-danger' : '' }}">
        <td>{{ $row['line'] }}</td><td>{{ $row['name'] }}</td><td>{{ $row['class'] }}</td>
        <td>{{ $row['problem'] ?? 'OK' }}</td>
      </tr>
    @endforeach
  </table>
  </div>
  @if($validCount)
    <form method="post" action="{{ route('admin.import.students.confirm') }}">
      @csrf
      <button class="btn btn-primary">Confirm and import {{ $validCount }} students</button>
    </form>
  @endif
@endif
@endsection
