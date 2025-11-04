<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Prakas Grill</title>

  {{-- Kung Vite/Tailwind ka na, ok ito; kung hindi, i-comment mo at gumamit ng asset css mo --}}
  {{-- @vite(['resources/css/app.css','resources/js/app.js']) --}}

  {{-- Old CSS/JS mo (siguraduhing existing ang files na ’to) --}}
  <link rel="stylesheet" href="{{ asset('css/pos.css') }}">
  <script defer src="{{ asset('js/pos.js') }}"></script>
</head>
<body>
  @yield('content')
</body>
</html>
