@if ($url = config('ecommerce.checkout.terms_url'))
  <p {{ $attributes->merge(['class' => 'text-xs text-gray-600']) }}>
    @lang('By paying, you accept the conditions of sale.')
    <a href="{{ url($url) }}" target="_blank" class="underline">@lang('Read them')</a>
  </p>
@endif
