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
  <!-- BINGO_ORIENTATION_V1526 -->
  <link rel="stylesheet" href="{{ asset('assets/bingo-orientation-v1526.css') }}?v=15_27">
  <!-- BINGO_LEGACY_VOICE_OFF_V1527 -->
  <link rel="stylesheet" href="{{ asset('assets/bingo-legacy-voice-v1527.css') }}?v=15_27">
  <!-- BINGO_V15_28_MOBILE_OPTIMIZATION -->
  <link rel="stylesheet" href="{{ asset('assets/bingo-mobile-tune-v1528.css') }}?v=15_28">
  <!-- BINGO_V15_30_COMPACT_DRAWN_BALL -->
  <link rel="stylesheet" href="{{ asset('assets/bingo-drawn-ball-v1530.css') }}?v=15_30">
  <link rel="stylesheet" href="{{ asset('assets/bingo-v1531-ui.css') }}?v=1531">
  @if(request()->is('my-bets'))
  <link rel="stylesheet" href="{{ asset('assets/bingo-v1532b-history.css') }}?v=1532b">
  @endif
</head>
<body class="@yield('body-class', 'app-page')">
  @yield('content')
  <script src="{{ asset('assets/bingo-orientation-v1526.js') }}?v=15_27" defer></script>
  @auth
  <script defer src="{{ asset('assets/bingo-v1531-notices.js') }}?v=1531" data-role="{{ auth()->user()->role }}"></script>
  @endauth
  @if(request()->is('my-bets'))
  <script defer src="{{ asset('assets/bingo-v1532b-history.js') }}?v=1532b"></script>
  @endif
</body>
</html>
