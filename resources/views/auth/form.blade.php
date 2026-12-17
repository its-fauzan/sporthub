@extends('layouts.app')
@section('title',match($mode){'login'=>'Masuk','register'=>'Daftar','forgot'=>'Lupa Password',default=>'Reset Password'})
@section('content')
<div class="panel mx-auto max-w-md">
    <h1 class="mb-6 text-2xl font-bold text-primary">@yield('title')</h1>
    <form class="space-y-4" method="POST" action="{{ route(match($mode){'login'=>'login.store','register'=>'register.store','forgot'=>'password.email',default=>'password.update'}) }}">
        @csrf
        @if($mode==='reset')<input type="hidden" name="token" value="{{ $token }}">@endif
        @if($mode==='register')
            <label class="block">Nama<input class="field mt-1" name="name" required value="{{ old('name') }}"></label>
            <label class="block">Nomor telepon<input class="field mt-1" name="phone" maxlength="20" value="{{ old('phone') }}"></label>
        @endif
        <label class="block">Email<input type="email" class="field mt-1" name="email" required value="{{ old('email',request('email')) }}"></label>
        @if($mode!=='forgot')
            <label class="block">Password<input type="password" class="field mt-1" name="password" required></label>
        @endif
        @if(in_array($mode,['register','reset']))
            <label class="block">Konfirmasi Password<input type="password" class="field mt-1" name="password_confirmation" required></label>
        @endif
        @if($mode==='login')<label class="flex gap-2 text-sm"><input type="checkbox" name="remember" value="1">Ingat saya</label>@endif
        <button class="btn w-full">@yield('title')</button>
    </form>
    <div class="mt-5 flex flex-wrap gap-4 text-sm text-primary">
        @if($mode==='login')<a href="{{ route('register') }}">Buat akun</a><a href="{{ route('password.request') }}">Lupa password?</a>
        @else<a href="{{ route('login') }}">Kembali ke login</a>@endif
    </div>
</div>
@endsection
