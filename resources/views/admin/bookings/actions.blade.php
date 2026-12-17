@php $payment=$booking->payment; @endphp
@if($booking->source==='offline' && $booking->status==='confirmed' && $payment?->status==='unpaid')
<form class="space-y-2" method="POST" action="{{ route('admin.bookings.action',[$booking,'pay']) }}" onsubmit="return confirm('Pembayaran sudah diterima?')">@csrf<select name="payment_method" class="field"><option value="cash">Tunai</option><option value="bank_transfer">Transfer Bank</option></select><button class="btn w-full">Tandai Lunas</button></form>
@endif
@if($booking->source==='online' && $payment?->status!=='paid')
<form method="POST" action="{{ route('admin.bookings.action',[$booking,'refresh']) }}">@csrf<button class="btn w-full">Periksa Midtrans</button></form>
@endif
@if($booking->status==='confirmed' && $payment?->status==='paid')
<form method="POST" action="{{ route('admin.bookings.action',[$booking,'complete']) }}" onsubmit="return confirm('Penggunaan lapangan dan peralatan selesai?')">@csrf<button class="btn w-full" @disabled(\Carbon\Carbon::parse($booking->booking_date->toDateString().' '.$booking->end_time)->isFuture())>Selesaikan Reservasi</button></form>
@endif
@if(in_array($booking->status,['pending','confirmed']))
<form method="POST" action="{{ route('admin.bookings.action',[$booking,'cancel']) }}" onsubmit="return confirm('Batalkan reservasi? Refund ditangani terpisah.')">@csrf<button class="w-full rounded-lg border border-red-200 p-3 text-sm text-red-700">Batalkan Reservasi</button></form>
@endif
@if(in_array($booking->status,['cancelled','expired']) && $payment?->status==='paid' && !$payment->refunded_at)
<form class="space-y-2" method="POST" action="{{ route('admin.bookings.action',[$booking,'refund']) }}">@csrf<p class="text-sm text-amber-800">Refund penuh dilakukan di luar SportHub sebelum dicatat.</p><textarea class="field" name="refund_notes" required maxlength="500" placeholder="Referensi pengembalian dana"></textarea><label class="flex gap-2 text-sm"><input type="checkbox" required name="refund_confirmed" value="1">Dana sudah dikembalikan</label><button class="btn w-full">Catat Refund</button></form>
@endif
