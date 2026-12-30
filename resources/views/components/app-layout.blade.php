@props(['title' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' - '.config('app.name') : config('app.name') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @livewireStyles

    <style>[x-cloak] { display:none }</style>
  </head>
  <body class="font-sans font-normal text-base bg-gray-200 antialiased">

    {{ $slot }}

    @livewireScripts

    @stack('scripts')

  </body>
</html>
