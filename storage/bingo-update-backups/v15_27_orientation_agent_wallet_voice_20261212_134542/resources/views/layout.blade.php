<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#081641">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'Bingo Interactive')</title>
  <link rel="stylesheet" href="{{ asset('assets/bingo.css') }}?v=14_0">
  <link rel="stylesheet" href="{{ asset('assets/bingo-refine-v14.css') }}?v=14_0">
</head>
<body class="@yield('body-class', 'app-page')">
  @yield('content')
</body>
</html>
