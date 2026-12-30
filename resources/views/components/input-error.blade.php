@props(['for'])

@error($for)
  <p id="{{ $for }}-error" role="alert" {{ $attributes->merge(['class' => 'text-sm text-red-700']) }}>{{ $message }}</p>
@enderror
