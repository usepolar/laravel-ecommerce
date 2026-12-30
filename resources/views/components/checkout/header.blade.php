<header class="bg-gray-100 border-b border-gray-300">
  <div class="relative flex justify-center items-center h-12 md:h-16 max-w-xl lg:max-w-5xl mx-auto">
    <div x-show="! paid" class="absolute inset-y-0 left-0 ml-4 md:ml-8 flex items-center">
      <a href="{{ url(config('ecommerce.shop_path')) }}" class="flex items-center text-sm text-gray-600 hover:text-black">
        <x-ecommerce::icons.chevron-left class="w-4 h-4 mr-1 -ml-1" role="presentation" />
        @lang('Back')
      </a>
    </div>
    <a href="{{ url('/') }}" title="@lang('Home')">
      <x-ecommerce::application-logo class="h-8 lg:h-10 w-auto" />
    </a>
  </div>
</header>
