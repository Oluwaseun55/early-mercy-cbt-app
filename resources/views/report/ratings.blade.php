@extends('layouts.app')
@section('content')
<h3>Ratings: {{ $student->name }}</h3>
<p class="text-muted">{{ $class->label() }} &middot; {{ $term->label() }}. Choose a rating for each trait ({{ collect($cfg['rating_scale'])->map(fn($l,$n)=>$n.' = '.$l)->implode(', ') }}).</p>
<form method="post" action="{{ route($who.'.ratings.save',$student) }}">@csrf
  <input type="hidden" name="term_id" value="{{ $term->id }}">
  @foreach($cfg['traits'] as $group=>$items)
  <div class="card card-body mb-3"><h5>{{ $group }}</h5>
    @foreach($items as $key=>$label)
    <div class="d-flex align-items-center justify-content-between border-bottom py-1 flex-wrap">
      <div style="min-width:220px">{{ $label }}</div>
      <div>@foreach($cfg['rating_scale'] as $n=>$name)
        <label class="me-3"><input type="radio" name="ratings[{{ $key }}]" value="{{ $n }}" @checked(($ratings[$key] ?? null)==$n) {{ $term->is_locked ? 'disabled' : '' }}> {{ $n }}</label>
      @endforeach</div>
    </div>
    @endforeach
  </div>
  @endforeach
  @unless($term->is_locked)<button class="btn btn-primary">Save ratings</button>@endunless
  <a class="ms-2" href="{{ route($who.'.remarks',['class_id'=>$class->id,'term_id'=>$term->id]) }}">Back</a>
</form>
@endsection
