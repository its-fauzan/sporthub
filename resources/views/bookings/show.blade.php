@extends('layouts.app')
@section('title','Detail Reservasi')
@section('content')
<h1 class="mb-5 text-3xl font-bold text-primary">Detail Reservasi</h1>
<div class="grid items-start gap-6 lg:grid-cols-3">
<section class="panel space-y-4 lg:col-span-2">
<h2 class="break-all text-xl font-bold">{{ $booking->booking_code }}</h2>
<p class="font-semibold">{{ $booking->court->name }}</p><p>{{ $booking->booking_date->format('d/m/Y') }} · {{ substr($booking->start_time,0,5) }}–{{ substr($booking->end_time,0,5) }} WIB ({{ $booking->duration }} jam)</p>
<p>Pelanggan: {{ $booking->customer_name }} · {{ $booking->customer_phone }}</p><p>Status: <strong>{{ $booking->status }}</strong> · {{ $booking->source }}</p>
@if($booking->notes)<p>Catatan: {{ $booking->notes }}</p>@endif
<h3 class="font-bold">Peralatan</h3>
@forelse($booking->bookingEquipment as $item)<p>{{ $item->equipment->name }} × {{ $item->quantity }} · Rp{{ number_format($item->subtotal,0,',','.') }}</p>@empty<p>Tidak ada penyewaan peralatan.</p>@endforelse
@if(in_array($booking->status,['confirmed','completed']) && $booking->payment?->status==='paid')<div class="rounded-lg bg-green-50 p-4 font-semibold text-green-800">Bukti reservasi lunas: {{ $booking->booking_code }}</div>@endif
</section>
<aside class="panel space-y-4"><h2 class="font-bold">Pembayaran</h2><p>Lapangan: Rp{{ number_format($booking->court_subtotal,0,',','.') }}</p><p>Peralatan: Rp{{ number_format($booking->equipment_subtotal,0,',','.') }}</p><p class="text-2xl font-bold text-primary">Rp{{ number_format($booking->total_price,0,',','.') }}</p><p>Status: {{ $booking->payment?->status??'-' }}</p>
@if($booking->payment?->refunded_at)<p>Refund: Rp{{ number_format($booking->payment->refund_amount,0,',','.') }}</p>@endif
@if($booking->status==='pending' && $booking->expires_at)<p class="text-sm">Batas bayar: {{ $booking->expires_at->format('d/m/Y H:i') }} WIB</p>@endif
@if($admin && View::exists('admin.bookings.actions'))@include('admin.bookings.actions')@endif
@if(!$admin && View::exists('customer.payment-actions'))@include('customer.payment-actions')@endif
<a class="btn w-full" href="{{ route($admin?'admin.bookings.index':'customer.bookings.index') }}">Kembali</a>
</aside></div>
@endsection
