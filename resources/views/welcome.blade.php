@extends('layouts.app')
@section('title','Beranda')
@section('content')
<section class="rounded-3xl bg-primary px-8 py-20 text-white md:px-16">
    <p class="font-semibold tracking-widest text-secondary">BOOK. PLAY. REPEAT.</p>
    <h1 class="mt-5 max-w-3xl text-4xl font-bold md:text-6xl">Your Next Game Starts Here.</h1>
    <p class="mt-5 max-w-xl text-lg text-green-100">Temukan lapangan olahraga favoritmu dan pilih jadwal bermain dengan SportHub.</p>
    <a class="mt-8 inline-block rounded-lg bg-secondary px-6 py-3 font-bold text-primary" href="{{ Route::has('courts.index') ? route('courts.index') : '#lapangan' }}">Jelajahi Lapangan</a>
</section>
<h2 id="lapangan" class="mb-5 mt-10 text-2xl font-bold text-primary">Lapangan Pilihan</h2>
<div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
    @forelse($courts as $court)
        <article class="panel">
            @if($court->image)<img class="mb-4 aspect-video w-full rounded-xl object-cover" src="{{ asset('storage/'.$court->image) }}" alt="{{ $court->name }}">
            @else<div class="mb-4 flex aspect-video items-center justify-center rounded-xl bg-green-50 text-2xl font-bold text-primary">{{ $court->sportCategory->name }}</div>@endif
            <p class="text-xs text-gray-500">{{ ucfirst($court->type) }}</p>
            <h3 class="mt-1 text-lg font-bold">{{ $court->name }}</h3>
            <p class="my-3 font-semibold text-primary">Rp{{ number_format($court->price_per_hour,0,',','.') }}/jam</p>
            @if(Route::has('courts.show'))<a class="btn" href="{{ route('courts.show',$court) }}">Lihat Lapangan</a>@endif
        </article>
    @empty<p>Belum ada lapangan.</p>@endforelse
</div>
@endsection
