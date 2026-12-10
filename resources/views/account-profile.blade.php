@extends('layout')
@section('title', 'My Account • Bingo Interactive')
@section('body-class', 'portal-page')
@section('content')
@php
    $isPlayer = $account->role === 'player';
    $first = trim((string) ($account->first_name ?? ''));
    $last = trim((string) ($account->last_name ?? ''));
    if ($first === '') {
        $parts = preg_split('/\s+/', trim((string) $account->name), 2);
        $first = $parts[0] ?? '';
        if ($last === '') $last = $parts[1] ?? '';
    }
@endphp
<style>
    .account-settings-page{max-width:1150px;margin:0 auto;padding:0 20px 50px}
    .account-settings-page .account-top{display:flex;align-items:center;justify-content:space-between;gap:18px;padding:26px 0 18px;border-bottom:1px solid #e0e8f2;flex-wrap:wrap}
    .account-settings-page .account-brand{font-size:20px;font-weight:850;color:#163064;text-decoration:none;letter-spacing:.3px}
    .account-settings-page .account-brand span{color:#ddaa38}
    .account-settings-page .account-nav{display:flex;gap:10px;align-items:center;flex-wrap:wrap}
    .account-settings-page .account-nav a{color:#18345e;text-decoration:none;border:1px solid #d9e3ef;border-radius:10px;padding:9px 14px;font-weight:700;font-size:13px;background:#fff}
    .account-settings-page .account-title{padding:27px 0 14px;color:#18345e}
    .account-settings-page .account-title span{font-size:11px;letter-spacing:2px;font-weight:800;color:#71839b}
    .account-settings-page .account-title h1{font-size:clamp(26px,4vw,36px);margin:9px 0 6px;color:#112a53}
    .account-settings-page .account-title p{color:#60748e;max-width:690px;margin:0}
    .account-settings-page .account-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:20px;align-items:start}
    .account-settings-page .account-panel{background:#fff;border:1px solid #dbe5f0;box-shadow:0 10px 32px rgba(15,35,72,.05);border-radius:18px;padding:25px}
    .account-settings-page .account-panel h2{font-size:21px;color:#18345e;margin:0 0 8px}
    .account-settings-page .account-panel p{color:#63758d;font-size:13px;line-height:1.6;margin:0 0 23px}
    .account-settings-page .account-field{display:block;font-size:13px;font-weight:800;color:#2c4567;margin:0 0 16px}
    .account-settings-page .account-field input{display:block;width:100%;box-sizing:border-box;border:1px solid #cddaea;background:#fcfdff;color:#18345e;border-radius:11px;padding:13px 14px;min-height:44px;margin-top:7px;font:inherit;font-weight:500}
    .account-settings-page .account-field input:focus{outline:2px solid #9dc4fa;border-color:#457bce}
    .account-settings-page .account-field .account-invalid{color:#a52a33;font-size:12px;margin-top:5px;display:block;font-weight:500}
    .account-settings-page .account-primary{background:#184f9e;border:0;border-radius:11px;min-height:45px;padding:12px 18px;color:white;font-size:14px;font-weight:800;cursor:pointer}
    .account-settings-page .account-primary:hover{background:#123e7d}
    .account-settings-page .account-notice{border-radius:10px;margin:0 0 15px;padding:13px 15px;color:#195333;background:#e9f7ee;border:1px solid #b5e7c8;font-weight:700}
    .account-settings-page .account-notice.error{color:#822c32;background:#fff0f0;border-color:#f0c3c3}
    .account-settings-page .account-foot{margin-top:20px;font-size:12px;color:#6d8197}
    @media(max-width:750px){.account-settings-page .account-grid{grid-template-columns:1fr}.account-settings-page .account-panel{padding:18px}}
</style>
<main class="account-settings-page">
    <header class="account-top">
        <a class="account-brand" href="{{ $isPlayer ? url('/') : route('dashboard') }}"><span>✦</span> BINGO INTERACTIVE</a>
        <nav class="account-nav" aria-label="Account navigation">
            <a href="{{ $isPlayer ? url('/') : route('dashboard') }}">{{ $isPlayer ? 'Back to Game' : 'Back to Dashboard' }}</a>
            @if($isPlayer)<a href="{{ url('/wallet') }}">My Wallet</a>@endif
        </nav>
    </header>
    <div class="account-title"><span>MY ACCOUNT</span><h1>Account Settings</h1><p>Update your profile details or change your password. These changes affect only your own account.</p></div>
    <div class="account-grid">
        <section class="account-panel" aria-labelledby="profile-heading">
            <h2 id="profile-heading">Personal Information</h2>
            <p>Update the name and email address shown on your account. Enter your current password to save.</p>
            @if(session('profile_updated'))<div class="account-notice" role="status">{{ session('profile_updated') }}</div>@endif
            @if($errors->has('first_name') || $errors->has('last_name') || $errors->has('email') || $errors->has('profile_current_password'))
                <div class="account-notice error" role="alert">Please check the highlighted profile fields.</div>
            @endif
            <form action="{{ route('account.profile.info') }}" method="post" autocomplete="on">
                @csrf
                <label class="account-field">First Name
                    <input type="text" name="first_name" maxlength="100" required autocomplete="given-name" value="{{ old('first_name', $first) }}">
                    @error('first_name')<span class="account-invalid">{{ $message }}</span>@enderror
                </label>
                <label class="account-field">Last Name
                    <input type="text" name="last_name" maxlength="100" autocomplete="family-name" value="{{ old('last_name', $last) }}">
                    @error('last_name')<span class="account-invalid">{{ $message }}</span>@enderror
                </label>
                <label class="account-field">Email Address
                    <input type="email" name="email" maxlength="255" required autocomplete="email" value="{{ old('email', $account->email) }}">
                    @error('email')<span class="account-invalid">{{ $message }}</span>@enderror
                </label>
                <label class="account-field">Current Password
                    <input type="password" name="profile_current_password" required autocomplete="current-password">
                    @error('profile_current_password')<span class="account-invalid">{{ $message }}</span>@enderror
                </label>
                <button class="account-primary" type="submit">Save Profile</button>
            </form>
        </section>
        <section class="account-panel" aria-labelledby="password-heading">
            <h2 id="password-heading">Change Password</h2>
            <p>Keep your account secure with a unique password of at least 12 characters.</p>
            @if(session('password_updated'))<div class="account-notice" role="status">{{ session('password_updated') }}</div>@endif
            @if($errors->has('password') || $errors->has('password_confirmation') || $errors->has('password_current_password'))
                <div class="account-notice error" role="alert">Please check the password fields below.</div>
            @endif
            <form action="{{ route('account.profile.password') }}" method="post" autocomplete="on">
                @csrf
                <label class="account-field">Current Password
                    <input type="password" name="password_current_password" required autocomplete="current-password">
                    @error('password_current_password')<span class="account-invalid">{{ $message }}</span>@enderror
                </label>
                <label class="account-field">New Password
                    <input type="password" name="password" minlength="12" required autocomplete="new-password">
                    @error('password')<span class="account-invalid">{{ $message }}</span>@enderror
                </label>
                <label class="account-field">Confirm New Password
                    <input type="password" name="password_confirmation" minlength="12" required autocomplete="new-password">
                    @error('password_confirmation')<span class="account-invalid">{{ $message }}</span>@enderror
                </label>
                <button class="account-primary" type="submit">Change Password</button>
            </form>
        </section>
    </div>
    <div class="account-foot">Your role, balance, referral hierarchy, commissions and game records cannot be changed here.</div>
</main>
@endsection
