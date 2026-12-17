@extends('layouts.app')
@section('title','Dashboard Admin')
@section('content')
<h1 class="mb-2 text-3xl font-bold text-primary">Dashboard Admin</h1><p class="mb-6 text-gray-500">Selamat datang, {{ auth()->user()->name }}.</p>
<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
@foreach($stats as $label=>$value)<div class="panel"><p class="text-sm text-gray-500">{{ $label }}</p><p class="mt-2 text-2xl font-bold text-primary">{{ $value }}</p></div>@endforeach
</div>
<div class="my-6 grid gap-5 lg:grid-cols-3">
<section class="panel lg:col-span-2"><h2 class="mb-5 font-bold">Penerimaan 7 Hari Terakhir</h2><div class="overflow-x-auto"><div class="flex h-52 min-w-[420px] items-end gap-2">
@php $max=max(1,max(array_column($weekly['daily'],'gross'))); @endphp
@foreach($weekly['daily'] as $row)<div class="flex h-full flex-1 flex-col justify-end text-center"><p class="text-xs">Rp{{ number_format($row['gross'],0,',','.') }}</p><div class="mx-auto w-3/4 rounded-t bg-primary" style="height:{{ $row['gross']/$max*75 }}%"></div><p class="mt-1 text-xs">{{ substr($row['date'],5) }}</p></div>@endforeach
</div></div></section>
<section class="panel space-y-3"><h2 class="font-bold">Ringkasan Keuangan</h2>@foreach(['gross'=>'Penerimaan','refund'=>'Refund','net'=>'Penerimaan Bersih'] as $key=>$label)<p class="text-sm text-gray-500">{{ $label }}</p><p class="text-xl font-bold text-primary">Rp{{ number_format($weekly[$key],0,',','.') }}</p>@endforeach<a class="btn" href="{{ route('admin.reports.index') }}">Lihat Laporan</a></section>
</div>
<div class="mb-5 flex flex-wrap gap-3"><a class="btn" href="{{ route('admin.bookings.create') }}">+ Reservasi Manual</a><a class="btn" href="{{ route('admin.schedules.index') }}">Lihat Jadwal</a><a class="btn" href="{{ route('admin.payments.index') }}">Pembayaran</a></div>
<h2 class="mb-4 text-xl font-bold">Reservasi Terbaru</h2>@include('bookings.table')
@endsection
