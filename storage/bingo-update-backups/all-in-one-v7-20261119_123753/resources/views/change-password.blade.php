@extends('layout')
@section('title', 'Change Initial Password')
@section('body-class', 'auth-page')
@section('content')
<main class="password-layout"><section class="simple-panel"><div class="auth-mobile-logo">✦ BINGO <span>INTERACTIVE</span></div><h1>Secure your account</h1><p>Before using the system, update the initial administrator password.</p>@if($errors->any())<div class="notice error">{{ $errors->first() }}</div>@endif
<form method="post" action="/change-password" class="auth-form">@csrf<label>New password<input type="password" name="password" minlength="12" required></label><label>Confirm new password<input type="password" name="password_confirmation" minlength="12" required></label><button class="main-button">Update Password</button></form>
<form method="post" action="/logout">@csrf<button class="subtle-button">Sign out</button></form></section></main>
@endsection
