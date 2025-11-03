<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Prakas Grill POS</title>
  <link rel="stylesheet" href="{{ asset('css/pos.css') }}">
</head>
<body>
  @yield('content')
  <script src="{{ asset('js/pos.js') }}"></script>
</body>
</html>
