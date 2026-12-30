@props([
  'options' => [],
  'selected' => null,
  'required' => false,
  'disabled' => false,
])

<select @error($attributes->get('id')) aria-invalid="true" aria-describedby="{{ $attributes->get('id') }}-error" @enderror {{ $disabled ? 'disabled' : '' }} {{ $required ? 'required' : '' }} {!! $attributes->merge(['class' => 'rounded-xs border border-gray-300 bg-white py-2 pl-3 pr-10 aria-[invalid=true]:border-red-700']) !!}>
  <option value="" disabled selected>{{ __('Select an option') }}</option>
  @foreach ($options as $value => $label)
    <option value="{{ $value }}" {{ old($attributes->get('name'), $selected) == $value ? 'selected' : '' }} >{{ $label }}</option>
  @endforeach
</select>
