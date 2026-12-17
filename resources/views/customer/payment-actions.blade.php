@if($booking->source==='online' && $booking->status==='pending')
    @if($booking->expires_at?->isFuture())
    <p class="text-sm text-gray-500">Sisa waktu <strong id="countdown">--:--</strong></p>
    <button type="button" id="snap-pay" class="btn w-full">Bayar Sekarang</button>
    <p id="pay-message" class="text-sm text-red-600" role="status"></p>
    @push('scripts')
    <script src="{{ config('midtrans.is_production')?'https://app.midtrans.com/snap/snap.js':'https://app.sandbox.midtrans.com/snap/snap.js' }}" data-client-key="{{ config('midtrans.client_key') }}"></script>
    <script>
    (() => {
        const button=document.getElementById('snap-pay'), display=document.getElementById('countdown'), message=document.getElementById('pay-message');
        const expiry=@json($booking->expires_at->getTimestampMs()), offset=@json(now()->getTimestampMs())-Date.now();
        let busy=false;
        const remaining=()=>Math.max(0,Math.ceil((expiry-Date.now()-offset)/1000));
        const render=()=>{const s=remaining();display.textContent=String(Math.floor(s/60)).padStart(2,'0')+':'+String(s%60).padStart(2,'0');button.disabled=busy||!s;};
        render();setInterval(render,1000);
        const refresh=()=>document.getElementById('refresh-payment').requestSubmit();
        button.addEventListener('click',async()=>{
            if(busy||!remaining())return;
            busy=true;render();message.textContent='';
            try{
                if(!window.snap)throw Error('Snap belum tersedia. Periksa Client Key dan koneksi.');
                const response=await fetch(@json(route('customer.payments.token',$booking->booking_code)),{method:'POST',headers:{Accept:'application/json','X-CSRF-TOKEN':@json(csrf_token())}});
                const data=await response.json();if(!response.ok)throw Error(data.message??'Gagal membuat pembayaran.');
                if(!remaining())throw Error('Batas pembayaran telah habis.');
                window.snap.pay(data.snap_token,{onSuccess:refresh,onPending:refresh,onError:refresh,onClose:()=>{busy=false;render();}});
            }catch(e){message.textContent=e.message;busy=false;render();}
        });
    })();
    </script>
    @endpush
    @else
    <p class="text-sm text-amber-700">Batas pembayaran habis. Periksa status akhir transaksi.</p>
    @endif
    <form id="refresh-payment" method="POST" action="{{ route('customer.payments.refresh',$booking->booking_code) }}">@csrf<button class="btn w-full">Periksa Status Pembayaran</button></form>
    <form method="POST" action="{{ route('customer.bookings.cancel',$booking->booking_code) }}" onsubmit="return confirm('Batalkan reservasi?')">@csrf<button class="w-full rounded-lg border border-red-200 px-4 py-2 text-sm text-red-700">Batalkan Reservasi</button></form>
@endif
