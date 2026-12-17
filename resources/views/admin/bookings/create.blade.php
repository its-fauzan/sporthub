@extends('layouts.app')
@section('title','Reservasi Manual')
@section('content')
<h1 class="mb-6 text-3xl font-bold text-primary">Reservasi Manual</h1>
<form class="panel max-w-3xl space-y-4" method="GET">
<label class="block">Lapangan<select class="field mt-1" name="court_id" required>@foreach($courts as $court)<option value="{{ $court->id }}" @selected(old('court_id')==$court->id)>{{ $court->name }} · Rp{{ number_format($court->price_per_hour,0,',','.') }}/jam</option>@endforeach</select></label>
<label class="block">Tanggal<input class="field mt-1" type="date" name="booking_date" min="{{ now()->toDateString() }}" value="{{ old('booking_date',now()->toDateString()) }}" required></label>
<div class="grid gap-3 sm:grid-cols-2"><label>Mulai<input class="field" type="time" name="start_time" step="3600" value="{{ old('start_time','08:00') }}" required></label><label>Selesai<input class="field" type="time" name="end_time" step="3600" value="{{ old('end_time','10:00') }}" required></label></div>
<button class="btn">Periksa Ketersediaan</button>
</form>
@endsection
