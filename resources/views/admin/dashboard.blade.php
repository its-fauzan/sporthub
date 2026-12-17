@extends('layouts.app')
@section('title','Dashboard Admin')
@section('content')
<h1 class="mb-6 text-3xl font-bold text-primary">Dashboard Admin</h1>
<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    @foreach(['Lapangan Aktif'=>\App\Models\Court::where('is_active',true)->count(),'Pelanggan'=>\App\Models\User::where('role','customer')->count(),'Reservasi'=>\App\Models\Booking::count(),'Penerimaan'=>'Rp'.number_format(\App\Models\Payment::where('status','paid')->sum('amount'),0,',','.')] as $label=>$value)
        <div class="panel"><p class="text-sm text-gray-500">{{ $label }}</p><p class="mt-2 text-2xl font-bold text-primary">{{ $value }}</p></div>
    @endforeach
</div>
@endsection
