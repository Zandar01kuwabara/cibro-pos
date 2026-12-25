@extends('layouts.app')
@section('title', 'Staff Login — Cibro Arabicca Caffe')
@section('body')
<main class="login-page"><a class="brand login-brand" href="{{ route('home') }}"><span class="brand-mark">C</span><span>CIBRO <small>ARABICCA CAFFE</small></span></a><div class="login-card"><p class="eyebrow dark-eyebrow">INTERNAL ACCESS</p><h1>Good to see<br><em>you again.</em></h1><p>Masuk ke panel operasional Cibro.</p>
    @if($errors->any())<div class="alert alert-error">{{ $errors->first() }}</div>@endif
    <form method="POST" action="{{ route('login.store') }}">@csrf<label class="field-label">Username<input name="username" value="{{ old('username') }}" autocomplete="username" required autofocus></label><label class="field-label">Password<input type="password" name="password" autocomplete="current-password" required></label><button class="button button-green button-full" type="submit">Sign in <span>→</span></button></form>
    <a href="{{ route('home') }}" class="back-link login-back">← Back to Cibro</a>
</div><div class="login-foot">CIBRO ARABICCA CAFFE <span>·</span> STAFF PORTAL</div></main>
@endsection
