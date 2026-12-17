@extends('layouts.app')
@section('title','Pembayaran')
@section('content')
<h1 class="mb-6 text-3xl font-bold text-primary">Pembayaran</h1>
<form class="mb-5 flex flex-wrap gap-2"><input class="field max-w-sm" name="search" value="{{ request('search') }}" placeholder="Cari kode atau pelanggan"><select class="field sm:w-40" name="type"><option value="">Semua jenis</option>@foreach(['midtrans','manual'] as $type)<option @selected(request('type')===$type)>{{ $type }}</option>@endforeach</select><select class="field sm:w-40" name="status"><option value="">Semua status</option>@foreach(['unpaid','pending','paid','failed','expired','cancelled'] as $status)<option @selected(request('status')===$status)>{{ $status }}</option>@endforeach</select><button class="btn">Cari</button><a class="btn" href="{{ route('admin.payments.index') }}">Reset</a></form>
<div class="table-wrap"><table class="data-table"><thead><tr><th>Kode</th><th>Pelanggan</th><th>Jenis</th><th>Metode</th><th>Nominal</th><th>Status</th><th>Waktu Bayar</th><th>Refund</th><th>Aksi</th></tr></thead><tbody>
@forelse($payments as $payment)<tr><td>{{ $payment->booking->booking_code }}</td><td>{{ $payment->booking->customer_name }}</td><td>{{ $payment->payment_type }}</td><td>{{ $payment->payment_method??'-' }}</td><td>Rp{{ number_format($payment->amount,0,',','.') }}</td><td>{{ $payment->status }}</td><td>{{ $payment->paid_at?->format('d/m/Y H:i')??'-' }}</td><td>Rp{{ number_format($payment->refund_amount,0,',','.') }}</td><td><a class="btn" href="{{ route('admin.bookings.show',$payment->booking) }}">Detail</a></td></tr>
@empty<tr><td colspan="9">Tidak ada pembayaran.</td></tr>@endforelse
</tbody></table></div><div class="mt-5">{{ $payments->links() }}</div>
@endsection
