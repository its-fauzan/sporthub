const form = document.getElementById('schedule-form');
if (form) {
    const date = document.getElementById('booking-date');
    const grid = document.getElementById('slots');
    const message = document.getElementById('schedule-message');
    const submit = document.getElementById('checkout-button');
    let slots = [], anchor = null, edge = null, controller;
    const money = amount => 'Rp' + Number(amount).toLocaleString('id-ID');
    function render() {
        grid.replaceChildren();
        const selected = anchor === null ? [] : slots.slice(Math.min(anchor,edge),Math.max(anchor,edge)+1);
        document.getElementById('start-time').value=selected[0]?.start_time??'';
        document.getElementById('end-time').value=selected.at(-1)?.end_time??'';
        document.getElementById('schedule-total').textContent=money(selected.length*Number(form.dataset.price))+' · '+selected.length+' jam';
        submit.disabled=!selected.length;
        slots.forEach((slot,i)=>{
            const b=document.createElement('button');
            b.type='button'; b.disabled=slot.status!=='available';
            b.className='rounded-lg border p-3 text-xs '+(selected.includes(slot)?'bg-primary text-white':b.disabled?'bg-gray-100 text-gray-500':'bg-green-50 text-green-800');
            b.textContent=slot.start_time+'–'+slot.end_time+' · '+({available:'Tersedia',booked:'Dipesan',blocked:'Diblokir',past:'Berlalu',too_soon:'Ditutup',inactive:'Nonaktif'}[slot.status]??slot.status);
            b.addEventListener('click',()=>{
                message.textContent='';
                if(anchor===null){anchor=edge=i;}
                else if(anchor===i){anchor=edge=null;}
                else if(slots.slice(Math.min(anchor,i),Math.max(anchor,i)+1).every(s=>s.status==='available')){edge=i;}
                else {message.textContent='Pilih slot berurutan yang tersedia.';return;}
                render();
            });
            grid.append(b);
        });
    }
    async function load(){
        controller?.abort(); controller=new AbortController();
        const current=controller;
        slots=[];anchor=edge=null;render();message.textContent='Memuat jadwal...';
        if(!date.value){message.textContent='Pilih tanggal.';return;}
        try{
            const response=await fetch(form.dataset.api+'?'+new URLSearchParams({date:date.value}),{headers:{Accept:'application/json'},signal:current.signal,cache:'no-store'});
            const data=await response.json(); if(!response.ok)throw Error(data.message??'Gagal memuat jadwal');
            if(current.signal.aborted)return;
            slots=data.slots;form.dataset.price=data.price_per_hour;message.textContent='Pilih slot berurutan.';render();
        }catch(e){if(!current.signal.aborted)message.textContent=e.message;}
    }
    date.addEventListener('change',load);load();
}

const checkout = document.getElementById('checkout-form');
if(checkout){
    const inputs=checkout.querySelectorAll('[data-unit-price]');
    function calculate(){
        let extra=0;
        inputs.forEach(input=>{if(!input.disabled)extra+=Number(input.value||0)*Number(input.dataset.unitPrice)*Number(checkout.dataset.duration);});
        const total=Number(checkout.dataset.subtotal)+extra;
        document.getElementById('expected-total').value=total;
        document.getElementById('checkout-total').textContent='Rp'+total.toLocaleString('id-ID');
    }
    inputs.forEach(input=>input.addEventListener('input',calculate));
    checkout.addEventListener('submit',calculate);calculate();
}
