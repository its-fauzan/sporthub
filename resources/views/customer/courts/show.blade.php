@extends('layouts.app')
@section('title',$court->name)
@section('content')
<div class="grid items-start gap-6 lg:grid-cols-2">
<section class="panel">
@if($court->image)<img src="{{ asset('storage/'.$court->image) }}" class="mb-5 aspect-video w-full rounded-xl object-cover" alt="{{ $court->name }}">@else<div class="mb-5 flex aspect-video items-center justify-center rounded-xl bg-green-50 text-3xl font-bold text-primary">{{ $court->sportCategory->name }}</div>@endif
<p class="text-sm text-gray-500">{{ $court->sportCategory->name }} · {{ ucfirst($court->type) }}</p>
<h1 class="mt-2 text-3xl font-bold text-primary">{{ $court->name }}</h1>
<p class="my-4 text-xl font-semibold">Rp{{ number_format($court->price_per_hour,0,',','.') }}/jam</p>
<p>{{ substr($court->opening_time,0,5) }}–{{ substr($court->closing_time,0,5) }} WIB</p><p class="my-5 whitespace-pre-wrap text-gray-600">{{ $court->description }}</p>
<h2 class="font-bold">Fasilitas</h2><div class="mt-2 flex flex-wrap gap-2">@foreach($court->facilities as $facility)<span class="rounded-lg bg-green-50 px-3 py-2 text-sm">{{ $facility->name }}</span>@endforeach</div>
</section>
<section class="panel">
<h2 class="mb-4 text-xl font-bold text-primary">Pilih Jadwal Bermain</h2>
<form id="schedule-form" action="{{ route('customer.checkout.show') }}" data-api="{{ route('api.courts.availability',$court,false) }}" data-price="{{ $court->price_per_hour }}">
<input type="hidden" name="court_id" value="{{ $court->id }}"><input type="hidden" name="start_time" id="start-time"><input type="hidden" name="end_time" id="end-time">
<label class="block text-sm">Tanggal<input class="field mt-2" type="date" name="booking_date" id="booking-date" min="{{ now()->toDateString() }}" value="{{ now()->toDateString() }}" required></label>
<div id="slots" class="my-5 grid grid-cols-2 gap-2 sm:grid-cols-3"></div>
<p id="schedule-message" class="text-sm text-gray-500" role="status"></p>
<p class="mt-4 font-semibold" id="schedule-total">Rp0</p>
<button id="checkout-button" class="btn mt-4 w-full" disabled> Lanjut ke Checkout </button>
</form>
</section></div>
@endsection
