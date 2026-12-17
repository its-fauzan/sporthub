@extends('layouts.app')
@section('title',$manual?'Reservasi Manual':'Checkout')
@section('content')
<h1 class="mb-6 text-3xl font-bold text-primary">@yield('title')</h1>
<form id="checkout-form" class="grid items-start gap-6 lg:grid-cols-3" method="POST" action="{{ route($manual?'admin.bookings.store':'customer.checkout.store') }}" data-duration="{{ $quote['duration'] }}" data-subtotal="{{ $quote['courtSubtotal'] }}">
@csrf
@foreach($schedule as $key=>$value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach
<input type="hidden" name="expected_total" id="expected-total" value="{{ $quote['courtSubtotal'] }}">
<div class="space-y-5 lg:col-span-2">
<section class="panel"><h2 class="text-xl font-bold">{{ $court->name }}</h2><p class="mt-2">{{ $schedule['booking_date'] }} · {{ $schedule['start_time'] }}–{{ $schedule['end_time'] }} WIB · {{ $quote['duration'] }} jam</p></section>
<section class="panel space-y-4"><h2 class="text-xl font-bold">Informasi Pelanggan</h2>
<label class="block">Nama<input class="field mt-1" name="customer_name" value="{{ old('customer_name',$manual?'':auth()->user()->name) }}" required maxlength="255"></label>
<label class="block">Nomor telepon<input class="field mt-1" name="customer_phone" value="{{ old('customer_phone',$manual?'':auth()->user()->phone) }}" required maxlength="20"></label>
<label class="block">Catatan<textarea name="notes" class="field mt-1" maxlength="500">{{ old('notes') }}</textarea></label>
</section>
<section class="panel"><h2 class="mb-4 text-xl font-bold">Sewa Peralatan (Opsional)</h2>
@forelse($quote['equipment'] as $item)
<div class="flex items-center justify-between gap-4 border-b border-gray-100 py-3"><div><p class="font-semibold">{{ $item['name'] }}</p><p class="text-sm text-gray-500">Rp{{ number_format($item['price'],0,',','.') }}/unit/jam · tersedia {{ $item['available'] }}</p></div>
<input class="field w-24" type="number" name="equipment[{{ $item['id'] }}]" value="{{ old('equipment.'.$item['id'],0) }}" min="0" max="{{ $item['available'] }}" step="1" data-unit-price="{{ $item['price'] }}" @disabled(!$item['available']) aria-label="{{ $item['name'] }}"></div>
@empty<p class="text-gray-500">Tidak ada peralatan.</p>@endforelse
</section>
@if($manual)
<section class="panel space-y-3"><h2 class="text-xl font-bold">Pembayaran Manual</h2><label>Status<select class="field" name="payment_status"><option value="unpaid">Bayar di tempat</option><option value="paid" @selected(old('payment_status')==='paid')>Sudah lunas</option></select></label><label>Metode<select class="field" name="payment_method"><option value="cash">Tunai</option><option value="bank_transfer">Transfer bank</option></select></label></section>
@endif
</div>
<aside class="panel"><h2 class="font-bold">Ringkasan</h2><p class="mt-4 text-gray-500">Sewa lapangan: Rp{{ number_format($quote['courtSubtotal'],0,',','.') }}</p><p id="checkout-total" class="my-5 text-3xl font-bold text-primary">Rp{{ number_format($quote['courtSubtotal'],0,',','.') }}</p><button class="btn w-full">Konfirmasi Booking</button>@unless($manual)<p class="mt-3 text-xs text-gray-500">Batas pembayaran 15 menit. Jadwal dan harga diperiksa ulang saat konfirmasi.</p>@endunless</aside>
</form>
@endsection
