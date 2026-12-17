@extends('layouts.app')
@section('title','Profil')
@section('content')
<h1 class="mb-5 text-3xl font-bold text-primary">Profil</h1>
<form class="panel max-w-lg space-y-4" method="POST" action="{{ route('profile.update') }}">@csrf @method('PUT')
<label class="block">Nama<input class="field" name="name" required maxlength="255" value="{{ old('name',$user->name) }}"></label>
<label class="block">Email<input class="field" name="email" type="email" required value="{{ old('email',$user->email) }}"></label>
<label class="block">Nomor Telepon<input class="field" name="phone" maxlength="20" value="{{ old('phone',$user->phone) }}"></label>
<button class="btn">Simpan Profil</button></form>
@endsection
