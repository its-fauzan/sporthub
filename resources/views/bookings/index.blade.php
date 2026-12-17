@extends('layouts.app')
@section('title',$admin?'Reservasi':'Pesanan Saya')
@section('content')
<div class="mb-5 flex flex-wrap justify-between gap-3"><h1 class="text-3xl font-bold text-primary">@yield('title')</h1><a class="btn" href="{{ route($admin?'admin.bookings.create':'courts.index') }}">+ Reservasi Baru</a></div>
<form class="mb-5 flex flex-wrap gap-2"><input class="field max-w-sm" name="search" type="search" value="{{ request('search') }}" placeholder="Cari kode atau lapangan..."><select class="field sm:w-48" name="status"><option value="">Semua Status</option>@foreach(['pending','confirmed','completed','cancelled','expired'] as $status)<option @selected(request('status')===$status)>{{ $status }}</option>@endforeach</select>@if($admin)<select class="field sm:w-40" name="source"><option value="">Semua Sumber</option>@foreach(['online','offline'] as $source)<option @selected(request('source')===$source)>{{ $source }}</option>@endforeach</select><input class="field sm:w-40" type="date" name="date" value="{{ request('date') }}">@endif<button class="btn">Cari</button><a class="btn" href="{{ route($admin?'admin.bookings.index':'customer.bookings.index') }}">Reset</a></form>
@include('bookings.table')
<div class="mt-5">{{ $bookings->links() }}</div>
@endsection
