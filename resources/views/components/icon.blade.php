@props(['name'])
<svg {{ $attributes->class(['emc-icon']) }} aria-hidden="true" focusable="false">
  <use href="{{ asset('images/icons.svg') }}#icon-{{ $name }}"></use>
</svg>
