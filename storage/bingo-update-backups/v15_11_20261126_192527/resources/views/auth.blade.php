@extends('layout')
@section('title', 'Sign In • Bingo Interactive')
@section('body-class', 'auth-page')
@section('content')
<main class="auth-layout">
  <section class="auth-promo">
    <a class="big-brand" href="/auth"><span class="brand-coin">✦</span><span>BINGO <small>INTERACTIVE</small></span></a>
    <div class="auth-promo-copy"><div class="overline">WELCOME TO BINGO INTERACTIVE</div><h1>Your seat at the<br><em>winning stage.</em></h1><p>Secure accounts for players, agents and company operations.</p><div class="auth-features"><span>75 BALLS</span><span>LIVE ROUNDS</span><span>₱1 PER CARD</span></div></div>
    <div class="auth-decoration"><span class="auth-orb orb-one">B<br>11</span><span class="auth-orb orb-two">G<br>53</span><span class="auth-orb orb-three">O<br>68</span></div>
  </section>
  <section class="auth-panel">
    <div class="auth-panel-inner">
      <div class="auth-mobile-logo">✦ BINGO <span>INTERACTIVE</span></div>
      <span class="small-kicker">YOUR ACCOUNT</span>
      <h2>{{ request()->is('register') ? 'Create an account' : 'Welcome back' }}</h2>
      @if(request()->is('register'))
        @if(request()->filled('ref'))
          <p class="muted">Registration through a permanent sponsor referral.</p>
        @elseif(request()->filled('invite'))
          <p class="muted">Registration through an existing secure invitation.</p>
        @else
          <p class="muted">Direct registration creates a player account.</p>
        @endif
      @else
        <p class="muted">Sign in to continue to your role-specific portal.</p>
      @endif
      @if($errors->any())<div class="notice error" role="alert">{{ $errors->first() }}</div>@endif
      <div class="auth-tabs">
        <a href="/auth" class="{{ !request()->is('register') ? 'active' : '' }}">Sign In</a>
        <a href="{{ request()->is('register') ? request()->fullUrl() : url('/register') }}" class="{{ request()->is('register') ? 'active' : '' }}">Register</a>
      </div>
      @if(request()->is('register'))
        <form method="post" action="{{ request()->fullUrl() }}" class="auth-form">
          @csrf
          @if(request()->filled('ref'))
            <input type="hidden" name="ref" value="{{ request('ref') }}">
            <input type="hidden" name="account" value="{{ request('account', 'player') }}">
          @elseif(request()->filled('invite'))
            <input type="hidden" name="invite" value="{{ request('invite') }}">
          @endif
          @if(request()->filled('ref'))
            @if($referralInfo)
              <p class="invite-note">✓ {{ $referralInfo->role === 'agent' ? 'Agent Level '.$referralInfo->agent_level : 'Player' }} registration through {{ $referralInfo->creator_name }}</p>
            @else
              <div class="notice error">This referral is invalid or the requested agent level is unavailable.</div>
            @endif
          @elseif(request()->filled('invite'))
            @if($inviteInfo)
              <p class="invite-note">✓ {{ $inviteInfo->role === 'agent' ? 'Agent Level '.$inviteInfo->agent_level : 'Player' }} invitation from {{ $inviteInfo->creator_name }}</p>
            @else
              <div class="notice error">This invitation has expired, been revoked, or reached its registration limit.</div>
            @endif
          @endif
          <div class="auth-name-row"><label>First name<input name="first_name" value="{{ old('first_name') }}" maxlength="100" autocomplete="given-name" required></label><label>Last name<input name="last_name" value="{{ old('last_name') }}" maxlength="100" autocomplete="family-name" required></label></div>
          <label>Email address<input name="email" value="{{ old('email') }}" type="email" autocomplete="email" required></label>
          <label>Password<input name="password" type="password" minlength="12" autocomplete="new-password" required><small>Use at least 12 characters.</small></label>
          <label>Confirm password<input name="password_confirmation" type="password" minlength="12" autocomplete="new-password" required></label>
          <button class="main-button" @disabled((request()->filled('ref') && !$referralInfo) || (request()->filled('invite') && !$inviteInfo))>Create Account <span>→</span></button>
        </form>
      @else
        <form method="post" action="/login" class="auth-form">
          @csrf
          <label>Email address<input name="email" type="email" autocomplete="email" required></label>
          <label>Password<input name="password" type="password" autocomplete="current-password" required></label>
          <button class="main-button">Sign In <span>→</span></button>
        </form>
      @endif
      <p class="auth-foot">Agents register through authorized company or agent referral links. Players may register directly.</p>
    </div>
  </section>
</main>
@endsection
