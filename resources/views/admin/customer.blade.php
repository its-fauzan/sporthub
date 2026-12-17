@extends('layouts.app')
@section('title','Detail Pelanggan')
@section('content')
<div class="panel mb-5"><h1 class="text-2xl font-bold">{{ $customer->name }}</h1><p>{{ $customer->email }} · {{ $customer->phone??'-' }}</p></div><h2 class="mb-4 text-xl font-bold">Riwayat Reservasi</h2>
@include('bookings.table')<div class="mt-5">{{ $bookings->links() }}</div>
@endsection
