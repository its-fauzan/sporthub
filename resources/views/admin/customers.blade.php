@extends('layouts.app')
@section('title','Pelanggan')
@section('content')
<h1 class="mb-6 text-3xl font-bold text-primary">Pelanggan Terdaftar</h1>
<form class="mb-5 flex gap-2"><input class="field max-w-sm" name="search" value="{{ request('search') }}" placeholder="Cari nama, email, telepon"><button class="btn">Cari</button><a class="btn" href="{{ route('admin.customers.index') }}">Reset</a></form>
<div class="table-wrap"><table class="data-table"><thead><tr><th>Nama</th><th>Email</th><th>Telepon</th><th>Reservasi</th><th>Aksi</th></tr></thead><tbody>
@forelse($customers as $customer)<tr><td>{{ $customer->name }}</td><td>{{ $customer->email }}</td><td>{{ $customer->phone??'-' }}</td><td>{{ $customer->bookings_count }}</td><td><a class="btn" href="{{ route('admin.customers.show',$customer) }}">Detail</a></td></tr>
@empty<tr><td colspan="5">Tidak ada pelanggan.</td></tr>@endforelse
</tbody></table></div><div class="mt-5">{{ $customers->links() }}</div>
@endsection
