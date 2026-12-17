@extends('layouts.app')
@section('title','Jadwal Lapangan')
@section('content')
<h1 class="mb-6 text-3xl font-bold text-primary">Jadwal Lapangan</h1>
<form class="mb-5 flex flex-wrap gap-3"><input class="field sm:w-48" type="date" name="date" value="{{ $date }}"><input class="field max-w-sm" name="search" placeholder="Cari lapangan" value="{{ request('search') }}"><button class="btn">Tampilkan</button><a class="btn" href="{{ route('admin.master.create','blocked-schedules') }}">+ Blokir Jadwal</a></form>
<div class="space-y-5">
@forelse($schedule as $item)
<section class="panel"><h2 class="mb-4 text-xl font-bold">{{ $item['court']->name }}</h2>
<div class="grid grid-cols-2 gap-2 sm:grid-cols-4 xl:grid-cols-6">
@foreach($item['slots'] as $slot)
<div class="rounded-lg border p-3 text-xs {{ match($slot['status']){'available'=>'bg-green-50 text-green-800','pending'=>'bg-amber-50 text-amber-800','confirmed'=>'bg-primary text-white','blocked'=>'bg-red-50 text-red-800',default=>'bg-gray-100'} }}">
<p class="font-bold">{{ $slot['start'] }}–{{ $slot['end'] }}</p><p>{{ $slot['status'] }}</p>
@if($slot['booking'])<a class="underline" href="{{ route('admin.bookings.show',$slot['booking']) }}">{{ $slot['booking']->customer_name }}</a>
@elseif($slot['block'])<a class="underline" href="{{ route('admin.master.show',['blocked-schedules',$slot['block']->id]) }}">{{ $slot['block']->reason }}</a>
@elseif($slot['status']==='available')<a class="underline" href="{{ route('admin.bookings.create',['court_id'=>$item['court']->id,'booking_date'=>$date,'start_time'=>$slot['start'],'end_time'=>$slot['end']]) }}">Booking</a>@endif
</div>
@endforeach
</div></section>
@empty<p>Lapangan tidak ditemukan.</p>@endforelse
</div>
@endsection
