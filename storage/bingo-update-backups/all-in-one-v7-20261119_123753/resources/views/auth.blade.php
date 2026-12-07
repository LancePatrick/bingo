@extends('layout')
@section('title', 'Sign In • Bingo Interactive')
@section('body-class', 'auth-page')
@section('content')
<main class="auth-layout">
  <section class="auth-promo">
    <a class="big-brand" href="/auth"><span class="brand-coin">✦</span><span>BINGO <small>INTERACTIVE</small></span></a>
    <div class="auth-promo-copy"><div class="overline">WELCOME TO THE GAME</div><h1>Your seat at the<br><em>winning stage.</em></h1><p>A new way to enjoy live Bingo — beautifully animated, simple to play, and synchronized to every draw.</p><div class="auth-features"><span>75 BALLS</span><span>LIVE ROUNDS</span><span>₱1 PER CARD</span></div></div>
    <div class="auth-decoration"><span class="auth-orb orb-one">B<br>11</span><span class="auth-orb orb-two">G<br>53</span><span class="auth-orb orb-three">O<br>68</span></div>
  </section>
  <section class="auth-panel"><div class="auth-panel-inner"><div class="auth-mobile-logo">✦ BINGO <span>INTERACTIVE</span></div><span class="small-kicker">YOUR ACCOUNT</span><h2>{{ request()->is('register')?'Create an account':'Welcome back' }}</h2><p class="muted">{{ request()->is('register')?'Join Bingo and start playing in the next round.':'Sign in to return to the Bingo stage.' }}</p>
  @if($errors->any())<div class="notice error">{{ $errors->first() }}</div>@endif
  <div class="auth-tabs"><a href="/auth" class="{{ !request()->is('register')?'active':'' }}">Sign In</a><a href="/register{{ request('invite')?'?invite='.urlencode(request('invite')):'' }}" class="{{ request()->is('register')?'active':'' }}">Register</a></div>
  @if(request()->is('register'))
  <form method="post" action="/register" class="auth-form">@csrf
    <input type="hidden" name="invite" value="{{ request('invite') }}">
    <label>Full name<input name="name" value="{{ old('name') }}" maxlength="100" autocomplete="name" required></label>
    <label>Email address<input name="email" value="{{ old('email') }}" type="email" autocomplete="email" required></label>
    <label>Password<input name="password" type="password" minlength="12" autocomplete="new-password" required><small>Use at least 12 characters.</small></label>
    <label>Confirm password<input name="password_confirmation" type="password" minlength="12" autocomplete="new-password" required></label>
    @if(request('invite') && $inviteInfo)
      <p class="invite-note">✓ Verified {{ $inviteInfo->role === 'agent' ? 'Level '.$inviteInfo->agent_level.' agent' : 'referred player' }} invitation from {{ $inviteInfo->creator_name }}</p>
    @elseif(request('invite'))
      <div class="notice error">This invitation has expired, been revoked, or reached its registration limit.</div>
    @endif
    <button class="main-button" @disabled(request('invite') && !$inviteInfo)>Create Account <span>→</span></button>
  </form>
  @else
  <form method="post" action="/login" class="auth-form">@csrf
    <label>Email address<input name="email" type="email" autocomplete="email" required></label>
    <label>Password<input name="password" type="password" autocomplete="current-password" required></label>
    <button class="main-button">Sign In <span>→</span></button>
  </form>
  @endif
  <p class="auth-foot">Secure accounts · Admin and agent accounts require authorized invitations or setup.</p></div></section>
</main>
@endsection
