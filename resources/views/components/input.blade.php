@props(['required' => false, 'disabled' => false])

<input @error($attributes->get('id')) aria-invalid="true" aria-describedby="{{ $attributes->get('id') }}-error" @enderror {{ $disabled ? 'disabled' : '' }} {{ $required ? 'required' : '' }} {!! $attributes->merge(['class' => 'rounded-xs border border-gray-300 bg-white px-3 py-2 aria-[invalid=true]:border-red-700']) !!}>
